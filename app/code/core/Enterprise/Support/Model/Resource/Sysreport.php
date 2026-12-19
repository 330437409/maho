<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport resource model
 */
class Enterprise_Support_Model_Resource_Sysreport extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Data helper object
     */
    protected Enterprise_Support_Helper_Data $_dataHelper;

    /**
     * Set main table name and id field
     * Initialize data helper
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/sysreport', 'report_id');
        $helper = Mage::helper('enterprise_support');
        if (!$helper instanceof Enterprise_Support_Helper_Data) {
            Mage::throwException(Mage::helper('enterprise_support')->__('Support helper is not available.'));
        }
        $this->_dataHelper = $helper;
    }

    /**
     * Prepare system report data to be saved
     */
    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $tool = $this->getTool();
        $object->setData('client_host', $tool->getClientHost());
        $object->setData('report_version', $tool->getVersion());
        $object->setData('created_at', Mage::app()->getLocale()->formatDateForDb('now'));
        $object->setData('magento_version', Mage::getVersion());
        $types = $object->getData('report_types');
        if (!is_array($types)) {
            $types = $types ? array_map(trim(...), explode(',', (string) $types)) : [];
        }
        $types = array_values(array_map(strval(...), $types));
        $flags = $this->_dataHelper->getSysReportCommandsListByReportTypes($types);
        $object->setData('report_flags', implode(',', $flags));
        $object->setData('report_types', implode(',', $types));
        $object->setData('report_data', serialize($object->getData('report_data')));

        return parent::_beforeSave($object);
    }

    /**
     * Unserialize system report data
     */
    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        $rawData = $object->getData('report_data');
        $data = [];
        if (is_string($rawData) && $rawData !== '') {
            try {
                $decoded = Mage::helper('core/unserializeArray')->unserialize($rawData);
                $data = is_array($decoded) ? $decoded : [];
            } catch (Throwable) {
                Mage::throwException(
                    $this->_dataHelper->__('There was an error while loading system report data.'),
                );
            }
        }
        $object->setData('report_data', $data);

        return parent::_afterLoad($object);
    }

    /**
     * Get system report tool
     */
    public function getTool(): Enterprise_Support_Model_Resource_Sysreport_Tool
    {
        $tool = Mage::getResourceSingleton('enterprise_support/sysreport_tool');
        if (!$tool instanceof Enterprise_Support_Model_Resource_Sysreport_Tool) {
            Mage::throwException($this->_dataHelper->__('Unable to load system report tool.'));
        }
        return $tool;
    }

    /**
     * Generate system reports by specified report types
     *
     * @param array<int, string>|string $types
     * @return array<string, mixed>
     */
    public function generateReport(array|string $types): array
    {
        $commands = $this->_dataHelper->getSysReportCommandsListByReportTypes($types);
        return $this->getTool()
            ->run($commands)
            ->getReport();
    }

    /**
     * Collects information about commands that were successfully completed during generating system report data
     *
     * Must be called after $this->generateReport() was called
     *
     * @param array<int, string> $requestedTypes
     * @return array<string, array{title: string, total: int, succeeded: int}>
     */
    public function getReportCreationResults(array $requestedTypes): array
    {
        $results = [];
        $commands = $this->getTool()->getSucceededCommands();
        $installedSysReportTypes = $this->_dataHelper->getSysReportTypes();
        foreach ($installedSysReportTypes as $typeName => $typeConfig) {
            if (!in_array($typeName, $requestedTypes, true)) {
                continue;
            }
            $typeCommands = is_array($typeConfig['commands'] ?? null) ? $typeConfig['commands'] : [];
            $result = [
                'title' => (string) ($typeConfig['title'] ?? $typeName),
                'total' => count($typeCommands),
                'succeeded' => 0,
            ];

            foreach ($typeCommands as $command) {
                if (!in_array($command, $commands, true)) {
                    continue;
                }
                $result['succeeded']++;
            }
            $results[$typeName] = $result;
        }

        return $results;
    }
}
