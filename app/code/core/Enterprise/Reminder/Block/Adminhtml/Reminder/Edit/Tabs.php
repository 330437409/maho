<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rules edit tabs block
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Edit_Tabs extends Mage_Adminhtml_Block_Widget_Tabs
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('enterprise_reminder_rule_tabs');
        $this->setDestElementId('edit_form');
        $this->setTitle(Mage::helper('enterprise_reminder')->__('Email Reminder Rule'));
    }

    #[\Override]
    protected function _beforeToHtml(): static
    {
        $helper = Mage::helper('enterprise_reminder');
        $layout = $this->getLayout();

        if ($layout) {
            $general = $layout->createBlock('enterprise_reminder/adminhtml_reminder_edit_tab_general');
            $this->addTab('general_section', [
                'label' => $helper->__('Rule Information'),
                'content' => $general instanceof Mage_Core_Block_Abstract ? $general->toHtml() : '',
            ]);

            $conditions = $layout->createBlock('enterprise_reminder/adminhtml_reminder_edit_tab_conditions');
            $this->addTab('conditions_section', [
                'label' => $helper->__('Conditions'),
                'content' => $conditions instanceof Mage_Core_Block_Abstract ? $conditions->toHtml() : '',
            ]);

            $templates = $layout->createBlock('enterprise_reminder/adminhtml_reminder_edit_tab_templates');
            $this->addTab('template_section', [
                'label' => $helper->__('Emails and Labels'),
                'content' => $templates instanceof Mage_Core_Block_Abstract ? $templates->toHtml() : '',
            ]);
        }

        $rule = Mage::registry('current_reminder_rule');
        if ($rule instanceof Enterprise_Reminder_Model_Rule && $rule->getId()) {
            $this->addTab('matched_customers', [
                'label' => $helper->__('Matched Customers'),
                'url' => $this->getUrl('*/*/customerGrid', ['rule_id' => $rule->getId()]),
                'class' => 'ajax',
            ]);
        }

        return parent::_beforeToHtml();
    }
}
