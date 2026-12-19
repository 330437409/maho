<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport view tabs
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_View_Tabs extends Mage_Adminhtml_Block_Widget_Tabs
{
    /**
     * Set Block ID
     * Set Destination Element ID
     * Set Title
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('sysreport_info_tabs');
        $this->setDestElementId('view_form');
        $this->setTitle(Mage::helper('enterprise_support')->__('System Report Information'));
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $sysreport = $this->getSystemReport();
        if (!$sysreport) {
            Mage::throwException(
                Mage::helper('enterprise_support')->__('Requested system report has no data to display.'),
            );
        }
        $reportData = $sysreport->prepareSysReportData();
        if (!$reportData) {
            Mage::throwException(
                Mage::helper('enterprise_support')->__('Requested system report has no data to display.'),
            );
        }

        $helper = Mage::helper('enterprise_support');
        $installedSysReportTypes = $helper->getSysReportTypes();
        foreach ($installedSysReportTypes as $typeName => $typeConfig) {
            $needToAddTab = false;
            $gridsData = [];
            $commands = is_array($typeConfig['commands'] ?? null) ? $typeConfig['commands'] : [];
            foreach ($commands as $command) {
                if (!is_string($command) || !array_key_exists($command, $reportData)) {
                    continue;
                }
                $needToAddTab = true;
                $gridsData[$command] = $reportData[$command];
            }

            if ($needToAddTab) {
                $block = $this->getLayout()->createBlock(
                    'enterprise_support/adminhtml_sysreport_view_tab',
                );
                if ($block instanceof Enterprise_Support_Block_Adminhtml_Sysreport_View_Tab) {
                    $block->setGridsData($gridsData);
                    $this->addTab($typeName, [
                        'label' => (string) ($typeConfig['title'] ?? $typeName),
                        'content' => $block->toHtml(),
                    ]);
                }
            }
        }

        return parent::_prepareLayout();
    }

    /**
     * Retrieve system report object
     */
    public function getSystemReport(): ?Enterprise_Support_Model_Sysreport
    {
        $report = $this->getData('system_report');
        if (!$report instanceof Enterprise_Support_Model_Sysreport) {
            $report = Mage::registry('current_sysreport');
            if ($report instanceof Enterprise_Support_Model_Sysreport) {
                $this->setData('system_report', $report);
            }
        }
        return $report instanceof Enterprise_Support_Model_Sysreport ? $report : null;
    }
}
