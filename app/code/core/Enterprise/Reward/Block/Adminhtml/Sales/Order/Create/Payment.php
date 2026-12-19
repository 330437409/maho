<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward Points Payment block in admin order creating process
 */
class Enterprise_Reward_Block_Adminhtml_Sales_Order_Create_Payment extends Mage_Core_Block_Template
{
    /**
     * Getter for order create model.
     */
    protected function _getOrderCreateModel(): Mage_Adminhtml_Model_Sales_Order_Create
    {
        $model = Mage::getSingleton('adminhtml/sales_order_create');
        if (!$model instanceof Mage_Adminhtml_Model_Sales_Order_Create) {
            throw new Mage_Core_Exception('Order create model is unavailable.');
        }
        return $model;
    }

    /**
     * Getter for quote.
     */
    public function getQuote(): Mage_Sales_Model_Quote
    {
        $quote = $this->_getOrderCreateModel()->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            throw new Mage_Core_Exception('Quote is unavailable.');
        }
        return $quote;
    }

    /**
     * Check whether can use customer reward points.
     */
    public function canUseRewardPoints(): bool
    {
        $quote = $this->getQuote();
        $websiteId = (int) Mage::app()->getStore($quote->getStoreId())->getWebsiteId();
        $minPointsBalance = (int) Mage::getStoreConfig(
            Enterprise_Reward_Model_Reward::XML_PATH_MIN_POINTS_BALANCE,
            $quote->getStoreId(),
        );

        return $this->getReward()->getPointsBalance() >= $minPointsBalance
            && Mage::helper('enterprise_reward')->isEnabledOnFront($websiteId)
            && (bool) Mage::getSingleton('admin/session')
                ->isAllowed(Enterprise_Reward_Helper_Data::XML_PATH_PERMISSION_AFFECT)
            && $this->getCurrencyAmount() > 0
            && (float) $quote->getData('base_grand_total')
                + (float) $quote->getData('base_reward_currency_amount') > 0;
    }

    /**
     * Retrieve reward points model.
     */
    public function getReward(): Enterprise_Reward_Model_Reward
    {
        $reward = $this->getData('reward');
        if (!$reward instanceof Enterprise_Reward_Model_Reward) {
            $model = Mage::getModel('enterprise_reward/reward');
            if (!$model instanceof Enterprise_Reward_Model_Reward) {
                throw new Mage_Core_Exception('Reward model is unavailable.');
            }
            $quote = $this->getQuote();
            $model->setCustomer($quote->getCustomer());
            $store = $quote->getStore();
            if ($store instanceof Mage_Core_Model_Store) {
                $model->setStore($store);
            }
            $reward = $model->loadByCustomer();
            $this->setData('reward', $reward);
        }
        return $reward;
    }

    #[\Override]
    protected function _toHtml(): string
    {
        $points = $this->getReward()->getPointsBalance();
        $amount = $this->getReward()->getCurrencyAmount();
        $rewardFormatted = Mage::helper('enterprise_reward')
            ->formatReward($points, $amount, $this->getQuote()->getStore()->getId());
        $this->setData('points_balance', $points)
            ->setData('currency_amount', $amount)
            ->setData(
                'use_label',
                $this->__('Use my reward points, %s are available.', $rewardFormatted),
            );
        return parent::_toHtml();
    }

    /**
     * Check if reward points applied in quote.
     */
    public function useRewardPoints(): bool
    {
        return (bool) $this->_getOrderCreateModel()->getQuote()?->getData('use_reward_points');
    }

    public function getPointsBalance(): int
    {
        return $this->getReward()->getPointsBalance();
    }

    public function getCurrencyAmount(): float
    {
        return $this->getReward()->getCurrencyAmount();
    }
}
