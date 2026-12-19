<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering status cells
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Status extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Abstract
{
    /**
     * Renders status column when it is not editable
     */
    #[\Override]
    protected function _getNonEditableView(Maho\DataObject $row): string
    {
        if ($row instanceof Enterprise_Rma_Model_Item) {
            return (string) $this->escapeHtml($row->getStatusLabel());
        }
        $column = $this->getColumn();
        $value = $column ? $row->getData($column->getIndex()) : '';
        return (string) $this->escapeHtml(is_scalar($value) ? (string) $value : '');
    }

    /**
     * Renders status column when it is editable
     */
    #[\Override]
    protected function _getEditableView(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $statusManager = $this->getStatusManager();
        $options = $statusManager ? $statusManager->getAllowedStatuses() : [];

        $selectName = 'items[' . $row->getId() . '][' . $column->getId() . ']';
        $html = '<select name="' . $selectName . '" class="action-select required-entry">';
        $value = $row->getData($column->getIndex());
        $html .= '<option value=""></option>';
        foreach ($options as $val => $label) {
            $selected = $val == $value && $value !== null ? ' selected="selected"' : '';
            $html .= '<option value="' . $val . '"' . $selected . '>' . $label . '</option>';
        }
        $html .= '</select>';
        return $html;
    }
}
