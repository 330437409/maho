<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport export HTML block
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Export_Html extends Mage_Adminhtml_Block_Template
{
    /**
     * List of reports by types
     *
     * @var array<string, array{title: string, reports: array<string, mixed>}>|null
     */
    protected ?array $_reportByTypes = null;

    /**
     * Set template file
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/support/sysreport/export/html.phtml');
    }

    /**
     * Retrieve system report model
     */
    public function getSystemReport(): ?Enterprise_Support_Model_Sysreport
    {
        $report = $this->getData('system_report');
        return $report instanceof Enterprise_Support_Model_Sysreport ? $report : null;
    }

    /**
     * Collect, prepare and retrieve report data by types
     *
     * @return array<string, array{title: string, reports: array<string, mixed>}>
     */
    public function getReportByTypes(): array
    {
        $sysreport = $this->getSystemReport();
        if (!$sysreport || !$sysreport->getId()) {
            return [];
        }

        if ($this->_reportByTypes !== null) {
            return $this->_reportByTypes;
        }

        $reportData = $sysreport->prepareSysReportData();
        if (!$reportData) {
            Mage::throwException(
                Mage::helper('enterprise_support')->__('Requested system report has no data to output.'),
            );
        }

        $helper = Mage::helper('enterprise_support');
        $this->_reportByTypes = [];
        $installedSysReportTypes = $helper->getSysReportTypes();
        foreach ($installedSysReportTypes as $typeName => $typeConfig) {
            $commands = is_array($typeConfig['commands'] ?? null) ? $typeConfig['commands'] : [];
            foreach ($commands as $command) {
                if (!is_string($command) || !array_key_exists($command, $reportData)) {
                    continue;
                }

                $this->_reportByTypes[$typeName] ??= [
                    'title' => (string) ($typeConfig['title'] ?? $typeName),
                    'reports' => [],
                ];
                $commandReports = $reportData[$command];
                $this->_reportByTypes[$typeName]['reports'] = array_merge(
                    $this->_reportByTypes[$typeName]['reports'],
                    $commandReports,
                );
            }
        }

        return $this->_reportByTypes;
    }

    /**
     * Retrieve system report title
     */
    public function getSysReportTitle(): string
    {
        $sysreport = $this->getSystemReport();
        if (!$sysreport || !$sysreport->getId()) {
            return '';
        }

        return $sysreport->getClientHost();
    }

    /**
     * Retrieve system report created at date
     */
    public function getSysReportCreateDate(): string
    {
        $sysreport = $this->getSystemReport();
        if (!$sysreport || !$sysreport->getId()) {
            return '';
        }

        return (string) $sysreport->getCreatedAt();
    }

    /**
     * Retrieve copyright text
     */
    public function getCopyrightText(): string
    {
        $sysreport = $this->getSystemReport();
        if (!$sysreport || !$sysreport->getId()) {
            return '';
        }

        $version = $this->escapeHtml($sysreport->getReportVersion());
        return Mage::helper('enterprise_support')->__(
            '&copy; Magento Inc., %s<br />v%s',
            date('Y'),
            $version,
        );
    }

    /**
     * Retrieve language code
     */
    public function getLang(): string
    {
        if (!$this->hasData('lang')) {
            $this->setData('lang', substr((string) Mage::app()->getLocale()->getLocaleCode(), 0, 2));
        }
        return (string) $this->getData('lang');
    }
}
