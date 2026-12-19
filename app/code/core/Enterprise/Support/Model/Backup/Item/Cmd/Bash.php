<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup item bash command model
 */
class Enterprise_Support_Model_Backup_Item_Cmd_Bash extends Maho\DataObject
{
    /**
     * Script Name
     */
    protected string $_scriptName = '';

    /**
     * Script Interpreter
     */
    protected string $_scriptInterpreter = '';

    /**
     * Redirect output
     */
    protected string $_redirectOutput = '';

    /**
     * Set Script Interpreter
     */
    public function setScriptInterpreter(string $scriptInterpreter): void
    {
        $this->_scriptInterpreter = $scriptInterpreter;
    }

    /**
     * Get Script Interpreter
     */
    public function getScriptInterpreter(): string
    {
        return $this->_scriptInterpreter;
    }

    /**
     * Set output
     * Redirect output
     */
    public function setRedirectOutput(string $output): void
    {
        $this->_redirectOutput = $output;
    }

    /**
     * Get Output
     */
    public function getRedirectOutput(): string
    {
        return $this->_redirectOutput;
    }

    /**
     * Generate command with arguments
     */
    public function generate(bool $argsWithKeys = true, string $equalSeparator = '='): string
    {
        $data = $this->getData();
        $args = '';
        foreach ($data as $key => $value) {
            if ($argsWithKeys) {
                if ($value) {
                    $args .= sprintf(' --%s%s%s', $key, $equalSeparator, (string) $value);
                } else {
                    $args .= sprintf(' --%s', $key);
                }
            } else {
                $args .= sprintf(' %s', (string) $value);
            }
        }
        $cmd = $this->getScriptInterpreter() . Mage::helper('enterprise_support')->getScriptsPath()
            . $this->getScriptName() . $args;

        if ($this->_redirectOutput !== '') {
            $cmd .= ' > ' . $this->_redirectOutput;
        }

        return $cmd;
    }

    /**
     * Set Script Name
     */
    public function setScriptName(string $scriptName): void
    {
        $this->_scriptName = $scriptName;
    }

    /**
     * Get Script Name
     */
    public function getScriptName(): string
    {
        return $this->_scriptName;
    }
}
