<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Qty field renderer
 */
class Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Grid_Renderer_Qty extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Renders qty column
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $isDisabled = ($row->getCode() == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_SKU)
            || $row->getIsConfigureDisabled()
            || $row->getIsQtyDisabled();
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }

        $html = '<input type="text" ';
        $html .= 'name="' . $column->getId() . '" ';
        $html .= 'value="' . $this->escapeHtml($row->getData($column->getIndex())) . '" ';
        $html .= $isDisabled ? 'disabled="disabled" ' : '';
        $html .= 'class="input-text ' . $column->getInlineCss() . '"/>';
        return $html;
    }
}
