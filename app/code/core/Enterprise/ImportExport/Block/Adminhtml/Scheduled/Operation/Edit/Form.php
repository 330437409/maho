<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation create/edit form
 */
abstract class Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $operation = Mage::registry('current_operation');
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            return $this;
        }
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'name' => 'scheduled_operation',
        ]);
        $this->_addGeneralSettings($form, $operation);
        $this->_addFileSettings($form, $operation);
        $this->_addEmailSettings($form, $operation);

        $form->setMethod('post');
        $form->setUseContainer(true);
        $form->setAction($this->getUrl('*/*/save'));

        $this->setForm($form);
        $startTime = $operation->getData('start_time');
        if (is_array($startTime)) {
            $startTime = implode(',', $startTime);
        }
        $operation->setData('start_time', str_replace(':', ',', (string) $startTime));
        return $this;
    }

    protected function _addGeneralSettings(
        Maho\Data\Form $form,
        Enterprise_ImportExport_Model_Scheduled_Operation $operation,
    ): static {
        $helper = Mage::helper('enterprise_importexport');
        $fieldset = $form->addFieldset('operation_settings', [
            'legend' => $this->getData('general_settings_label'),
        ]);

        if ($operation->getId()) {
            $fieldset->addField('id', 'hidden', [
                'name' => 'id',
                'required' => true,
            ]);
        }
        $fieldset->addField('operation_type', 'hidden', [
            'name' => 'operation_type',
            'required' => true,
        ]);
        $fieldset->addField('name', 'text', [
            'name' => 'name',
            'title' => $helper->__('Name'),
            'label' => $helper->__('Name'),
            'required' => true,
        ]);
        $fieldset->addField('details', 'textarea', [
            'name' => 'details',
            'title' => $helper->__('Description'),
            'label' => $helper->__('Description'),
            'required' => false,
        ]);

        $source = Mage::getModel('importexport/source_' . $operation->getData('operation_type') . '_entity');
        $entities = $source instanceof Mage_ImportExport_Model_Source_Import_Entity
            || $source instanceof Mage_ImportExport_Model_Source_Export_Entity
            ? $source->toOptionArray()
            : [];
        $fieldset->addField('entity', 'select', [
            'name' => 'entity_type',
            'title' => $helper->__('Entity Type'),
            'label' => $helper->__('Entity Type'),
            'required' => true,
            'values' => $entities,
        ]);
        $fieldset->addField('start_time', 'time', [
            'name' => 'start_time',
            'title' => $helper->__('Start Time'),
            'label' => $helper->__('Start Time'),
            'required' => true,
        ]);
        $fieldset->addField('freq', 'select', [
            'name' => 'freq',
            'title' => $helper->__('Frequency'),
            'label' => $helper->__('Frequency'),
            'required' => true,
            'values' => Mage::getSingleton('enterprise_importexport/scheduled_operation_data')
                ->getFrequencyOptionArray(),
        ]);
        $fieldset->addField('status', 'select', [
            'name' => 'status',
            'title' => $helper->__('Status'),
            'label' => $helper->__('Status'),
            'required' => true,
            'values' => Mage::getSingleton('enterprise_importexport/scheduled_operation_data')
                ->getStatusesOptionArray(),
        ]);
        return $this;
    }

    protected function _addFileSettings(
        Maho\Data\Form $form,
        Enterprise_ImportExport_Model_Scheduled_Operation $operation,
    ): static {
        $helper = Mage::helper('enterprise_importexport');
        $dataModel = Mage::getSingleton('enterprise_importexport/scheduled_operation_data');
        $fieldset = $form->addFieldset('file_settings', [
            'legend' => $this->getData('file_settings_label'),
        ]);

        $fieldset->addField('server_type', 'select', [
            'name' => 'file_info[server_type]',
            'title' => $helper->__('Server Type'),
            'label' => $helper->__('Server Type'),
            'required' => true,
            'values' => $dataModel->getServerTypesOptionArray(),
        ]);
        $fieldset->addField('file_path', 'text', [
            'name' => 'file_info[file_path]',
            'title' => $helper->__('File Directory'),
            'label' => $helper->__('File Directory'),
            'required' => true,
            'note' => $helper->__(
                'For Type "Local Server" use relative path to Magento installation, e.g. var/export, var/import, var/export/some/dir',
            ),
        ]);
        $fieldset->addField('host', 'text', [
            'name' => 'file_info[host]',
            'title' => $helper->__('FTP Host[:Port]'),
            'label' => $helper->__('FTP Host[:Port]'),
            'class' => 'ftp-server server-dependent',
        ]);
        $fieldset->addField('user', 'text', [
            'name' => 'file_info[user]',
            'title' => $helper->__('User Name'),
            'label' => $helper->__('User Name'),
            'class' => 'ftp-server server-dependent',
        ]);
        $fieldset->addField('password', 'password', [
            'name' => 'file_info[password]',
            'title' => $helper->__('Password'),
            'label' => $helper->__('Password'),
            'class' => 'ftp-server server-dependent',
        ]);
        $fieldset->addField('file_mode', 'select', [
            'name' => 'file_info[file_mode]',
            'title' => $helper->__('File Mode'),
            'label' => $helper->__('File Mode'),
            'values' => $dataModel->getFileModesOptionArray(),
            'class' => 'ftp-server server-dependent',
        ]);
        $fieldset->addField('passive', 'select', [
            'name' => 'file_info[passive]',
            'title' => $helper->__('Passive Mode'),
            'label' => $helper->__('Passive Mode'),
            'values' => Mage::getSingleton('adminhtml/system_config_source_yesno')->toOptionArray(),
            'class' => 'ftp-server server-dependent',
        ]);
        return $this;
    }

    protected function _addEmailSettings(
        Maho\Data\Form $form,
        Enterprise_ImportExport_Model_Scheduled_Operation $operation,
    ): static {
        $helper = Mage::helper('enterprise_importexport');
        $fieldset = $form->addFieldset('email_settings', [
            'legend' => $this->getData('email_settings_label'),
        ]);
        $identity = Mage::getModel('adminhtml/system_config_source_email_identity');
        $emails = $identity instanceof Mage_Adminhtml_Model_System_Config_Source_Email_Identity
            ? $identity->toOptionArray()
            : [];
        $fieldset->addField('email_receiver', 'select', [
            'name' => 'email_receiver',
            'title' => $helper->__('Failed Email Receiver'),
            'label' => $helper->__('Failed Email Receiver'),
            'values' => $emails,
        ]);
        $fieldset->addField('email_sender', 'select', [
            'name' => 'email_sender',
            'title' => $helper->__('Failed Email Sender'),
            'label' => $helper->__('Failed Email Sender'),
            'values' => $emails,
        ]);
        $fieldset->addField('email_template', 'select', [
            'name' => 'email_template',
            'title' => $helper->__('Failed Email Template'),
            'label' => $helper->__('Failed Email Template'),
        ]);
        $fieldset->addField('email_copy', 'text', [
            'name' => 'email_copy',
            'title' => $helper->__('Send Failed Email Copy To'),
            'label' => $helper->__('Send Failed Email Copy To'),
        ]);
        $methodSource = Mage::getModel('adminhtml/system_config_source_email_method');
        $fieldset->addField('email_copy_method', 'select', [
            'name' => 'email_copy_method',
            'title' => $helper->__('Send Failed Email Copy Method'),
            'label' => $helper->__('Send Failed Email Copy Method'),
            'values' => $methodSource instanceof Mage_Adminhtml_Model_System_Config_Source_Email_Method
                ? $methodSource->toOptionArray()
                : [],
        ]);
        return $this;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function _setFormValues(array $data): static
    {
        $form = $this->getForm();
        if (!$form) {
            return $this;
        }
        if (isset($data['file_info']) && is_array($data['file_info'])) {
            $fileInfo = $data['file_info'];
            unset($data['file_info']);
            $data = array_merge($data, $fileInfo);
        }
        if (isset($data['entity_type'])) {
            $data['entity'] = $data['entity_type'];
        }
        $form->setValues($data);
        return $this;
    }
}
