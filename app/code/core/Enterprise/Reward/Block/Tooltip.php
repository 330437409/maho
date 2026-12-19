<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Advertising Tooltip block to show different messages for gaining reward points
 */
class Enterprise_Reward_Block_Tooltip extends Mage_Core_Block_Template
{
    /**
     * Reward instance.
     */
    protected ?Enterprise_Reward_Model_Reward $_rewardInstance = null;

    /**
     * Reward action instance.
     */
    protected ?Enterprise_Reward_Model_Action_Abstract $_actionInstance = null;

    public function initRewardType(int|string $action): static
    {
        if ($action) {
            if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
                return $this;
            }
            $customer = Mage::getSingleton('customer/session')->getCustomer();
            if (!$customer instanceof Mage_Customer_Model_Customer) {
                return $this;
            }
            $reward = Mage::getSingleton('enterprise_reward/reward');
            if (!$reward instanceof Enterprise_Reward_Model_Reward) {
                return $this;
            }
            $this->_rewardInstance = $reward
                ->setCustomer($customer)
                ->setWebsiteId((int) Mage::app()->getStore()->getWebsiteId())
                ->loadByCustomer();
            $this->_actionInstance = $this->_rewardInstance->getActionInstance($action, true);
        }
        return $this;
    }

    /**
     * Getter for amount customer may be rewarded for current action.
     */
    public function getRewardAmount(float|int|string|null $amount = null, bool $asCurrency = false): ?string
    {
        if ($amount === null) {
            $value = $this->getData('reward_amount');
            $amount = is_int($value) || is_float($value) || is_string($value) ? $value : null;
        }
        return Mage::helper('enterprise_reward')->formatAmount($amount, $asCurrency);
    }

    public function renderLearnMoreLink(
        string $format = '<a href="%1$s">%2$s</a>',
        ?string $anchorText = null,
    ): string {
        $anchorText ??= Mage::helper('enterprise_reward')->__('Learn more...');
        return sprintf($format, Mage::helper('enterprise_reward')->getLandingPageUrl(), $anchorText);
    }

    /**
     * Set various template variables.
     */
    protected function _prepareTemplateData(): void
    {
        if ($this->_actionInstance !== null && $this->_rewardInstance !== null) {
            $this->addData([
                'reward_points' => $this->_rewardInstance->estimateRewardPoints($this->_actionInstance),
                'landing_page_url' => Mage::helper('enterprise_reward')->getLandingPageUrl(),
            ]);

            if ($this->_rewardInstance->getId()) {
                // estimate qty limitations (actually can be used without customer reward record)
                $qtyLimit = $this->_actionInstance->estimateRewardsQtyLimit();
                if ($qtyLimit !== null) {
                    $this->setData('qty_limit', $qtyLimit);
                }

                if ($this->hasData('guest_note')) {
                    $this->unsetData('guest_note');
                }

                $this->addData([
                    'points_balance' => $this->_rewardInstance->getPointsBalance(),
                    'currency_balance' => $this->_rewardInstance->getCurrencyAmount(),
                ]);
                // estimate monetary reward
                $amount = $this->_rewardInstance->estimateRewardAmount($this->_actionInstance);
                if ($amount !== null) {
                    $this->setData('reward_amount', $amount);
                }
            } elseif ($this->hasData('is_guest_note') && !$this->hasData('guest_note')) {
                $this->setData(
                    'guest_note',
                    Mage::helper('enterprise_reward')->__(
                        'Applies only to registered customers, may vary when logged in.',
                    ),
                );
            }
        }
    }

    /**
     * Check whether everything is set for output.
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $this->_prepareTemplateData();
        if ($this->_actionInstance === null
            || !$this->getData('reward_points')
            || ($this->hasData('qty_limit') && !$this->getData('qty_limit'))
        ) {
            return '';
        }
        return parent::_toHtml();
    }
}
