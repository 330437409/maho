<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Sysreport types column renderer
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Grid_Column_Renderer_Types extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Render system report types row
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $reportTypes = $row->getData('report_types');
        if (is_array($reportTypes)) {
            $reportTypes = implode(',', $reportTypes);
        }
        $reportTypes = (string) $reportTypes;
        $result = [];
        $types = explode(',', $reportTypes);
        $helper = Mage::helper('enterprise_support');
        $typeToLabelMap = $helper->getSysReportTypeToLabelMap();
        foreach ($types as $type) {
            $result[] = $typeToLabelMap[$type] ?? $type;
        }
        if (count($typeToLabelMap) === count($result)) {
            return '<strong>' . $helper->__('All') . '</strong>';
        }
        return implode(', ', $result);
    }
}
