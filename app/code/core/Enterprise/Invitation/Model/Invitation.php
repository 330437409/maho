<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation data model
 */
class Enterprise_Invitation_Model_Invitation extends Mage_Core_Model_Abstract
{
    public const string STATUS_NEW = 'new';
    public const string STATUS_SENT = 'sent';
    public const string STATUS_ACCEPTED = 'accepted';
    public const string STATUS_CANCELED = 'canceled';

    public const string XML_PATH_EMAIL_IDENTITY = 'enterprise_invitation/email/identity';
    public const string XML_PATH_EMAIL_TEMPLATE = 'enterprise_invitation/email/template';

    public const int ERROR_STATUS = 1;
    public const int ERROR_INVALID_DATA = 2;
    public const int ERROR_CUSTOMER_EXISTS = 3;

    /**
     * @var array<string, array<int|string, int|false>>
     */
    private static array $_customerExistsLookup = [];

    #[\Override]
    protected string $_eventPrefix = 'enterprise_invitation';
    #[\Override]
    protected string $_eventObject = 'invitation';

    /**
     * @var array<string, string>
     */
    #[\Override]
    protected array $_oldFieldsMap = ['invitation_date' => 'date'];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_invitation/invitation');
    }

    public function getStoreId(): int
    {
        if ($this->hasData('store_id')) {
            return (int) $this->_getData('store_id');
        }
        return (int) Mage::app()->getStore()->getId();
    }

    public function loadByInvitationCode(string $code): static
    {
        $parts = explode(':', $code, 2);
        if (count($parts) !== 2) {
            Mage::throwException(Mage::helper('enterprise_invitation')->__('Invalid invitation code.'));
        }
        [$id, $protectionCode] = $parts;
        $this->load((int) $id);
        if (!$this->getId() || (string) $this->getProtectionCode() !== $protectionCode) {
            Mage::throwException(Mage::helper('enterprise_invitation')->__('Invalid invitation code.'));
        }
        return $this;
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        if (!$this->getId()) {
            // set initial data for new one
            $this->addData([
                'protection_code' => Mage::helper('core')->uniqHash(),
                'status' => self::STATUS_NEW,
                'invitation_date' => Mage::app()->getLocale()->formatDateForDb('now'),
                'store_id' => $this->getStoreId(),
            ]);
            $inviter = $this->getInviter();
            if ($inviter) {
                $this->setData('customer_id', $inviter->getId());
            }
            $config = Mage::getSingleton('enterprise_invitation/config');
            if ($config instanceof Enterprise_Invitation_Model_Config && $config->getUseInviterGroup()) {
                if ($inviter) {
                    $this->setData('group_id', $inviter->getGroupId());
                }
                if (!$this->hasData('group_id') || $this->getData('group_id') === null) {
                    throw new Mage_Core_Exception(
                        Mage::helper('enterprise_invitation')->__('No customer group id specified.'),
                        self::ERROR_INVALID_DATA,
                    );
                }
            } else {
                $this->unsetData('group_id');
            }

            if (!$this->getStoreId()) {
                throw new Mage_Core_Exception(
                    Mage::helper('enterprise_invitation')->__('Wrong store specified.'),
                    self::ERROR_INVALID_DATA,
                );
            }
            $this->makeSureCustomerNotExists();
        } else {
            if ($this->dataHasChangedFor('message') && !$this->canMessageBeUpdated()) {
                throw new Mage_Core_Exception(
                    Mage::helper('enterprise_invitation')->__('Message cannot be updated.'),
                    self::ERROR_STATUS,
                );
            }
        }
        return parent::_beforeSave();
    }

    #[\Override]
    protected function _afterSave(): static
    {
        $history = Mage::getModel('enterprise_invitation/invitation_history');
        if ($history instanceof Enterprise_Invitation_Model_Invitation_History) {
            $history->setData('invitation_id', $this->getId())
                ->setData('status', $this->getStatus())
                ->save();
        }
        $parent = parent::_afterSave();
        if ($this->getStatus() === self::STATUS_NEW) {
            $this->setOrigData();
        }
        return $parent;
    }

    public function sendInvitationEmail(): bool
    {
        $this->makeSureCanBeSent();
        $store = Mage::app()->getStore($this->getStoreId());
        $mail = Mage::getModel('core/email_template');
        if (!$mail instanceof Mage_Core_Model_Email_Template) {
            return false;
        }
        $mail->setDesignConfig(['area' => Mage_Core_Model_App_Area::AREA_FRONTEND, 'store' => $this->getStoreId()])
            ->sendTransactional(
                $store->getConfig(self::XML_PATH_EMAIL_TEMPLATE),
                $store->getConfig(self::XML_PATH_EMAIL_IDENTITY),
                (string) $this->getEmail(),
                null,
                [
                    'url' => Mage::helper('enterprise_invitation')->getInvitationUrl($this),
                    'allow_message' => Mage::app()->getStore()->isAdmin()
                        || Mage::getSingleton('enterprise_invitation/config')->isInvitationMessageAllowed(),
                    'message' => $this->getMessage(),
                    'store' => $store,
                    'store_name' => $store->getGroup()->getName(),
                    'inviter_name' => $this->getInviter() ? $this->getInviter()->getName() : null,
                ],
                $this->getStoreId(),
            );
        if ($mail->getSentSuccess()) {
            $this->setData('status', self::STATUS_SENT)->setData('update_date', true)->save();
            return true;
        }
        return false;
    }

    public function getInvitationCode(): string
    {
        if (!$this->getId()) {
            Mage::throwException(Mage::helper('enterprise_invitation')->__('Unable to generate encrypted code.'));
        }
        return $this->getId() . ':' . $this->getProtectionCode();
    }

    public function getInviter(): ?Mage_Customer_Model_Customer
    {
        $inviter = $this->getData('customer');
        if (!$inviter instanceof Mage_Customer_Model_Customer || !$inviter->getId()) {
            return null;
        }
        return $inviter;
    }

    public function makeSureCanBeSent(): void
    {
        if (!$this->getId()) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_invitation')->__('Invitation has no ID.'),
                self::ERROR_INVALID_DATA,
            );
        }
        if ($this->getStatus() !== self::STATUS_NEW) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_invitation')->__('Invitation with status "%s" cannot be sent.', $this->getStatus()),
                self::ERROR_STATUS,
            );
        }
        $email = (string) $this->getEmail();
        if ($email === '' || !Mage::helper('core')->isValidEmail($email)) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_invitation')->__('Invalid or empty invitation email.'),
                self::ERROR_INVALID_DATA,
            );
        }
        $this->makeSureCustomerNotExists($email);
    }

    public function makeSureCustomerNotExists(#[\SensitiveParameter]
        ?string $email = null, int|string|null $websiteId = null): void
    {
        $websiteId ??= (int) Mage::app()->getStore($this->getStoreId())->getWebsiteId();
        if (!$websiteId) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_invitation')->__('Unable to determine proper website.'),
                self::ERROR_INVALID_DATA,
            );
        }
        $email ??= (string) $this->getEmail();
        if ($email === '') {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_invitation')->__('Email is not specified.'),
                self::ERROR_INVALID_DATA,
            );
        }

        if (!isset(self::$_customerExistsLookup[$email]) || !isset(self::$_customerExistsLookup[$email][$websiteId])) {
            $customer = Mage::getModel('customer/customer')->setWebsiteId($websiteId)->loadByEmail($email);
            self::$_customerExistsLookup[$email][$websiteId] = $customer->getId() ? (int) $customer->getId() : false;
        }
        if (false === self::$_customerExistsLookup[$email][$websiteId]) {
            return;
        }
        throw new Mage_Core_Exception(
            Mage::helper('enterprise_invitation')->__('Customer with email "%s" already exists.', $email),
            self::ERROR_CUSTOMER_EXISTS,
        );
    }

    public function makeSureCanBeAccepted(int|string|null $websiteId = null): void
    {
        $messageInvalid = Mage::helper('enterprise_invitation')->__('This invitation is not valid.');
        if (!$this->getId()) {
            throw new Mage_Core_Exception($messageInvalid, self::ERROR_STATUS);
        }
        if (!in_array($this->getStatus(), [self::STATUS_NEW, self::STATUS_SENT], true)) {
            throw new Mage_Core_Exception($messageInvalid, self::ERROR_STATUS);
        }
        $websiteId ??= Mage::app()->getWebsite()->getId();
        if ($websiteId != Mage::app()->getStore($this->getStoreId())->getWebsiteId()) {
            throw new Mage_Core_Exception($messageInvalid, self::ERROR_STATUS);
        }
    }

    public function canMessageBeUpdated(): bool
    {
        return (bool) (int) $this->getId() && $this->getStatus() === self::STATUS_NEW;
    }

    public function canBeCanceled(): bool
    {
        return (bool) (int) $this->getId()
            && !in_array($this->getStatus(), [self::STATUS_CANCELED, self::STATUS_ACCEPTED], true);
    }

    public function canBeSent(): bool
    {
        try {
            $this->makeSureCanBeSent();
            return true;
        } catch (Mage_Core_Exception $e) {
            if ((int) $e->getCode() === self::ERROR_INVALID_DATA) {
                throw $e;
            }
        }
        return false;
    }

    public function cancel(): static
    {
        if ($this->canBeCanceled()) {
            $this->setData('status', self::STATUS_CANCELED)->save();
        }
        return $this;
    }

    public function accept(int|string $websiteId, int $referralId): static
    {
        $this->makeSureCanBeAccepted($websiteId);
        $this->setData('referral_id', $referralId)
            ->setData('status', self::STATUS_ACCEPTED)
            ->setData('signup_date', Mage::app()->getLocale()->formatDateForDb('now'))
            ->save();
        if ($inviterId = $this->getCustomerId()) {
            $resource = $this->getResource();
            if ($resource instanceof Enterprise_Invitation_Model_Resource_Invitation) {
                $resource->trackReferral((int) $inviterId, $referralId);
            }
        }
        return $this;
    }

    public function canBeAccepted(int|string|null $websiteId = null): bool
    {
        try {
            $this->makeSureCanBeAccepted($websiteId);
            return true;
        } catch (Mage_Core_Exception) {
            return false;
        }
    }

    /**
     * @return true|list<string>
     */
    public function validate(): bool|array
    {
        $errors = [];
        if (!Mage::helper('core')->isValidEmail((string) $this->getEmail())) {
            $errors[] = Mage::helper('enterprise_invitation')->__('Invalid invitation email.');
        }
        return $errors !== [] ? $errors : true;
    }

    public function isSendingLimitExceeded(int $customerId): int
    {
        /** @var Enterprise_Invitation_Model_Config $config */
        $config = Mage::getSingleton('enterprise_invitation/config');
        $sendInterval = $config->getMinInvitationPeriod();
        $collection = $this->getCollection()
            ->addFieldToFilter('customer_id', $customerId)
            ->addFieldToFilter('invitation_date', [
                'from' => Mage::app()->getLocale()->formatDateForDb('-' . $sendInterval . ' minutes'),
            ]);
        $count = count($collection);
        return $count < $config->getMaxInvitationsPerSend()
            ? $config->getMaxInvitationsPerSend() - $count
            : 0;
    }
}
