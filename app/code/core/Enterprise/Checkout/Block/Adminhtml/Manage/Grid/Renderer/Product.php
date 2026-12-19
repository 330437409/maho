<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Adminhtml grid product name column renderer
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Grid_Renderer_Product extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Text
{
    /**
     * Render product name to add Configure link
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $rendered = parent::render($row);
        $column = $this->getColumn();
        $grid = $column?->getGrid();
        $listType = $grid instanceof Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
            ? $grid->getListType()
            : '';
        $product = null;
        if ($row instanceof Mage_Catalog_Model_Product) {
            $product = $row;
        } elseif ($row instanceof Mage_Wishlist_Model_Item || $row instanceof Mage_Sales_Model_Order_Item) {
            $product = $row->getProduct();
        }
        if ($product && $product->canConfigure()) {
            $style = '';
            $prodAttributes = sprintf('list_type = "%s" item_id = %s', $listType, $row->getId());
        } else {
            $style = 'style="color: #CCC;"';
            $prodAttributes = 'disabled="disabled"';
        }
        return sprintf(
            '<a href="javascript:void(0)" %s class="f-right" %s>%s</a>',
            $style,
            $prodAttributes,
            Mage::helper('sales')->__('Configure'),
        ) . $rendered;
    }
}
