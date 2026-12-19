<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Refund to customer balance functionality block
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Sales_Order_Creditmemo_Controls extends Mage_Core_Block_Template
{
    /**
     * Check whether refund to customer balance is available.
     */
    public function canRefundToCustomerBalance(): bool
    {
        return !$this->_getCreditmemo()->getOrder()->getCustomerIsGuest();
    }

    /**
     * Check whether real amount can be refunded to customer balance.
     */
    public function canRefundMoneyToCustomerBalance(): bool
    {
        if ((float) $this->_getCreditmemo()->getGrandTotal()) {
            return false;
        }
        return !$this->_getCreditmemo()->getOrder()->getCustomerIsGuest();
    }

    /**
     * Pre-populate amount to be refunded to customer balance.
     */
    public function getReturnValue(): float
    {
        $max = (float) $this->_getCreditmemo()->getCustomerBalanceReturnMax();
        $rewardCurrencyBalance = (float) $this->_getCreditmemo()->getData('reward_currency_amount');

        if ($rewardCurrencyBalance > 0 && $rewardCurrencyBalance < $max) {
            $max -= $rewardCurrencyBalance;
        }

        return $max ?: 0.0;
    }

    /**
     * Fetch the current creditmemo object.
     */
    protected function _getCreditmemo(): Mage_Sales_Model_Order_Creditmemo
    {
        $creditmemo = Mage::registry('current_creditmemo');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
            throw new Mage_Core_Exception('Creditmemo is unavailable.');
        }
        return $creditmemo;
    }
}
