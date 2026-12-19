<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled Import/Export operation model
 */
class Enterprise_ImportExport_Model_Scheduled_Operation extends Mage_Core_Model_Abstract
{
    public const string LOG_DIRECTORY = 'log/import_export/';
    public const string FILE_HISTORY_DIRECTORY = 'history';
    public const string CONFIG_PREFIX_EMAILS = 'trans_email/ident_';
    public const string CRON_STRING_PATH = 'crontab/jobs/scheduled_operation_%d/%s';
    public const string CRON_MODEL = 'enterprise_importexport/observer::processScheduledOperation';
    public const string CRON_JOB_NAME_PREFIX = 'scheduled_operation_';

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_importexport/scheduled_operation');
    }

    /**
     * Send email notification
     *
     * @param array<string, mixed> $vars
     */
    public function sendEmailNotification(array $vars = []): static
    {
        $storeId = (int) Mage::app()->getStore()->getId();
        $copyTo = explode(',', (string) $this->getData('email_copy'));
        $copyMethod = (string) $this->getData('email_copy_method');

        $mailer = Mage::getSingleton('core/email_template_mailer');
        $emailInfo = Mage::getModel('core/email_info');
        if (!$emailInfo instanceof Mage_Core_Model_Email_Info) {
            return $this;
        }

        $receiver = (string) $this->getData('email_receiver');
        $receiverEmail = (string) Mage::getStoreConfig(
            self::CONFIG_PREFIX_EMAILS . $receiver . '/email',
            $storeId,
        );
        $receiverName = (string) Mage::getStoreConfig(
            self::CONFIG_PREFIX_EMAILS . $receiver . '/name',
            $storeId,
        );
        $emailInfo->addTo($receiverEmail, $receiverName);

        if ($copyMethod === 'bcc') {
            foreach ($copyTo as $email) {
                if (trim($email) !== '') {
                    $emailInfo->addBcc(trim($email));
                }
            }
        }
        $mailer->addEmailInfo($emailInfo);

        if ($copyMethod === 'copy') {
            foreach ($copyTo as $email) {
                if (trim($email) === '') {
                    continue;
                }
                $copyInfo = Mage::getModel('core/email_info');
                if ($copyInfo instanceof Mage_Core_Model_Email_Info) {
                    $copyInfo->addTo(trim($email));
                    $mailer->addEmailInfo($copyInfo);
                }
            }
        }

        $mailer->setSender((string) $this->getData('email_sender'));
        $mailer->setStoreId($storeId);
        $mailer->setTemplateId((string) $this->getData('email_template'));
        $mailer->setTemplateParams($vars);
        $mailer->send();
        return $this;
    }

    #[\Override]
    protected function _afterLoad(): static
    {
        $fileInfo = $this->getData('file_info');
        if (is_string($fileInfo) && trim($fileInfo) !== '') {
            try {
                $decoded = Mage::helper('core/unserializeArray')->unserialize($fileInfo);
                if (is_array($decoded)) {
                    $this->setData('file_info', $decoded);
                }
            } catch (Exception $e) {
                Mage::logException($e);
            }
        }

        $attrsInfo = $this->getData('entity_attributes');
        if (is_string($attrsInfo) && trim($attrsInfo) !== '') {
            try {
                $decoded = Mage::helper('core/unserializeArray')->unserialize($attrsInfo);
                if (is_array($decoded)) {
                    $this->setData('entity_attributes', $decoded);
                }
            } catch (Exception $e) {
                Mage::logException($e);
            }
        }

        return parent::_afterLoad();
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        $fileInfo = $this->getData('file_info');
        if (is_array($fileInfo) && $fileInfo) {
            $this->setData('file_info', serialize($fileInfo));
        }

        $attrsInfo = $this->getData('entity_attributes');
        if (is_array($attrsInfo) && $attrsInfo) {
            $this->setData('entity_attributes', serialize($attrsInfo));
        }

        return parent::_beforeSave();
    }

    #[\Override]
    protected function _afterSave(): static
    {
        if ((int) $this->getData('status') === 1) {
            $this->_addCronTask();
        } else {
            $this->_dropCronTask();
        }
        return parent::_afterSave();
    }

    #[\Override]
    protected function _afterDelete(): static
    {
        $this->_dropCronTask();
        return parent::_afterDelete();
    }

    /**
     * Add operation to cron
     */
    protected function _addCronTask(): static
    {
        $frequency = (string) $this->getData('freq');
        $time = $this->getData('start_time');
        if (!is_array($time)) {
            $time = explode(':', (string) $time);
        }
        $hour = (int) ($time[0] ?? 0);
        $minute = (int) ($time[1] ?? 0);
        $cronExprArray = [
            $minute,
            $hour,
            $frequency === Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_MONTHLY ? '1' : '*',
            '*',
            $frequency === Mage_Adminhtml_Model_System_Config_Source_Cron_Frequency::CRON_WEEKLY ? '1' : '*',
        ];
        $cronExprString = implode(' ', $cronExprArray);

        try {
            Mage::getSingleton('core/config')->saveConfig($this->getExprConfigPath(), $cronExprString);
            Mage::getSingleton('core/config')->saveConfig($this->getModelConfigPath(), self::CRON_MODEL);
        } catch (Exception $e) {
            Mage::logException($e);
            Mage::throwException(Mage::helper('cron')->__('Unable to save the cron expression.'));
        }
        return $this;
    }

    /**
     * Remove operation from cron
     */
    protected function _dropCronTask(): static
    {
        try {
            Mage::getModel('core/config_data')
                ->load($this->getExprConfigPath(), 'path')
                ->delete();
            Mage::getModel('core/config_data')
                ->load($this->getModelConfigPath(), 'path')
                ->delete();
        } catch (Exception $e) {
            Mage::logException($e);
            Mage::throwException(Mage::helper('cron')->__('Unable to delete the cron task.'));
        }
        return $this;
    }

    public function getExprConfigPath(): string
    {
        return sprintf(self::CRON_STRING_PATH, (int) $this->getId(), 'schedule/cron_expr');
    }

    public function getModelConfigPath(): string
    {
        return sprintf(self::CRON_STRING_PATH, (int) $this->getId(), 'run/model');
    }

    /**
     * Load operation by cron job code
     */
    public function loadByJobCode(string $jobCode): static
    {
        $idPos = strrpos($jobCode, '_');
        $operationId = $idPos !== false ? (int) substr($jobCode, $idPos + 1) : 0;
        if (!$operationId) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid cron job task'));
        }
        return $this->load($operationId);
    }

    /**
     * Run scheduled operation
     */
    public function run(): bool
    {
        $operation = $this->getInstance();
        $this->setData('last_run_date', date('Y-m-d H:i:s'));
        $result = false;
        $exception = null;
        try {
            $result = $operation->runSchedule($this);
        } catch (Exception $e) {
            $exception = $e;
            $operation->addLogComment($e->getMessage());
        }

        $filePath = $this->getHistoryFilePath();
        if (!file_exists($filePath)) {
            $filePath = Mage::helper('enterprise_importexport')->__('File has been not created');
        }

        if (!$result || $exception !== null) {
            $operation->addLogComment(
                Mage::helper('enterprise_importexport')->__('Operation finished with fail status'),
            );
            $this->sendEmailNotification([
                'operationName' => $this->getData('name'),
                'trace' => nl2br($operation->getFormatedLogTrace()),
                'entity' => $this->getData('entity_type'),
                'dateAndTime' => date('Y-m-d H:i:s'),
                'fileName' => $filePath,
            ]);
        }

        $this->setData('is_success', $result);
        $this->save();
        return (bool) $result;
    }

    /**
     * Get file based on file_info from server (ftp, local) and copy it to tmp
     */
    public function getFileSource(Enterprise_ImportExport_Model_Scheduled_Operation_Interface $operation): string
    {
        $fileInfo = $this->_getFileInfoArray();
        if (empty($fileInfo['file_name'])) {
            Mage::throwException(
                Mage::helper('enterprise_importexport')->__('Unable to read file source. File name is empty'),
            );
        }
        $operation->addLogComment(Mage::helper('enterprise_importexport')->__('Connecting to server'));
        $fs = $this->getServerIoDriver();
        $operation->addLogComment(Mage::helper('enterprise_importexport')->__('Reading import file'));

        $filePath = (string) $fileInfo['file_name'];
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $tmpFilePath = sys_get_temp_dir() . DS . uniqid((string) time(), true) . '.' . $extension;
        if (!$fs->read($filePath, $tmpFilePath)) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Unable to read import file'));
        }
        $fs->close();
        $operation->addLogComment(
            Mage::helper('enterprise_importexport')->__('Save history file content "%s"', $this->getHistoryFilePath()),
        );
        $this->_saveOperationHistory($tmpFilePath);
        return $tmpFilePath;
    }

    /**
     * Save/upload file to server (ftp, local)
     *
     * @param string|array<string, mixed> $fileContent
     */
    public function saveFileSource(
        Enterprise_ImportExport_Model_Scheduled_Operation_Interface $operation,
        string|array $fileContent,
    ): bool {
        $operation->addLogComment(
            Mage::helper('enterprise_importexport')->__('Save history file content "%s"', $this->getHistoryFilePath()),
        );
        $this->_saveOperationHistory($fileContent);

        $fileInfo = $this->_getFileInfoArray();
        $fs = $this->getServerIoDriver();
        $fileName = $operation->getScheduledFileName() . '.' . ($fileInfo['file_format'] ?? '');

        if (is_array($fileContent) && isset($fileContent['value'])) {
            $value = (string) $fileContent['value'];
            $fs->chmod($value, 0777);
            $result = $fs->mv($value, $fileName);
        } else {
            $result = $fs->write($fileName, $fileContent);
        }

        if (!$result) {
            Mage::throwException(
                Mage::helper('enterprise_importexport')->__(
                    'Unable to write file "%s" to "%s" with "%s" driver',
                    $fileName,
                    $fileInfo['file_path'] ?? '',
                    $fileInfo['server_type'] ?? '',
                ),
            );
        }
        $operation->addLogComment(Mage::helper('enterprise_importexport')->__('Save file content'));
        $fs->close();
        return (bool) $result;
    }

    /**
     * Get operation instance by operation type and initialize it
     */
    public function getInstance(): Enterprise_ImportExport_Model_Scheduled_Operation_Interface
    {
        $operation = Mage::getModel('enterprise_importexport/' . (string) $this->getData('operation_type'));
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation_Interface) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid scheduled operation'));
        }
        $operation->initialize($this);
        return $operation;
    }

    /**
     * Get and initialize file system driver
     */
    public function getServerIoDriver(): Maho\Io
    {
        $fileInfo = $this->_getFileInfoArray();
        $availableTypes = Mage::getModel('enterprise_importexport/scheduled_operation_data')
            ->getServerTypesOptionArray();
        $serverType = (string) ($fileInfo['server_type'] ?? '');
        if ($serverType === '' || !isset($availableTypes[$serverType])) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid server type'));
        }

        $driver = $serverType === 'ftp' ? new Maho\Io\Ftp() : new Maho\Io\File();
        $driver->setAllowCreateFolders(true);
        $driver->open($this->_prepareIoConfiguration($fileInfo));
        return $driver;
    }

    /**
     * @param array<string, mixed> $fileInfo
     * @return array<string, mixed>
     */
    protected function _prepareIoConfiguration(array $fileInfo): array
    {
        $data = [];
        foreach ($fileInfo as $key => $value) {
            $key = str_replace('file_', '', (string) $key);
            $data[$key] = $value;
        }
        unset($data['format'], $data['server_type'], $data['name']);
        if (isset($data['mode'])) {
            $data['file_mode'] = $data['mode'];
            unset($data['mode']);
        }
        if (isset($data['host']) && str_contains((string) $data['host'], ':')) {
            $tmp = explode(':', (string) $data['host']);
            $data['port'] = array_pop($tmp);
            $data['host'] = implode(':', $tmp);
        }
        return $data;
    }

    /**
     * @param string|array<string, mixed> $source
     */
    protected function _saveOperationHistory(string|array $source): static
    {
        $filePath = $this->getHistoryFilePath();
        $fs = new Maho\Io\File();
        $fs->open(['path' => dirname($filePath)]);

        if (is_array($source) && isset($source['value'])) {
            $success = $fs->cp((string) $source['value'], basename($filePath));
        } else {
            $success = $fs->write(basename($filePath), $source, 0640);
        }

        if (!$success) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Unable to save file history file'));
        }
        return $this;
    }

    public function getHistoryFilePath(): string
    {
        $dirPath = basename((string) Mage::getBaseDir('var')) . DS . Mage_ImportExport_Model_Abstract::LOG_DIRECTORY
            . date('Y' . DS . 'm' . DS . 'd') . DS . self::FILE_HISTORY_DIRECTORY . DS;
        if (!is_dir(Mage::getBaseDir() . DS . $dirPath)) {
            mkdir(Mage::getBaseDir() . DS . $dirPath, 0750, true);
        }

        $fileName = implode('_', [
            date('H-i-s'),
            (string) $this->getData('operation_type'),
            (string) $this->getData('entity_type'),
        ]);
        $fileInfo = $this->_getFileInfoArray();
        if (isset($fileInfo['file_format'])) {
            $extension = (string) $fileInfo['file_format'];
        } elseif (isset($fileInfo['file_name'])) {
            $extension = pathinfo((string) $fileInfo['file_name'], PATHINFO_EXTENSION);
        } else {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Unknown file format'));
        }

        return $dirPath . $fileName . '.' . $extension;
    }

    /**
     * @return array<string, mixed>
     */
    protected function _getFileInfoArray(): array
    {
        $fileInfo = $this->getData('file_info');
        return is_array($fileInfo) ? $fileInfo : [];
    }
}
