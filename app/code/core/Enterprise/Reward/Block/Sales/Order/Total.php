<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward order total block
 */
class Enterprise_Reward_Block_Sales_Order_Total extends Mage_Core_Block_Template
{
    /**
     * Get label cell tag properties.
     */
    public function getLabelProperties(): string
    {
        $parent = $this->getParentBlock();
        return $parent ? (string) $parent->getLabelProperties() : '';
    }

    /**
     * Get order object.
     */
    public function getOrder(): ?Mage_Sales_Model_Order
    {
        $order = $this->getParentBlock()?->getOrder();
        return $order instanceof Mage_Sales_Model_Order ? $order : null;
    }

    /**
     * Get totals source object.
     */
    public function getSource(): ?Maho\DataObject
    {
        $source = $this->getParentBlock()?->getSource();
        return $source instanceof Maho\DataObject ? $source : null;
    }

    /**
     * Get value cell tag properties.
     */
    public function getValueProperties(): string
    {
        $parent = $this->getParentBlock();
        return $parent ? (string) $parent->getValueProperties() : '';
    }

    /**
     * Initialize reward points totals.
     */
    public function initTotals(): static
    {
        $order = $this->getOrder();
        $source = $this->getSource();
        if ($order !== null
            && $source !== null
            && (float) $order->getData('base_reward_currency_amount')
        ) {
            $value = -(float) $source->getData('reward_currency_amount');

            $parent = $this->getParentBlock();
            if ($parent && method_exists($parent, 'addTotal')) {
                $parent->addTotal(new Maho\DataObject([
                    'code' => 'reward_points',
                    'strong' => false,
                    'label' => Mage::helper('enterprise_reward')->formatReward(
                        (int) $source->getData('reward_points_balance'),
                    ),
                    'value' => $source instanceof Mage_Sales_Model_Order_Creditmemo ? -$value : $value,
                ]));
            }
        }

        return $this;
    }
}
