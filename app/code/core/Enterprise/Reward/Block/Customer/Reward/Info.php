<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Customer account reward points balance block
 */
class Enterprise_Reward_Block_Customer_Reward_Info extends Mage_Core_Block_Template
{
    protected ?Enterprise_Reward_Model_Reward $_rewardInstance = null;

    /**
     * Render if there is a customer and a balance.
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $customer = Mage::getSingleton('customer/session')->getCustomer();
        if ($customer instanceof Mage_Customer_Model_Customer && $customer->getId()) {
            $reward = Mage::getModel('enterprise_reward/reward');
            if ($reward instanceof Enterprise_Reward_Model_Reward) {
                $this->_rewardInstance = $reward
                    ->setCustomer($customer)
                    ->setWebsiteId((int) Mage::app()->getWebsite()->getId())
                    ->loadByCustomer();
                if ($this->_rewardInstance->getId()) {
                    $this->_prepareTemplateData();
                    return parent::_toHtml();
                }
            }
        }
        return '';
    }

    /**
     * Set various variables requested by template.
     */
    protected function _prepareTemplateData(): void
    {
        if (!$this->_rewardInstance instanceof Enterprise_Reward_Model_Reward) {
            return;
        }
        $maxBalance = (int) Mage::helper('enterprise_reward')->getGeneralConfig('max_points_balance');
        $minBalance = (int) Mage::helper('enterprise_reward')->getGeneralConfig('min_points_balance');
        $balance = $this->_rewardInstance->getPointsBalance();
        $this->addData([
            'points_balance' => $balance,
            'currency_balance' => $this->_rewardInstance->getCurrencyAmount(),
            'pts_to_amount_rate_pts' => $this->_rewardInstance->getRateToCurrency()->getPoints(true),
            'pts_to_amount_rate_amount' => $this->_rewardInstance->getRateToCurrency()->getCurrencyAmount(),
            'amount_to_pts_rate_amount' => $this->_rewardInstance->getRateToPoints()->getCurrencyAmount(),
            'amount_to_pts_rate_pts' => $this->_rewardInstance->getRateToPoints()->getPoints(true),
            'max_balance' => $maxBalance,
            'is_max_balance_reached' => $balance >= $maxBalance,
            'min_balance' => $minBalance,
            'is_min_balance_reached' => $balance >= $minBalance,
            'expire_in' => (int) Mage::helper('enterprise_reward')->getGeneralConfig('expiration_days'),
            'is_history_published' => (int) Mage::helper('enterprise_reward')->getGeneralConfig('publish_history'),
        ]);
    }
}
