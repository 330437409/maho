<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled export create/edit form
 */
class Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Edit_Form_Export extends Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Edit_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_importexport');
        $this->setData('general_settings_label', $helper->__('Export Settings'));
        $this->setData('file_settings_label', $helper->__('Export File Information'));
        $this->setData('email_settings_label', $helper->__('Export Failed Emails'));

        parent::_prepareForm();
        $form = $this->getForm();
        $operation = Mage::registry('current_operation');
        if (!$form || !$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            return $this;
        }

        $operationSettings = $form->getElement('operation_settings');
        $formatSource = Mage::getModel('importexport/source_export_format');
        if ($operationSettings instanceof Maho\Data\Form\Element\Fieldset) {
            $operationSettings->addField('file_format', 'select', [
                'name' => 'file_info[file_format]',
                'title' => $helper->__('File Format'),
                'label' => $helper->__('File Format'),
                'required' => true,
                'values' => $formatSource instanceof Mage_ImportExport_Model_Source_Export_Format
                    ? $formatSource->toOptionArray()
                    : [],
            ], 'entity');
        }

        $emailTemplateElement = $form->getElement('email_template');
        $templateSource = Mage::getModel('adminhtml/system_config_source_email_template');
        if ($emailTemplateElement && $templateSource instanceof Mage_Adminhtml_Model_System_Config_Source_Email_Template) {
            $emailTemplateElement->setValues(
                $templateSource->setPath('enterprise_importexport_export_failed')->toOptionArray(),
            );
        }

        $entityElement = $form->getElement('entity');
        if ($entityElement) {
            $entityElement->setData('onchange', 'editForm.getFilter();');
        }

        $fieldset = $form->addFieldset('export_filter_grid_container', [
            'legend' => $helper->__('Entity Attributes'),
            'fieldset_container_id' => 'export_filter_container',
        ]);
        if ($operation->getId()) {
            $fieldset->setData('html_content', $this->_getFilterBlock($operation)->toHtml());
        }

        $this->_setFormValues(is_array($operation->getData()) ? $operation->getData() : []);
        return $this;
    }

    protected function _getFilterBlock(
        Enterprise_ImportExport_Model_Scheduled_Operation $operation,
    ): Enterprise_ImportExport_Block_Adminhtml_Export_Filter {
        $export = $operation->getInstance();
        if (!$export instanceof Enterprise_ImportExport_Model_Export) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid scheduled operation'));
        }
        $block = $this->getLayout()?->createBlock('enterprise_importexport/adminhtml_export_filter');
        if (!$block instanceof Enterprise_ImportExport_Block_Adminhtml_Export_Filter) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid export filter block'));
        }
        $block->setData('operation', $export);
        $export->filterAttributeCollection(
            $block->prepareCollection($export->getEntityAttributeCollection()),
        );
        return $block;
    }
}
