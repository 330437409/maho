<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward sales order invoice total model
 */
class Enterprise_Reward_Model_Total_Invoice_Reward extends Mage_Sales_Model_Order_Invoice_Total_Abstract
{
    #[\Override]
    public function collect(Mage_Sales_Model_Order_Invoice $invoice): static
    {
        $order = $invoice->getOrder();
        $rewardCurrencyAmountLeft = (float) $order->getData('reward_currency_amount')
            - (float) $order->getData('rwrd_currency_amount_invoiced');
        $baseRewardCurrencyAmountLeft = (float) $order->getData('base_reward_currency_amount')
            - (float) $order->getData('base_rwrd_crrncy_amt_invoiced');
        if ($order->getData('base_reward_currency_amount') && $baseRewardCurrencyAmountLeft > 0) {
            $invoiceBaseGrandTotal = (float) $invoice->getData('base_grand_total');
            if ($baseRewardCurrencyAmountLeft < $invoiceBaseGrandTotal) {
                $invoice->setData(
                    'grand_total',
                    (float) $invoice->getData('grand_total') - $rewardCurrencyAmountLeft,
                );
                $invoice->setData('base_grand_total', $invoiceBaseGrandTotal - $baseRewardCurrencyAmountLeft);
            } else {
                $rewardCurrencyAmountLeft = (float) $invoice->getData('grand_total');
                $baseRewardCurrencyAmountLeft = $invoiceBaseGrandTotal;

                $invoice->setData('grand_total', 0);
                $invoice->setData('base_grand_total', 0);
            }
            $pointValue = (float) $order->getData('reward_points_balance')
                / (float) $order->getData('base_reward_currency_amount');
            $rewardPointsBalance = (int) ($baseRewardCurrencyAmountLeft * ceil($pointValue));
            $rewardPointsBalanceLeft = (int) $order->getData('reward_points_balance')
                - (int) $order->getData('reward_points_balance_invoiced');
            if ($rewardPointsBalance > $rewardPointsBalanceLeft) {
                $rewardPointsBalance = $rewardPointsBalanceLeft;
            }
            $invoice->setData('reward_points_balance', $rewardPointsBalance);
            $invoice->setData('reward_currency_amount', $rewardCurrencyAmountLeft);
            $invoice->setData('base_reward_currency_amount', $baseRewardCurrencyAmountLeft);
        }
        return $this;
    }
}
