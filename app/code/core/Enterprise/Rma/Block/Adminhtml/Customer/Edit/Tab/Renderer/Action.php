<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Adminhtml customer orders grid action column item renderer
 */
class Enterprise_Rma_Block_Adminhtml_Customer_Edit_Tab_Renderer_Action extends Mage_Adminhtml_Block_Sales_Reorder_Renderer_Action
{
    /**
     * Render field HTML for column
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $actions = [];
        if ($row->getData('is_returnable')) {
            $actions[] = [
                '@' => ['href' => $this->getUrl('*/rma/new', ['order_id' => $row->getId()])],
                '#' => Mage::helper('enterprise_rma')->__('Return'),
            ];
        }
        $link1 = parent::render($row);
        $link2 = $this->_actionsToHtml($actions);
        $separator = $link1 && $link2 ? '<span class="separator">|</span>' : '';
        return $link1 . $separator . $link2;
    }
}
