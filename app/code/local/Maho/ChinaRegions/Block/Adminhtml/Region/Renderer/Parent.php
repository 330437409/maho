<?php

/**
 * Show the parent name of a China region node.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Adminhtml_Region_Renderer_Parent extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    #[\Override]
    public function render(\Maho\DataObject $row): string
    {
        $parentId = (int) $row->getData('parent_id');
        if ($parentId <= 0) {
            return '';
        }

        /** @var Maho_ChinaRegions_Model_Region $parent */
        $parent = Mage::getModel('chinaregions/region')->load($parentId);
        return $this->escapeHtml((string) $parent->getName());
    }
}
