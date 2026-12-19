<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled import create/edit form
 */
class Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Edit_Form_Import extends Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Edit_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_importexport');
        $this->setData('general_settings_label', $helper->__('Import Settings'));
        $this->setData('file_settings_label', $helper->__('Import File Information'));
        $this->setData('email_settings_label', $helper->__('Import Failed Emails'));

        parent::_prepareForm();
        $form = $this->getForm();
        if (!$form) {
            return $this;
        }

        $operationSettings = $form->getElement('operation_settings');
        $behaviorSource = Mage::getModel('importexport/source_import_behavior');
        if ($operationSettings instanceof Maho\Data\Form\Element\Fieldset) {
            $operationSettings->addField('behavior', 'select', [
                'name' => 'behavior',
                'title' => $helper->__('Import Behavior'),
                'label' => $helper->__('Import Behavior'),
                'required' => true,
                'values' => $behaviorSource instanceof Mage_ImportExport_Model_Source_Import_Behavior
                    ? $behaviorSource->toOptionArray()
                    : [],
            ], 'entity');
            $operationSettings->addField('force_import', 'select', [
                'name' => 'force_import',
                'title' => $helper->__('On Error'),
                'label' => $helper->__('On Error'),
                'required' => true,
                'values' => Mage::getSingleton('enterprise_importexport/scheduled_operation_data')
                    ->getForcedImportOptionArray(),
            ], 'freq');
        }

        $emailTemplateElement = $form->getElement('email_template');
        $templateSource = Mage::getModel('adminhtml/system_config_source_email_template');
        if ($emailTemplateElement && $templateSource instanceof Mage_Adminhtml_Model_System_Config_Source_Email_Template) {
            $emailTemplateElement->setValues(
                $templateSource->setPath('enterprise_importexport_import_failed')->toOptionArray(),
            );
        }

        $fileSettings = $form->getElement('file_settings');
        if ($fileSettings instanceof Maho\Data\Form\Element\Fieldset) {
            $fileSettings->addField('file_name', 'text', [
                'name' => 'file_info[file_name]',
                'title' => $helper->__('File Name'),
                'label' => $helper->__('File Name'),
                'required' => true,
            ], 'file_path');
        }

        $operation = Mage::registry('current_operation');
        if ($operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            $data = $operation->getData();
            $this->_setFormValues(is_array($data) ? $data : []);
        }
        return $this;
    }
}
