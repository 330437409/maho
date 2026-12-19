<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance history block
 */
class Enterprise_CustomerBalance_Block_Account_History extends Mage_Core_Block_Template
{
    /**
     * Balance history action names.
     *
     * @var array<int, string>|null
     */
    protected ?array $_actionNames = null;

    /**
     * Check if history can be shown to customer.
     */
    public function canShow(): bool
    {
        return Mage::getStoreConfigFlag('customer/enterprise_customerbalance/show_history');
    }

    /**
     * Retrieve history events collection.
     */
    public function getEvents(): ?Enterprise_CustomerBalance_Model_Resource_Balance_History_Collection
    {
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();
        if (!$customerId) {
            return null;
        }

        $model = Mage::getModel('enterprise_customerbalance/balance_history');
        if (!$model instanceof Enterprise_CustomerBalance_Model_Balance_History) {
            return null;
        }

        $collection = $model->getCollection();
        if (!$collection instanceof Enterprise_CustomerBalance_Model_Resource_Balance_History_Collection) {
            return null;
        }

        $collection->addFieldToFilter('customer_id', $customerId)
            ->addFieldToFilter('website_id', Mage::app()->getStore()->getWebsiteId())
            ->addOrder('updated_at', 'DESC')
            ->addOrder('history_id', 'DESC');

        return $collection;
    }

    /**
     * Retrieve action labels.
     *
     * @return array<int, string>
     */
    public function getActionNames(): array
    {
        if ($this->_actionNames === null) {
            $history = Mage::getSingleton('enterprise_customerbalance/balance_history');
            $this->_actionNames = $history instanceof Enterprise_CustomerBalance_Model_Balance_History
                ? $history->getActionNamesArray()
                : [];
        }
        return $this->_actionNames;
    }

    /**
     * Retrieve action label.
     */
    public function getActionLabel(int|string|null $action): string
    {
        $names = $this->getActionNames();
        $action = (int) $action;
        return $names[$action] ?? '';
    }
}
