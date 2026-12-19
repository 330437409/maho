<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering reason select cells
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Reasonselect extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Abstract
{
    protected function _getReasonOtherAttribute(): ?Enterprise_Rma_Model_Item_Attribute
    {
        $itemForm = Mage::getModel('enterprise_rma/item_form');
        if (!$itemForm instanceof Enterprise_Rma_Model_Item_Form) {
            return null;
        }
        $itemForm->setFormCode('default');
        $attribute = $itemForm->getAttribute('reason_other');
        return $attribute instanceof Enterprise_Rma_Model_Item_Attribute ? $attribute : null;
    }

    /**
     * Renders column as select when it is editable
     */
    #[\Override]
    protected function _getEditableView(Maho\DataObject $row): string
    {
        $rmaItemAttribute = $this->_getReasonOtherAttribute();
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $selectName = 'items[' . $row->getId() . '][' . $column->getId() . ']';
        $html = '<select name="' . $selectName . '" class="action-select reason required-entry">'
            . '<option value=""></option>';

        $selectedIndex = $row->getData($column->getIndex());
        $options = $column->getOptions();
        foreach (is_array($options) ? $options : [] as $val => $label) {
            $selected = $selectedIndex !== null && $val == $selectedIndex ? ' selected="selected"' : '';
            $html .= '<option value="' . $val . '"' . $selected . '>' . $label . '</option>';
        }

        if ($rmaItemAttribute && $rmaItemAttribute->getId()) {
            $selected = $selectedIndex == 0 && $row->getData('reason_other') != '' ? ' selected="selected"' : '';
            $html .= '<option value="other"' . $selected . '>' . $rmaItemAttribute->getStoreLabel() . '</option>';
        }

        $html .= '</select>';
        $html .= '<input type="text" '
            . 'name="items[' . $row->getId() . '][reason_other]" '
            . 'value="' . $this->escapeHtml($row->getData('reason_other')) . '" '
            . 'maxlength="255" '
            . 'class="input-text ' . $column->getInlineCss() . '" '
            . 'style="display:none" />';

        return $html;
    }

    /**
     * Renders column as select when it is not editable
     */
    #[\Override]
    protected function _getNonEditableView(Maho\DataObject $row): string
    {
        $rmaItemAttribute = $this->_getReasonOtherAttribute();
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $value = $row->getData($column->getIndex());
        $reasonOther = (string) $row->getData('reason_other');

        if ($value == 0 && $reasonOther !== '') {
            $html = $rmaItemAttribute && $rmaItemAttribute->getId()
                ? $rmaItemAttribute->getStoreLabel() . ':&nbsp;'
                : '';

            if (strlen($reasonOther) > 18) {
                $html .= '<a class="item_reason_other">'
                    . $this->escapeHtml(substr($reasonOther, 0, 15)) . '...'
                    . '</a>';

                $html .= '<input type="hidden" '
                    . 'name="items[' . $row->getId() . '][' . $rmaItemAttribute?->getAttributeCode() . ']" '
                    . 'value="' . $this->escapeHtml($reasonOther) . '" />';
            } else {
                $html .= $this->escapeHtml($reasonOther);
            }
        } else {
            $options = $column->getOptions();
            $label = is_array($options) && isset($options[$value]) ? (string) $options[$value] : (string) $value;
            $html = (string) $this->escapeHtml($label);
        }

        return $html;
    }
}
