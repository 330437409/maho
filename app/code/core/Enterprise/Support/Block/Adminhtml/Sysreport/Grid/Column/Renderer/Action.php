<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Sysreport grid action column renderer
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Grid_Column_Renderer_Action extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Action
{
    /**
     * Renders column
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        if ($column === null) {
            return '&nbsp;';
        }
        $actions = $column->getActions();
        if (empty($actions)) {
            return '&nbsp;';
        }
        $actionLinks = [];
        foreach ($actions as $action) {
            if (is_array($action)) {
                $actionLinks[] = $this->_toLinkHtml($action, $row);
            }
        }
        return implode('&nbsp;|&nbsp;', $actionLinks);
    }
}
