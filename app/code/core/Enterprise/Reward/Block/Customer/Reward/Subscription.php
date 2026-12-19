<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward Points Settings form
 */
class Enterprise_Reward_Block_Customer_Reward_Subscription extends Mage_Core_Block_Template
{
    /**
     * Getter for RewardUpdateNotification.
     */
    public function isSubscribedForUpdates(): bool
    {
        return (bool) $this->_getCustomer()->getData('reward_update_notification');
    }

    /**
     * Getter for RewardWarningNotification.
     */
    public function isSubscribedForWarnings(): bool
    {
        return (bool) $this->_getCustomer()->getData('reward_warning_notification');
    }

    /**
     * Retrieve customer model.
     */
    protected function _getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::getSingleton('customer/session')->getCustomer();
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            throw new Mage_Core_Exception('Customer is unavailable.');
        }
        return $customer;
    }

    /**
     * Returns form action URL.
     */
    public function getActionUrl(): string
    {
        return $this->getUrl(
            'reward/customer/saveSettings',
            ['_secure' => (bool) $this->_isSecure()],
        );
    }
}
