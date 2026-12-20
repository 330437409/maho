<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup model
 */
class Enterprise_Support_Model_Backup extends Mage_Core_Model_Abstract implements Enterprise_Support_Model_Backup_Interface
{
    public const int STATUS_PROCESSING = 0;
    public const int STATUS_COMPLETE = 1;
    public const int STATUS_FAILED = 2;
    public const string LOG_FILENAME = 'backup.log';
    public const string PID_FILENAME = 'backup.pid';

    /**
     * Backup items
     *
     * @var array<int|string, Enterprise_Support_Model_Backup_Item_Abstract>
     */
    protected array $_items = [];

    /**
     * Init Model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/backup');
    }

    /**
     * Add item
     */
    #[\Override]
    public function addItem(Enterprise_Support_Model_Backup_Item_Abstract $item, ?string $key = null): static
    {
        if ($key !== null && $key !== '') {
            $this->_items[$key] = $item;
        } else {
            $this->_items[] = $item;
        }

        return $this;
    }

    /**
     * Get Item
     */
    #[\Override]
    public function getItem(int|string $key): Enterprise_Support_Model_Backup_Item_Abstract|false
    {
        return $this->_items[$key] ?? false;
    }

    /**
     * Get Items
     *
     * @return array<int|string, Enterprise_Support_Model_Backup_Item_Abstract>
     */
    #[\Override]
    public function getItems(): array
    {
        if (!$this->_items) {
            foreach (Mage::helper('enterprise_support')->getBackupItems() as $key => $item) {
                $item->loadItemByBackupIdAndType($this->getId(), $item->getType());
                $item->setBackup($this);
                $this->addItem($item, (string) $key);
            }
        }
        return $this->_items;
    }

    /**
     * Run cmd from backup items
     *
     * @throws Mage_Core_Exception
     */
    #[\Override]
    public function run(): string
    {
        $errors = $this->validate();
        if ($errors) {
            throw new Mage_Core_Exception(current($errors));
        }

        $cmds = [];
        foreach ($this->getItems() as $item) {
            $cmds[] = $item->getCmd();
        }

        $outputPath = Mage::helper('enterprise_support')->getOutputPath();
        $logPath = $outputPath . self::LOG_FILENAME;
        $pidPath = $outputPath . self::PID_FILENAME;
        if (is_file($logPath)) {
            @unlink($logPath);
        }
        if (is_file($pidPath)) {
            @unlink($pidPath);
        }

        $cmd = implode('; ', $cmds);
        $cmd = sprintf(
            '(%s) > %s 2>&1 & echo $! > %s',
            $cmd,
            escapeshellarg($logPath),
            escapeshellarg($pidPath),
        );

        $this->setStatus(self::STATUS_PROCESSING);
        $shellOutput = exec($cmd);

        return is_string($shellOutput) ? $shellOutput : '';
    }

    /**
     * Validate backup script
     *
     * @return list<string>
     */
    #[\Override]
    public function validate(): array
    {
        $errors = [];
        $result = [];

        $os = Mage::helper('enterprise_support')->getUnsupportedOs();
        if ($os) {
            $errors[] = sprintf(
                Mage::helper('enterprise_support')->__("Support Module doesn't support %s operation system"),
                $os,
            );
            return $errors;
        }

        if (!Mage::helper('enterprise_support')->isExecEnabled()) {
            $errors[] = Mage::helper('enterprise_support')->__(
                'Unable to create backup due to php exec function is disabled',
            );
            return $errors;
        }

        foreach ($this->getItems() as $item) {
            $error = $item->validate();
            if ($error !== '') {
                $errors[] = $error;
            }
        }

        $cmd = Mage::getModel('enterprise_support/backup_item_cmd_bash');
        if ($cmd instanceof Enterprise_Support_Model_Backup_Item_Cmd_Bash) {
            $cmd->setScriptInterpreter('/bin/bash ');
            $cmd->setScriptName('backup.sh');
            $cmd->setMode('check');

            $checkOutput = [];
            $checkExitCode = 0;
            exec($cmd->generate() . ' 2>&1', $checkOutput, $checkExitCode);
            $checkResult = trim(implode("\n", $checkOutput));
            if ($checkExitCode !== 0 || $checkResult !== '') {
                $errors[] = $checkResult !== ''
                    ? $checkResult
                    : Mage::helper('enterprise_support')->__('Backup script validation failed');
            }
        }

        $errors = array_unique($errors);
        foreach ($errors as $error) {
            if ($error !== '') {
                $result[] = $error;
            }
        }

        return $result;
    }

    /**
     * Generate random name if does not exist
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        $this->_generateRandomName();
        return parent::_beforeSave();
    }

    /**
     * Set Backup Id to All Items
     */
    #[\Override]
    protected function _afterSave(): static
    {
        foreach ($this->getItems() as $item) {
            $item->setBackupId((int) $this->getId());
            $item->save();
        }

        return parent::_afterSave();
    }

    /**
     * Remove Backups files and log
     */
    #[\Override]
    protected function _afterDelete(): static
    {
        $io = new Maho\Io\File();
        foreach ($this->getItems() as $item) {
            $file = Mage::helper('enterprise_support')->getFilePath($item->getName());
            if (file_exists($file) && is_readable($file)) {
                $io->rm($file);
            }
        }

        $this->_removeLogFile();

        return $this;
    }

    /**
     * Get Backup Name
     */
    public function getName(): string
    {
        if (!$this->getData('name')) {
            $this->_generateRandomName();
        }

        return (string) $this->getData('name');
    }

    public function setName(string $name): static
    {
        return $this->setData('name', $name);
    }

    /**
     * Generate Random Name for Backup
     */
    protected function _generateRandomName(): string
    {
        if (!$this->getData('name')) {
            $this->setData('name', bin2hex(random_bytes(16)));
        }

        return (string) $this->getData('name');
    }

    /**
     * Update Status
     */
    #[\Override]
    public function updateStatus(): static
    {
        if ((int) $this->getData('status') === self::STATUS_COMPLETE) {
            return $this;
        }
        $isRunning = $this->_isProcessRunning();
        $this->_updateLog();

        $allItemsCompleted = $this->_isAllItemsCompleted();
        if ($allItemsCompleted) {
            $this->setStatus(self::STATUS_COMPLETE);
            $this->_removeLogFile();
            $this->_removePidFile();
        } else {
            $this->setStatus(self::STATUS_PROCESSING);
            if (!$isRunning) {
                $this->setStatus(self::STATUS_FAILED);
                $this->_removePidFile();
            }
        }

        return $this->save();
    }

    /**
     * Check whether the background backup process is still running
     */
    protected function _isProcessRunning(): bool
    {
        $pidPath = Mage::helper('enterprise_support')->getOutputPath() . self::PID_FILENAME;
        if (!is_file($pidPath)) {
            return false;
        }
        $pid = trim((string) file_get_contents($pidPath));
        if ($pid === '' || !ctype_digit($pid)) {
            return false;
        }
        if (is_dir('/proc')) {
            return is_dir('/proc/' . $pid);
        }
        if (function_exists('posix_kill')) {
            return @posix_kill((int) $pid, 0);
        }
        return false;
    }

    /**
     * Remove PID file for the current backup process
     */
    protected function _removePidFile(): static
    {
        $pidPath = Mage::helper('enterprise_support')->getOutputPath() . self::PID_FILENAME;
        if (is_file($pidPath)) {
            $io = new Maho\Io\File();
            $io->rm($pidPath);
        }

        return $this;
    }

    /**
     * Check is all items status completed
     */
    protected function _isAllItemsCompleted(): bool
    {
        $complete = array_all($this->getItems(), fn($item) => $item->getStatus() === Enterprise_Support_Model_Backup_Item_Abstract::STATUS_COMPLETE);
        return $complete;
    }

    /**
     * Check if items files not exist
     */
    protected function _isItemsFilesNotExist(): bool
    {
        $result = true;
        foreach ($this->getItems() as $item) {
            $file = Mage::helper('enterprise_support')->getFilePath($item->getName());
            if (file_exists($file)) {
                $result = false;
                break;
            }
        }

        return $result;
    }

    /**
     * Update Log Data for Current Backup
     */
    protected function _updateLog(): static
    {
        $logPath = Mage::helper('enterprise_support')->getOutputPath() . self::LOG_FILENAME;
        if (file_exists($logPath)) {
            $log = file_get_contents($logPath);
            if ($log !== false) {
                $this->setLog($log);
            }
        }

        return $this;
    }

    /**
     * Remove Log File
     */
    protected function _removeLogFile(): static
    {
        $logPath = Mage::helper('enterprise_support')->getOutputPath() . self::LOG_FILENAME;
        if (file_exists($logPath)) {
            $io = new Maho\Io\File();
            $io->rm($logPath);
        }

        return $this;
    }

    public function getStatus(): int
    {
        return (int) $this->getData('status');
    }

    public function setStatus(int $status): static
    {
        return $this->setData('status', $status);
    }

    public function getLog(): ?string
    {
        $log = $this->getData('log');
        return $log === null ? null : (string) $log;
    }

    public function setLog(?string $log): static
    {
        return $this->setData('log', $log);
    }
}
