<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Bundle product renderer
 */
class Enterprise_Rma_Block_Adminhtml_Product_Bundle_Product extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Text
{
    /**
     * Render product name to add Configure link
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $rendered = parent::render($row);
        $link = '';
        if ($row->getData('product_type') == Mage_Catalog_Model_Product_Type::TYPE_BUNDLE) {
            $link = sprintf(
                '<a href="javascript:void(0)" style="float: right;" class="product_to_add" id="productId_%s">%s</a>',
                $row->getId(),
                Mage::helper('enterprise_rma')->__('Select Items'),
            );
        }
        return $rendered . $link;
    }
}
