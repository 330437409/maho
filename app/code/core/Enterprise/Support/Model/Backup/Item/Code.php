<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup code item model
 */
class Enterprise_Support_Model_Backup_Item_Code extends Enterprise_Support_Model_Backup_Item_Abstract
{
    /**
     * Init Resource Model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/backup_item');
    }

    /**
     * Get Cmd Object
     */
    #[\Override]
    public function getCmdObject(): Enterprise_Support_Model_Backup_Item_Cmd_Bash
    {
        if (!$this->_cmdObject) {
            $cmd = Mage::getModel('enterprise_support/backup_item_cmd_bash');
            if (!$cmd instanceof Enterprise_Support_Model_Backup_Item_Cmd_Bash) {
                Mage::throwException(Mage::helper('enterprise_support')->__('Unable to load backup command model.'));
            }
            $cmd->setScriptInterpreter('/bin/bash ');
            $cmd->setScriptName('backup.sh');
            $cmd->setName($this->getBackup()->getName());
            $cmd->setMode('code');
            $cmd->setOutputpath(Mage::helper('enterprise_support')->getOutputPath());
            $this->_cmdObject = $cmd;
        }

        return $this->_cmdObject;
    }
}
