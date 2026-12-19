<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport model
 */
class Enterprise_Support_Model_Sysreport extends Mage_Core_Model_Abstract
{
    /**
     * Set resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/sysreport');
    }

    /**
     * Prepare system report data for output in HTML format
     *
     * @return array<string, array<string, array<string, mixed>>>|false
     */
    public function prepareSysReportData(): array|false
    {
        $reportData = $this->getData('report_data');
        if (!$this->hasData('report_data') || empty($reportData) || !is_array($reportData)) {
            return false;
        }

        /** @var Enterprise_Support_Helper_Data $helper */
        $helper = Mage::helper('enterprise_support');
        $preparedData = [];
        foreach ($reportData as $command => $reports) {
            if (!is_array($reports) || $reports === []) {
                continue;
            }
            foreach ($reports as $title => $data) {
                $title = (string) $title;
                try {
                    if (is_array($data) && !empty($data['data']) && is_array($data['data'])) {
                        $header = isset($data['header']) && is_array($data['header']) ? $data['header'] : [];
                        $info = $helper->prepareSysReportTableData($data['data'], $header);
                    } else {
                        $info = ['header' => [], 'data' => []];
                    }
                    $preparedData[(string) $command][$title] = $info ?? ['header' => [], 'data' => []];
                } catch (Exception $e) {
                    $preparedData[(string) $command][$title] = ['error' => $e->getMessage()];
                    Mage::logException($e);
                }
            }
        }

        return $preparedData;
    }

    /**
     * Retrieve file name for system report download action
     */
    public function getFileNameForSysreportDownload(): string
    {
        if (!$this->getId()) {
            return '';
        }
        $host = (string) $this->getData('client_host');
        $host = (string) preg_replace('~[^-_.a-z0-9]+~', '', $host);
        $createdDate = (string) $this->getData('created_at');
        $createdDate = (string) preg_replace('~[^-0-9]+~', '-', $createdDate);

        return 'sysreport-' . $createdDate . ($host ? '_' . $host : '') . '.html';
    }

    public function getClientHost(): string
    {
        return (string) $this->getData('client_host');
    }

    public function setClientHost(string $clientHost): static
    {
        return $this->setData('client_host', $clientHost);
    }

    public function getReportVersion(): string
    {
        return (string) $this->getData('report_version');
    }

    public function setReportVersion(string $reportVersion): static
    {
        return $this->setData('report_version', $reportVersion);
    }

    public function getMagentoVersion(): string
    {
        return (string) $this->getData('magento_version');
    }

    public function setMagentoVersion(string $magentoVersion): static
    {
        return $this->setData('magento_version', $magentoVersion);
    }

    #[\Override]
    public function getCreatedAt(): ?string
    {
        $createdAt = $this->getData('created_at');
        return $createdAt === null ? null : (string) $createdAt;
    }

    #[\Override]
    public function setCreatedAt(?string $createdAt): static
    {
        return $this->setData('created_at', $createdAt);
    }

    /**
     * @return array<int, string>|string
     */
    public function getReportTypes(): string|array
    {
        $types = $this->getData('report_types');
        return is_array($types) ? $types : (string) $types;
    }

    /**
     * @param array<int, string>|string $types
     */
    public function setReportTypes(array|string $types): static
    {
        return $this->setData('report_types', $types);
    }

    public function getReportFlags(): string
    {
        return (string) $this->getData('report_flags');
    }

    public function setReportFlags(string $reportFlags): static
    {
        return $this->setData('report_flags', $reportFlags);
    }

    public function getReportData(): mixed
    {
        return $this->getData('report_data');
    }

    public function setReportData(mixed $reportData): static
    {
        return $this->setData('report_data', $reportData);
    }
}
