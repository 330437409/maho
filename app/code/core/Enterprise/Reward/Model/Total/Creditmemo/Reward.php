<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward sales order creditmemo total model
 */
class Enterprise_Reward_Model_Total_Creditmemo_Reward extends Mage_Sales_Model_Order_Creditmemo_Total_Abstract
{
    #[\Override]
    public function collect(Mage_Sales_Model_Order_Creditmemo $creditmemo): static
    {
        $order = $creditmemo->getOrder();
        $rewardCurrencyAmountLeft = (float) $order->getData('rwrd_currency_amount_invoiced')
            - (float) $order->getData('rwrd_crrncy_amnt_refunded');
        $baseRewardCurrencyAmountLeft = (float) $order->getData('base_rwrd_crrncy_amt_invoiced')
            - (float) $order->getData('base_rwrd_crrncy_amnt_refnded');
        if ($order->getData('base_reward_currency_amount') && $baseRewardCurrencyAmountLeft > 0) {
            $creditmemoBaseGrandTotal = (float) $creditmemo->getData('base_grand_total');
            if ($baseRewardCurrencyAmountLeft >= $creditmemoBaseGrandTotal) {
                $rewardCurrencyAmountLeft = (float) $creditmemo->getData('grand_total');
                $baseRewardCurrencyAmountLeft = $creditmemoBaseGrandTotal;
                $creditmemo->setData('grand_total', 0);
                $creditmemo->setData('base_grand_total', 0);
                $creditmemo->setData('allow_zero_grand_total', true);
            } else {
                $creditmemo->setData(
                    'grand_total',
                    (float) $creditmemo->getData('grand_total') - $rewardCurrencyAmountLeft,
                );
                $creditmemo->setData(
                    'base_grand_total',
                    $creditmemoBaseGrandTotal - $baseRewardCurrencyAmountLeft,
                );
            }
            $pointValue = (float) $order->getData('reward_points_balance')
                / (float) $order->getData('base_reward_currency_amount');
            $rewardPointsBalance = (int) ($baseRewardCurrencyAmountLeft * ceil($pointValue));
            $rewardPointsBalanceLeft = (int) $order->getData('reward_points_balance')
                - (int) $order->getData('reward_points_balance_refunded');
            if ($rewardPointsBalance > $rewardPointsBalanceLeft) {
                $rewardPointsBalance = $rewardPointsBalanceLeft;
            }
            $creditmemo->setData('reward_points_balance', $rewardPointsBalance);
            $creditmemo->setData('reward_currency_amount', $rewardCurrencyAmountLeft);
            $creditmemo->setData('base_reward_currency_amount', $baseRewardCurrencyAmountLeft);
        }
        return $this;
    }
}
