<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Adminhtml grid product price column custom renderer for last ordered items
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Grid_Renderer_Ordered_Price extends Mage_Adminhtml_Block_Sales_Order_Create_Search_Grid_Renderer_Price
{
    /**
     * Render price for last ordered item
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        // Show base price of product - the real price will be shown when user configures product (if needed)
        $product = $row->getProduct();
        $price = $product instanceof Mage_Catalog_Model_Product ? $product->getPrice() : 0.0;
        $price = (float) $price * $this->_getRate($row);
        $currencyCode = $this->_getCurrencyCode($row);
        if ($currencyCode) {
            $locale = Mage::app()->getLocale();
            return $locale->formatCurrency($price, $currencyCode);
        }
        return sprintf('%F', $price);
    }
}
