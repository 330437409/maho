<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rule edit form block
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'enterprise_reminder';
        $this->_controller = 'adminhtml_reminder';

        parent::__construct();

        $rule = Mage::registry('current_reminder_rule');
        if ($rule instanceof Enterprise_Reminder_Model_Rule && $rule->getId()) {
            $helper = Mage::helper('enterprise_reminder');
            $confirmationMessage = Mage::helper('core')->jsQuoteEscape(
                $helper->__('Are you sure you want to match this rule now?'),
            );
            $limit = $helper->getOneRunLimit();
            if ($limit) {
                $confirmationMessage .= Mage::helper('core')->jsQuoteEscape(
                    ' ' . $helper->__('Up to %s customers may receive reminder email after this action.', $limit),
                );
            }
            $this->_addButton('run_now', [
                'label' => $helper->__('Run Now'),
                'onclick' => "confirmSetLocation('{$confirmationMessage}', '{$this->getRunUrl()}')",
            ], -1);
        }

        $this->_addButton('save_and_continue_edit', [
            'class' => 'save',
            'label' => Mage::helper('enterprise_reminder')->__('Save and Continue Edit'),
            'onclick' => 'editForm.submit(document.getElementById(\'edit_form\').action + \'back/edit/\')',
        ], 3);
    }

    #[\Override]
    public function getHeaderText(): string
    {
        $rule = Mage::registry('current_reminder_rule');
        if ($rule instanceof Enterprise_Reminder_Model_Rule && $rule->getId()) {
            return Mage::helper('enterprise_reminder')->__(
                "Edit Rule '%s'",
                $this->escapeHtml((string) $rule->getName()),
            );
        }
        return Mage::helper('enterprise_reminder')->__('New Rule');
    }

    public function getRunUrl(): string
    {
        $rule = Mage::registry('current_reminder_rule');
        $ruleId = $rule instanceof Enterprise_Reminder_Model_Rule ? $rule->getId() : null;
        return $this->getUrl('*/*/run', ['id' => $ruleId]);
    }
}
