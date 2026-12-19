<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation observer
 */
class Enterprise_Invitation_Model_Observer
{
    protected ?Enterprise_Invitation_Model_Config $_config = null;

    protected function _getConfig(): Enterprise_Invitation_Model_Config
    {
        if ($this->_config === null) {
            $config = Mage::getSingleton('enterprise_invitation/config');
            if (!$config instanceof Enterprise_Invitation_Model_Config) {
                Mage::throwException('Invitation configuration model is unavailable.');
            }
            $this->_config = $config;
        }
        return $this->_config;
    }

    #[Maho\Config\Observer('customer_registration_is_allowed', area: 'frontend', type: 'singleton', id: 'enterprise_invitation_restrict_registration')]
    public function restrictCustomerRegistration(Maho\Event\Observer $observer): void
    {
        if (!$this->_getConfig()->isEnabledOnFront()) {
            return;
        }

        $event = $observer->getEvent();
        $result = $event ? $event->getData('result') : null;
        if (!$result instanceof Maho\DataObject) {
            return;
        }

        $helper = Mage::helper('enterprise_invitation');
        if (!$result->getData('is_allowed')) {
            $helper->isRegistrationAllowed(false);
        } else {
            $helper->isRegistrationAllowed(true);
            $result->setData('is_allowed', !$this->_getConfig()->getInvitationRequired());
        }
    }
}
