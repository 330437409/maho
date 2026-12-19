<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering action grid cells
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Action extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Action
{
    /**
     * Renders column
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        $actions = $column ? $column->getActions() : null;
        if (empty($actions)) {
            return '&nbsp;';
        }

        $out = '<input type="hidden" id="h' . $row->getId() . '" name="h' . $row->getId() . '" value="' . $row->getId()
            . '" class="rowId" />';
        $out .= '<input type="hidden" name="items[' . $row->getId() . '][order_item_id]" value="'
            . $row->getData('order_item_id') . '" />';
        $separator = '';
        $status = $row->getData('status');
        $isFinal = in_array($status, [
            Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_DENIED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_REJECTED,
        ], true);
        foreach ($actions as $action) {
            if (!(isset($action['status_depended']) && $isFinal)) {
                $out .= $separator . $this->_toLinkHtml($action, $row);
                $separator = '<span class="separator">|</span>';
            }
        }
        return $out;
    }
}
