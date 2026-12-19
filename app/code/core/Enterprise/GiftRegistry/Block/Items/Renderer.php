<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift Registry Item list render block for simple and default product
 */
class Enterprise_GiftRegistry_Block_Items_Renderer extends Mage_Checkout_Block_Cart_Item_Renderer
{
    /**
     * Get html for MAP product enabled
     */
    #[\Override]
    public function getMsrpHtml(Mage_Sales_Model_Quote_Item_Abstract $item): string
    {
        $product = $item->getProduct();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return '';
        }

        $block = $this->_preparePriceBlock($product);
        $html = $block->setDisplayMinimalPrice(true)->toHtml();
        $product->setRealPriceHtml($html);

        return (string) $this->_getPriceContent($product);
    }
}
