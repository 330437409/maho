<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance block for order
 */
class Enterprise_CustomerBalance_Block_Sales_Order_Customerbalance extends Mage_Core_Block_Template
{
    /**
     * Retrieve current parent block.
     */
    protected function _getParentTotals(): ?Mage_Sales_Block_Order_Totals
    {
        $parent = $this->getParentBlock();
        return $parent instanceof Mage_Sales_Block_Order_Totals ? $parent : null;
    }

    /**
     * Retrieve current order model instance.
     */
    public function getOrder(): ?Mage_Sales_Model_Order
    {
        return $this->_getParentTotals()?->getOrder();
    }

    /**
     * Retrieve totals source model.
     */
    public function getSource(): ?Maho\DataObject
    {
        $source = $this->_getParentTotals()?->getSource();
        return $source instanceof Maho\DataObject ? $source : null;
    }

    /**
     * Initialize customer balance order total.
     */
    public function initTotals(): static
    {
        $source = $this->getSource();
        if (!$source instanceof Maho\DataObject || (float) $source->getCustomerBalanceAmount() == 0) {
            return $this;
        }

        $parent = $this->_getParentTotals();
        if (!$parent) {
            return $this;
        }

        $total = new Maho\DataObject([
            'code'       => $this->getNameInLayout(),
            'block_name' => $this->getNameInLayout(),
            'area'       => $this->getArea(),
        ]);
        $after = $this->getData('after_total');
        if (!is_string($after) || $after === '') {
            $after = 'giftcards';
        }
        $parent->addTotal($total, $after);
        return $this;
    }

    public function getLabelProperties(): string
    {
        $parent = $this->getParentBlock();
        return $parent ? (string) $parent->getData('label_properties') : '';
    }

    public function getValueProperties(): string
    {
        $parent = $this->getParentBlock();
        return $parent ? (string) $parent->getData('value_properties') : '';
    }
}
