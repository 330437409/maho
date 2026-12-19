<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Adminhtml grid product qty column renderer
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Grid_Renderer_Wishlist_Qty extends Mage_Adminhtml_Block_Sales_Order_Create_Search_Grid_Renderer_Qty
{
    /**
     * Returns whether this qty field must be inactive
     */
    #[\Override]
    protected function _isInactive(Maho\DataObject $row): bool
    {
        $product = $row->getProduct();
        return $product instanceof Mage_Catalog_Model_Product
            && $product->getTypeId() == Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE;
    }
}
