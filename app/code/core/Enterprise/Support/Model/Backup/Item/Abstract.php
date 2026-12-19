<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup item abstract model
 */
abstract class Enterprise_Support_Model_Backup_Item_Abstract extends Mage_Core_Model_Abstract
{
    public const int STATUS_PROCESSING = 0;
    public const int STATUS_COMPLETE = 1;

    /**
     * Cmd Model
     */
    protected ?Enterprise_Support_Model_Backup_Item_Cmd_Bash $_cmdObject = null;

    /**
     * Backup Model
     */
    protected ?Enterprise_Support_Model_Backup $_backup = null;

    /**
     * Set Backup
     */
    public function setBackup(Enterprise_Support_Model_Backup $backup): void
    {
        $this->_backup = $backup;
    }

    /**
     * Get Backup
     */
    public function getBackup(): Enterprise_Support_Model_Backup
    {
        if (!$this->_backup) {
            $backup = Mage::getModel('enterprise_support/backup');
            if (!$backup instanceof Enterprise_Support_Model_Backup) {
                Mage::throwException(Mage::helper('enterprise_support')->__('Unable to load backup model.'));
            }
            $backupId = $this->getBackupId();
            if ($backupId) {
                $backup->load($backupId);
            }
            $this->_backup = $backup;
        }

        return $this->_backup;
    }

    /**
     * Set Cmd object
     */
    public function setCmdObject(Enterprise_Support_Model_Backup_Item_Cmd_Bash $cmd): void
    {
        $this->_cmdObject = $cmd;
    }

    /**
     * Get Command object
     */
    public function getCmdObject(): Enterprise_Support_Model_Backup_Item_Cmd_Bash
    {
        if (!$this->_cmdObject) {
            Mage::throwException(Mage::helper('enterprise_support')->__('Command object is not initialized.'));
        }
        return $this->_cmdObject;
    }

    /**
     * Get Command
     */
    public function getCmd(): string
    {
        return $this->getCmdObject()->generate();
    }

    /**
     * Update Status
     */
    public function updateStatus(): void
    {
        $file = Mage::helper('enterprise_support')->getFilePath($this->getName());
        $currentStatus = $this->getStatus();

        if ($currentStatus === self::STATUS_COMPLETE) {
            return;
        }

        if (file_exists($file)) {
            if (!Mage::helper('enterprise_support')->isFileLocked($file)) {
                $this->setStatus(self::STATUS_COMPLETE);
                $this->_updateFileInfo();
            } else {
                $this->setStatus(self::STATUS_PROCESSING);
            }
        } else {
            $this->setStatus(self::STATUS_PROCESSING);
        }

        $this->save();
    }

    /**
     * Update File Info
     */
    protected function _updateFileInfo(): void
    {
        $size = filesize(Mage::helper('enterprise_support')->getOutputPath() . $this->getName());
        $this->setSize($size === false ? 0 : (int) $size);
    }

    /**
     * Get Name
     */
    public function getName(): string
    {
        $name = $this->getBackup()->getName();
        $name = sprintf('%s.%s', $name, $this->getOutputFileExtension());

        return $name;
    }

    /**
     * Load Item by Backup ID & Type
     */
    public function loadItemByBackupIdAndType(int|string|null $backupId, int $type): static
    {
        $resource = $this->getResource();
        if (!$resource instanceof Enterprise_Support_Model_Resource_Backup_Item) {
            Mage::throwException(Mage::helper('enterprise_support')->__('Unable to load backup item resource model.'));
        }
        $resource->loadItemByBackupIdAndType($this, $backupId, $type);
        return $this;
    }

    /**
     * Validate
     */
    public function validate(): string
    {
        $outputPath = Mage::helper('enterprise_support')->getOutputPath();
        $error = '';

        if (!is_writable($outputPath) || !is_readable($outputPath)) {
            $io = new Maho\Io\File();
            $error = sprintf(
                Mage::helper('enterprise_support')->__('Directory %s should have writable & readable permissions'),
                $io->getFilteredPath($outputPath),
            );
        }

        return $error;
    }

    public function getStatus(): int
    {
        return (int) $this->getData('status');
    }

    public function setStatus(int $status): static
    {
        return $this->setData('status', $status);
    }

    public function getType(): int
    {
        return (int) $this->getData('type');
    }

    public function setType(int $type): static
    {
        return $this->setData('type', $type);
    }

    public function getSize(): int
    {
        return (int) $this->getData('size');
    }

    public function setSize(int $size): static
    {
        return $this->setData('size', $size);
    }

    public function getBackupId(): ?int
    {
        $value = $this->getData('backup_id');
        return $value === null ? null : (int) $value;
    }

    public function setBackupId(?int $backupId): static
    {
        return $this->setData('backup_id', $backupId);
    }

    public function getOutputFileExtension(): string
    {
        return (string) $this->getData('output_file_extension');
    }
}
