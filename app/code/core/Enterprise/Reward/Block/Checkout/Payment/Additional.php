<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Checkout reward payment block
 */
class Enterprise_Reward_Block_Checkout_Payment_Additional extends Mage_Core_Block_Template
{
    /**
     * Getter for customer.
     */
    public function getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::getSingleton('customer/session')->getCustomer();
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            $customer = Mage::getModel('customer/customer');
        }
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            throw new Mage_Core_Exception('Customer is unavailable.');
        }
        return $customer;
    }

    /**
     * Getter for quote.
     */
    public function getQuote(): ?Mage_Sales_Model_Quote
    {
        $session = Mage::getSingleton('checkout/session');
        return $session instanceof Mage_Checkout_Model_Session ? $session->getQuote() : null;
    }

    /**
     * Getter for reward.
     */
    public function getReward(): Enterprise_Reward_Model_Reward
    {
        $reward = $this->getData('reward');
        if (!$reward instanceof Enterprise_Reward_Model_Reward) {
            $model = Mage::getModel('enterprise_reward/reward');
            if (!$model instanceof Enterprise_Reward_Model_Reward) {
                throw new Mage_Core_Exception('Reward model is unavailable.');
            }
            $reward = $model
                ->setCustomer($this->getCustomer())
                ->setWebsiteId((int) Mage::app()->getStore()->getWebsiteId())
                ->loadByCustomer();
            $this->setData('reward', $reward);
        }
        return $reward;
    }

    /**
     * Return flag from quote to use reward points or not.
     */
    public function useRewardPoints(): bool
    {
        $quote = $this->getQuote();
        return $quote instanceof Mage_Sales_Model_Quote && (bool) $quote->getData('use_reward_points');
    }

    /**
     * Return true if customer can use his reward points.
     */
    public function getCanUseRewardPoints(): bool
    {
        $helper = Mage::helper('enterprise_reward');
        if (!$helper->getHasRates() || !$helper->isEnabledOnFront()) {
            return false;
        }

        $minPointsToUse = (int) $helper->getGeneralConfig(
            'min_points_balance',
            (int) Mage::app()->getWebsite()->getId(),
        );
        return $this->getCurrencyAmount() > 0 && $this->getPointsBalance() >= $minPointsToUse;
    }

    /**
     * Getter for points balance.
     */
    public function getPointsBalance(): int
    {
        return $this->getReward()->getPointsBalance();
    }

    /**
     * Getter for currency amount.
     */
    public function getCurrencyAmount(): float
    {
        return $this->getReward()->getCurrencyAmount();
    }

    /**
     * Check if customer has enough points to cover total.
     */
    public function isEnoughPoints(): bool
    {
        $quote = $this->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return false;
        }
        $baseGrandTotal = (float) $quote->getData('base_grand_total')
            + (float) $quote->getData('base_reward_currency_amount');
        return $this->getReward()->isEnoughPointsToCoverAmount($baseGrandTotal);
    }
}
