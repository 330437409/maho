<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events grid bitmask renderer
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event_Grid_Column_Renderer_Bitmask extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Text
{
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        if (!$column) {
            return '';
        }
        $value = (int) $row->getData($column->getIndex());
        $result = [];
        $options = $column->getOptions();
        if (is_array($options)) {
            foreach ($options as $option => $label) {
                if (($value & (int) $option) == (int) $option) {
                    $result[] = (string) $label;
                }
            }
        }

        return (string) $this->escapeHtml(implode(', ', $result));
    }
}
