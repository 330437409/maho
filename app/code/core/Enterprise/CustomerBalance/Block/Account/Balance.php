<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance block
 */
class Enterprise_CustomerBalance_Block_Account_Balance extends Mage_Core_Block_Template
{
    /**
     * Retrieve current customer balance in base currency.
     */
    public function getBalance(): float
    {
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();
        if (!$customerId) {
            return 0.0;
        }

        $model = Mage::getModel('enterprise_customerbalance/balance');
        if (!$model instanceof Enterprise_CustomerBalance_Model_Balance) {
            return 0.0;
        }

        $model->setCustomerId($customerId)->loadByCustomer();

        return $model->getAmount();
    }
}
