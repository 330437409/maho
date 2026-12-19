<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation data helper
 */
class Enterprise_Invitation_Helper_Data extends Mage_Core_Helper_Abstract
{
    protected ?bool $_isRegistrationAllowed = null;

    public function getMaxInvitationsPerSend(): int
    {
        return $this->_getConfig()->getMaxInvitationsPerSend();
    }

    public function getInvitationRequired(): bool
    {
        return $this->_getConfig()->getInvitationRequired();
    }

    public function getUseInviterGroup(): bool
    {
        return $this->_getConfig()->getUseInviterGroup();
    }

    public function isInvitationMessageAllowed(): bool
    {
        return $this->_getConfig()->isInvitationMessageAllowed();
    }

    public function getInvitationStatusText(Mage_Core_Model_Abstract $invitation): string
    {
        $status = Mage::getSingleton('enterprise_invitation/source_invitation_status');
        if ($status instanceof Enterprise_Invitation_Model_Source_Invitation_Status) {
            return (string) $status->getOptionText($invitation->getStatus());
        }
        return '';
    }

    public function getInvitationUrl(Enterprise_Invitation_Model_Invitation $invitation): string
    {
        return Mage::getModel('core/url')
            ->setStore($invitation->getStoreId())
            ->getUrl('invitation/customer_account/create', [
                'invitation' => Mage::helper('core')->urlEncode($invitation->getInvitationCode()),
                '_store_to_url' => true,
                '_nosid' => true,
            ]);
    }

    public function getCustomerInvitationUrl(): string
    {
        return $this->_getUrl('invitation/');
    }

    public function getCustomerInvitationFormUrl(): string
    {
        return $this->_getUrl('invitation/index/send');
    }

    public function isRegistrationAllowed(?bool $isAllowed = null): ?bool
    {
        if ($isAllowed === null && $this->_isRegistrationAllowed === null) {
            $this->_isRegistrationAllowed = Mage::helper('customer')->isRegistrationAllowed();
        } elseif ($isAllowed !== null) {
            $this->_isRegistrationAllowed = $isAllowed;
        }

        return $this->_isRegistrationAllowed;
    }

    public function isEnabled(): bool
    {
        return $this->_getConfig()->isEnabled();
    }

    protected function _getConfig(): Enterprise_Invitation_Model_Config
    {
        $config = Mage::getSingleton('enterprise_invitation/config');
        if (!$config instanceof Enterprise_Invitation_Model_Config) {
            throw new Mage_Core_Exception('Invitation configuration model is unavailable.');
        }
        return $config;
    }
}
