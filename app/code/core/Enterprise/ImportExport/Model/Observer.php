<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * ImportExport observer
 */
class Enterprise_ImportExport_Model_Observer
{
    public const string CRON_STRING_PATH = 'crontab/jobs/enterprise_import_export_log_clean/schedule/cron_expr';
    public const string LOG_CLEANING_ENABLE_PATH = 'system/enterprise_import_export_log/enabled';
    public const string SAVE_LOG_TIME_PATH = 'system/enterprise_import_export_log/save_days';
    public const string XML_RECEIVER_EMAIL_PATH = 'system/enterprise_import_export_log/error_email';
    public const string XML_SENDER_EMAIL_PATH = 'system/enterprise_import_export_log/error_email_identity';
    public const string XML_TEMPLATE_EMAIL_PATH = 'system/enterprise_import_export_log/error_email_template';

    /**
     * Clear old log files and folders
     */
    #[Maho\Config\CronJob('enterprise_import_export_log_clean', configPath: 'crontab/jobs/enterprise_import_export_log_clean/schedule/cron_expr')]
    public function scheduledLogClean(Maho\DataObject $schedule, bool $forceRun = false): bool
    {
        $result = false;
        if (!Mage::getStoreConfig(self::CRON_STRING_PATH)
            && (!$forceRun || !Mage::getStoreConfig(self::LOG_CLEANING_ENABLE_PATH))
        ) {
            return false;
        }

        try {
            $logPath = Mage::getConfig()->getOptions()->getVarDir() . DS
                . Mage_ImportExport_Model_Abstract::LOG_DIRECTORY;

            if (!file_exists($logPath) || !is_dir($logPath)) {
                if (!mkdir($logPath, 0750, true)) {
                    Mage::throwException(
                        Mage::helper('enterprise_importexport')->__('Unable to create directory "%s".', $logPath),
                    );
                }
            }

            if (!is_dir($logPath) || !is_writable($logPath)) {
                Mage::throwException(
                    Mage::helper('enterprise_importexport')->__('Directory "%s" is not writable.', $logPath),
                );
            }
            $saveTime = (int) Mage::getStoreConfig(self::SAVE_LOG_TIME_PATH) + 1;
            $dateCompass = new DateTime('-' . $saveTime . ' days');

            foreach ($this->_getDirectoryList($logPath) as $directory) {
                $separator = str_replace('\\', '\\\\', DS);
                if (!preg_match("~(\\d{4})$separator(\\d{2})$separator(\\d{2})$~", $directory, $matches)) {
                    continue;
                }
                $directoryDate = new DateTime($matches[1] . '-' . $matches[2] . '-' . $matches[3]);
                if ($forceRun || $directoryDate < $dateCompass) {
                    if (!Maho\Io\File::rmdirRecursive($directory, true)) {
                        $directory = str_replace(Mage::getBaseDir() . DS, '', $directory);
                        Mage::throwException(
                            Mage::helper('enterprise_importexport')->__(
                                'Unable to delete "%s". Directory is not writable.',
                                $directory,
                            ),
                        );
                    }
                }
            }
            $result = true;
        } catch (Exception $e) {
            $this->_sendEmailNotification([
                'warnings' => $e->getMessage(),
            ]);
        }
        return $result;
    }

    /**
     * Parse log folder filesystem and find all directories on third nesting level
     *
     * @return list<string>
     */
    protected function _getDirectoryList(string $logPath, int $level = 1): array
    {
        $result = [];
        $logPath = rtrim($logPath, DS);
        $items = @scandir($logPath);
        if (!is_array($items)) {
            return $result;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $childPath = $logPath . DS . $item;
            if (!is_dir($childPath)) {
                continue;
            }
            if ($level < 3) {
                $result = array_merge($result, $this->_getDirectoryList($childPath, $level + 1));
            } else {
                $result[] = $childPath;
            }
        }
        return $result;
    }

    /**
     * Run operation in crontab
     */
    public function processScheduledOperation(Maho\DataObject $schedule, bool $forceRun = false): bool
    {
        $operation = Mage::getModel('enterprise_importexport/scheduled_operation');
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            return false;
        }
        $operation->loadByJobCode((string) $schedule->getData('job_code'));
        $result = false;
        if ((int) $operation->getData('status') || $forceRun) {
            $result = $operation->run();
        }
        return $result;
    }

    /**
     * Send email notification
     *
     * @param array<string, mixed> $vars
     */
    protected function _sendEmailNotification(array $vars): static
    {
        $storeId = (int) Mage::app()->getStore()->getId();
        $receiverEmail = (string) Mage::getStoreConfig(self::XML_RECEIVER_EMAIL_PATH, $storeId);
        if ($receiverEmail === '') {
            return $this;
        }

        $mailer = Mage::getSingleton('core/email_template_mailer');
        $emailInfo = Mage::getModel('core/email_info');
        if (!$emailInfo instanceof Mage_Core_Model_Email_Info) {
            return $this;
        }
        $emailInfo->addTo($receiverEmail);
        $mailer->addEmailInfo($emailInfo);

        $mailer->setSender((string) Mage::getStoreConfig(self::XML_SENDER_EMAIL_PATH, $storeId));
        $mailer->setStoreId($storeId);
        $mailer->setTemplateId((string) Mage::getStoreConfig(self::XML_TEMPLATE_EMAIL_PATH, $storeId));
        $mailer->setTemplateParams($vars);
        $mailer->send();
        return $this;
    }
}
