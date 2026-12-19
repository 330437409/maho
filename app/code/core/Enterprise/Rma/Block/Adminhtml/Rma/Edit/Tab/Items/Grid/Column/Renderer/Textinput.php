<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering text input cells
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Textinput extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Abstract
{
    /**
     * Renders quantity as integer
     */
    #[\Override]
    protected function _getValue(Maho\DataObject $row): string|int
    {
        $quantity = parent::_getValue($row);
        if (!$row->getData('is_qty_decimal')) {
            return (int) $quantity;
        }
        return (string) $quantity;
    }

    /**
     * Renders column as input when it is editable
     */
    #[\Override]
    protected function _getEditableView(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $value = $row->getData($column->getIndex());
        if (!$row->getData('is_qty_decimal') && $value !== null) {
            $value = (int) $value;
        }
        $class = 'input-text ' . $column->getValidateClass();
        $html = '<input type="text" ';
        $html .= 'name="items[' . $row->getId() . '][' . $column->getId() . ']" ';
        $html .= 'value="' . $value . '" ';
        $statusManager = $this->getStatusManager();
        if ($statusManager && $statusManager->getAttributeIsDisabled((string) $column->getId())) {
            $html .= ' disabled="disabled" ';
            $class .= ' disabled ';
        }
        $html .= 'class="' . $class . '" />';
        return $html;
    }
}
