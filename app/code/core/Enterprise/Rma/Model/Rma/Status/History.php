<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA status history model
 */
class Enterprise_Rma_Model_Rma_Status_History extends Mage_Core_Model_Abstract
{
    /**
     * Initialize resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/rma_status_history');
    }

    /**
     * Get store object
     */
    public function getStore(): Mage_Core_Model_Store
    {
        $rma = $this->getRma();
        if ($rma) {
            return $rma->getOrder()->getStore();
        }
        return Mage::app()->getStore();
    }

    /**
     * Get RMA object
     */
    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        $rma = $this->getData('rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma && $this->getData('rma_entity_id')) {
            $model = Mage::getModel('enterprise_rma/rma');
            if ($model instanceof Enterprise_Rma_Model_Rma) {
                $model->load((int) $this->getData('rma_entity_id'));
                $this->setData('rma', $model);
                $rma = $model;
            }
        }
        return $rma instanceof Enterprise_Rma_Model_Rma ? $rma : null;
    }

    /**
     * Sending email with comment data
     */
    public function sendCommentEmail(): static
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config) {
            return $this;
        }
        $rma = $this->getRma();
        if (!$rma) {
            return $this;
        }
        $order = $rma->getOrder();
        $billingAddress = $order->getBillingAddress();
        if ($order->getCustomerIsGuest() && $billingAddress) {
            $customerName = $billingAddress->getName();
        } else {
            $customerName = $order->getCustomerName();
        }
        $sendTo = [[
            'email' => $order->getCustomerEmail(),
            'name'  => $customerName,
        ]];

        return $this->_sendCommentEmail($configRmaEmail->getRootCommentEmail(), $sendTo, true);
    }

    /**
     * Sending email to admin with customer's comment data
     */
    public function sendCustomerCommentEmail(): static
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config) {
            return $this;
        }
        $sendTo = [[
            'email' => $configRmaEmail->getCustomerEmailRecipient($this->getData('store_id')),
            'name'  => null,
        ]];

        return $this->_sendCommentEmail($configRmaEmail->getRootCustomerCommentEmail(), $sendTo, false);
    }

    /**
     * Sending email with comment data
     *
     * @param array<int, array{email: string|null, name: string|null}> $sendTo
     */
    public function _sendCommentEmail(string $rootConfig, array $sendTo, bool $isGuestAvailable = true): static
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config) {
            return $this;
        }
        $configRmaEmail->init($rootConfig, $this->getData('store_id'));

        if (!$configRmaEmail->isEnabled()) {
            return $this;
        }

        $rma = $this->getRma();
        if (!$rma) {
            return $this;
        }
        $order = $rma->getOrder();
        $comment = $this->getData('comment');

        $mailTemplate = Mage::getModel('core/email_template');
        if (!$mailTemplate instanceof Mage_Core_Model_Email_Template) {
            return $this;
        }
        $copyTo = $configRmaEmail->getCopyTo();
        $copyMethod = $configRmaEmail->getCopyMethod();
        if ($copyTo && $copyMethod === 'bcc') {
            foreach ($copyTo as $email) {
                $mailTemplate->addBcc($email);
            }
        }

        if ($isGuestAvailable && $order->getCustomerIsGuest()) {
            $template = $configRmaEmail->getGuestTemplate();
        } else {
            $template = $configRmaEmail->getTemplate();
        }

        if ($copyTo && $copyMethod === 'copy') {
            foreach ($copyTo as $email) {
                $sendTo[] = [
                    'email' => $email,
                    'name'  => null,
                ];
            }
        }

        $storeId = (int) $this->getData('store_id');
        foreach ($sendTo as $recipient) {
            if ($recipient['email'] === null || $recipient['email'] === '') {
                continue;
            }
            $mailTemplate->setDesignConfig(['area' => 'frontend', 'store' => $storeId])
                ->sendTransactional(
                    $template,
                    $configRmaEmail->getIdentity(),
                    $recipient['email'],
                    $recipient['name'],
                    [
                        'rma'     => $rma,
                        'order'   => $order,
                        'comment' => $comment,
                    ],
                );
        }
        $this->setData('email_sent', true);

        return $this;
    }

    /**
     * Save system comment
     */
    public function saveSystemComment(): static
    {
        $systemComments = [
            Enterprise_Rma_Model_Rma_Source_Status::STATE_PENDING
                => Mage::helper('enterprise_rma')->__('Your Return request has been placed.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_AUTHORIZED
                => Mage::helper('enterprise_rma')->__('Your Return request has been authorized.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_PARTIAL_AUTHORIZED
                => Mage::helper('enterprise_rma')->__('Your Return request has been partially authorized. '),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_RECEIVED
                => Mage::helper('enterprise_rma')->__('Your Return request has been received.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_RECEIVED_ON_ITEM
                => Mage::helper('enterprise_rma')->__('Your Return request has been partially received.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED_ON_ITEM
                => Mage::helper('enterprise_rma')->__('Your Return request has been partially approved.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_REJECTED_ON_ITEM
                => Mage::helper('enterprise_rma')->__('Your Return request has been partially rejected.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED
                => Mage::helper('enterprise_rma')->__('Your Return request has been closed.'),
            Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED
                => Mage::helper('enterprise_rma')->__('Your Return request has been processed and closed.'),
        ];

        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return $this;
        }

        $status = (string) $rma->getData('status');
        if ($status !== $rma->getOrigData('status') && isset($systemComments[$status])) {
            $this->setData('rma_entity_id', $rma->getEntityId())
                ->setData('comment', $systemComments[$status])
                ->setData('is_visible_on_front', true)
                ->setData('status', $status)
                ->setData('created_at', Mage::app()->getLocale()->formatDateForDb('now'))
                ->setData('is_admin', 1)
                ->save();
        }
        return $this;
    }
}
