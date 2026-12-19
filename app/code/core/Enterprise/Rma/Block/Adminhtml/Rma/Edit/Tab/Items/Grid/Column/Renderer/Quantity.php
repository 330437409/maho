<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering quantity cells
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Quantity extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Renders quantity as integer
     */
    #[\Override]
    protected function _getValue(Maho\DataObject $row): string|int
    {
        if ($row->getData('product_type') == Mage_Catalog_Model_Product_Type::TYPE_BUNDLE) {
            return '';
        }
        $quantity = 0.0;
        $order = Mage::registry('current_order');
        $orderItemId = $row->getData('order_item_id');
        if ($order instanceof Mage_Sales_Model_Order && $orderItemId) {
            $orderItem = $order->getItemById($orderItemId);
            if ($orderItem) {
                $quantity = (float) $orderItem->getQtyShipped() - (float) $orderItem->getData('qty_returned');
            }
        } elseif ($row->getData('available_qty') !== null) {
            $quantity = (float) $row->getData('available_qty');
        }
        if ($row->getData('is_qty_decimal')) {
            return sprintf('%01.4f', $quantity);
        }
        return (int) $quantity;
    }
}
