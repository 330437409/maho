<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering select cells
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Textselect extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Abstract
{
    /**
     * Renders column value when it is not editable
     */
    #[\Override]
    protected function _getNonEditableView(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $value = $row->getData($column->getIndex());
        $options = $column->getOptions();
        $label = is_array($options) && isset($options[$value]) ? (string) $options[$value] : (string) $value;
        return (string) $this->escapeHtml($label);
    }

    /**
     * Renders column as select when it is editable
     */
    #[\Override]
    protected function _getEditableView(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $selectName = 'items[' . $row->getId() . '][' . $column->getId() . ']';
        $html = '<select name="' . $selectName . '" class="action-select required-entry">';
        $value = $row->getData($column->getIndex());
        $html .= '<option value=""></option>';
        $options = $column->getOptions();
        foreach (is_array($options) ? $options : [] as $val => $label) {
            $selected = $val == $value && $value !== null ? ' selected="selected"' : '';
            $html .= '<option value="' . $val . '"' . $selected . '>' . $label . '</option>';
        }
        $html .= '</select>';
        return $html;
    }
}
