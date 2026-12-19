<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Backend model for import/export log cleaning schedule options
 */
class Enterprise_ImportExport_Model_System_Config_Backend_Logclean_Cron extends Mage_Core_Model_Config_Data
{
    public const string CRON_STRING_PATH = 'crontab/jobs/enterprise_import_export_log_clean/schedule/cron_expr';

    #[\Override]
    protected function _afterSave(): static
    {
        parent::_afterSave();
        $time = $this->getData('groups/enterprise_import_export_log/fields/time/value');
        if (is_array($time)) {
            $hour = (int) ($time[0] ?? 0);
            $minute = (int) ($time[1] ?? 0);
        } else {
            $parts = explode(':', (string) $time);
            $hour = (int) ($parts[0] ?? 0);
            $minute = (int) ($parts[1] ?? 0);
        }
        $frequency = (string) $this->getData('groups/enterprise_import_export_log/fields/frequency/value');

        $cronExprArray = [
            $minute,
            $hour,
            $frequency === Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_MONTHLY ? '1' : '*',
            '*',
            $frequency === Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_WEEKLY ? '1' : '*',
        ];
        $cronExprString = implode(' ', $cronExprArray);

        try {
            Mage::getSingleton('core/config')->saveConfig(self::CRON_STRING_PATH, $cronExprString);
        } catch (Exception) {
            throw new Exception(Mage::helper('cron')->__('Unable to save the cron expression.'));
        }
        return $this;
    }
}
