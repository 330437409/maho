<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Backup grid code dump renderer
 */
class Enterprise_Support_Block_Adminhtml_Backup_Grid_Column_Renderer_Code extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Render Code Dump
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        if (!$row instanceof Enterprise_Support_Model_Backup) {
            return '';
        }
        $items = $row->getItems();
        $item = $items['code'] ?? null;
        if (!$item instanceof Enterprise_Support_Model_Backup_Item_Abstract) {
            return '';
        }
        return Mage::helper('enterprise_support')->getItemStatusLabel($item);
    }
}
