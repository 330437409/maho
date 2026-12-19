<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward points refund block in creditmemo
 */
class Enterprise_Reward_Block_Adminhtml_Sales_Order_Creditmemo_Reward extends Mage_Adminhtml_Block_Template
{
    /**
     * Getter for current creditmemo.
     */
    public function getCreditmemo(): Mage_Sales_Model_Order_Creditmemo
    {
        $creditmemo = Mage::registry('current_creditmemo');
        if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
            throw new Mage_Core_Exception('Creditmemo is unavailable.');
        }
        return $creditmemo;
    }

    /**
     * Check whether can refund reward points to customer.
     */
    public function canRefundRewardPoints(): bool
    {
        if ($this->getCreditmemo()->getOrder()->getCustomerIsGuest()) {
            return false;
        }
        return $this->getRefundRewardPointsBalance() > 0;
    }

    /**
     * Return maximum points balance to refund.
     */
    public function getRefundRewardPointsBalance(): int
    {
        return (int) $this->getCreditmemo()->getData('reward_points_balance');
    }
}
