<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation data/options model
 */
class Enterprise_ImportExport_Model_Scheduled_Operation_Data
{
    public const int STATUS_PENDING = 2;

    /**
     * @return array<int, string>
     */
    public function getStatusesOptionArray(): array
    {
        return [
            1 => Mage::helper('enterprise_importexport')->__('Enabled'),
            0 => Mage::helper('enterprise_importexport')->__('Disabled'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getOperationsOptionArray(): array
    {
        return [
            'import' => Mage::helper('enterprise_importexport')->__('Import'),
            'export' => Mage::helper('enterprise_importexport')->__('Export'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getFrequencyOptionArray(): array
    {
        return [
            Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_DAILY
                => Mage::helper('enterprise_importexport')->__('Daily'),
            Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_WEEKLY
                => Mage::helper('enterprise_importexport')->__('Weekly'),
            Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_MONTHLY
                => Mage::helper('enterprise_importexport')->__('Monthly'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getServerTypesOptionArray(): array
    {
        return [
            'file' => Mage::helper('enterprise_importexport')->__('Local Server'),
            'ftp' => Mage::helper('enterprise_importexport')->__('Remote FTP'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getFileModesOptionArray(): array
    {
        return [
            FTP_BINARY => Mage::helper('enterprise_importexport')->__('Binary'),
            FTP_ASCII => Mage::helper('enterprise_importexport')->__('ASCII'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getForcedImportOptionArray(): array
    {
        return [
            0 => Mage::helper('enterprise_importexport')->__('Stop Import'),
            1 => Mage::helper('enterprise_importexport')->__('Continue Processing'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getResultOptionArray(): array
    {
        return [
            0 => Mage::helper('enterprise_importexport')->__('Failed'),
            1 => Mage::helper('enterprise_importexport')->__('Successful'),
            self::STATUS_PENDING => Mage::helper('enterprise_importexport')->__('Pending'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getEntitiesOptionArray(?string $type = null): array
    {
        $importEntities = Mage_ImportExport_Model_Config::getModelsArrayOptions(
            Mage_ImportExport_Model_Import::CONFIG_KEY_ENTITIES,
        );
        $entities = Mage_ImportExport_Model_Config::getModelsArrayOptions(
            Mage_ImportExport_Model_Export::CONFIG_KEY_ENTITIES,
        );

        return match ($type) {
            'import' => $importEntities,
            'export' => $entities,
            default => array_replace($entities, $importEntities),
        };
    }

}
