<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward sales quote total model
 */
class Enterprise_Reward_Model_Total_Quote_Reward extends Mage_Sales_Model_Quote_Address_Total_Abstract
{
    public function __construct()
    {
        $this->setCode('reward');
    }

    #[\Override]
    public function collect(Mage_Sales_Model_Quote_Address $address): static
    {
        $quote = $address->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        $store = $quote->getStore();
        if (!$store instanceof Mage_Core_Model_Store
            || !Mage::helper('enterprise_reward')->isEnabledOnFront((int) $store->getWebsiteId())
        ) {
            return $this;
        }

        $addressBaseGrandTotal = (float) $address->getData('base_grand_total');
        if (!$quote->getData('reward_points_total_reseted') && $addressBaseGrandTotal > 0) {
            $quote->setData('reward_points_balance', 0)
                ->setData('reward_currency_amount', 0)
                ->setData('base_reward_currency_amount', 0);
            $address->setData('reward_points_balance', 0)
                ->setData('reward_currency_amount', 0)
                ->setData('base_reward_currency_amount', 0);
            $quote->setData('reward_points_total_reseted', true);
        }

        if ($addressBaseGrandTotal >= 0
            && $quote->getCustomer()->getId()
            && $quote->getData('use_reward_points')
        ) {
            $reward = $quote->getData('reward_instance');
            if (!$reward instanceof Enterprise_Reward_Model_Reward || !$reward->getId()) {
                $model = Mage::getModel('enterprise_reward/reward');
                if (!$model instanceof Enterprise_Reward_Model_Reward) {
                    return $this;
                }
                $reward = $model
                    ->setCustomer($quote->getCustomer())
                    ->setCustomerId((int) $quote->getCustomer()->getId())
                    ->setWebsiteId((int) $store->getWebsiteId())
                    ->loadByCustomer();
            }
            $pointsLeft = $reward->getPointsBalance() - (int) $quote->getData('reward_points_balance');
            $rewardCurrencyAmountLeft = (float) $store->convertPrice($reward->getCurrencyAmount())
                - (float) $quote->getData('reward_currency_amount');
            $baseRewardCurrencyAmountLeft = $reward->getCurrencyAmount()
                - (float) $quote->getData('base_reward_currency_amount');
            if ($baseRewardCurrencyAmountLeft >= $addressBaseGrandTotal) {
                $pointsBalanceUsed = $reward->getPointsEquivalent($addressBaseGrandTotal);
                $pointsCurrencyAmountUsed = (float) $address->getData('grand_total');
                $basePointsCurrencyAmountUsed = $addressBaseGrandTotal;

                $address->setData('grand_total', 0);
                $address->setData('base_grand_total', 0);
            } else {
                $pointsBalanceUsed = $reward->getPointsEquivalent($baseRewardCurrencyAmountLeft);
                if ($pointsBalanceUsed > $pointsLeft) {
                    $pointsBalanceUsed = max(0, $pointsLeft);
                }
                $pointsCurrencyAmountUsed = $rewardCurrencyAmountLeft;
                $basePointsCurrencyAmountUsed = $baseRewardCurrencyAmountLeft;

                $address->setData(
                    'grand_total',
                    (float) $address->getData('grand_total') - $pointsCurrencyAmountUsed,
                );
                $address->setData(
                    'base_grand_total',
                    $addressBaseGrandTotal - $basePointsCurrencyAmountUsed,
                );
            }
            $quote->setData(
                'reward_points_balance',
                (int) $quote->getData('reward_points_balance') + $pointsBalanceUsed,
            );
            $quote->setData(
                'reward_currency_amount',
                (float) $quote->getData('reward_currency_amount') + $pointsCurrencyAmountUsed,
            );
            $quote->setData(
                'base_reward_currency_amount',
                (float) $quote->getData('base_reward_currency_amount') + $basePointsCurrencyAmountUsed,
            );

            $address->setData('reward_points_balance', $pointsBalanceUsed);
            $address->setData('reward_currency_amount', $pointsCurrencyAmountUsed);
            $address->setData('base_reward_currency_amount', $basePointsCurrencyAmountUsed);
        }
        return $this;
    }

    #[\Override]
    public function fetch(Mage_Sales_Model_Quote_Address $address): static
    {
        $quote = $address->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        $store = $quote->getStore();
        if (!$store instanceof Mage_Core_Model_Store
            || !Mage::helper('enterprise_reward')->isEnabledOnFront((int) $store->getWebsiteId())
        ) {
            return $this;
        }
        if ($address->getData('reward_currency_amount')) {
            $address->addTotal([
                'code' => $this->getCode(),
                'title' => Mage::helper('enterprise_reward')->formatReward(
                    (int) $address->getData('reward_points_balance'),
                ),
                'value' => -(float) $address->getData('reward_currency_amount'),
            ]);
        }
        return $this;
    }
}
