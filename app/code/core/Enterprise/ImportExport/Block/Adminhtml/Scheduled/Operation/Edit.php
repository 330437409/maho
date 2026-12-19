<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation create/edit form container
 */
class Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'enterprise_importexport';
        $this->_mode = 'edit';
        $this->_controller = 'adminhtml_scheduled_operation';

        $request = $this->getRequest();
        $operationId = $request ? (int) $request->getParam($this->_objectId) : 0;
        $operation = Mage::getModel('enterprise_importexport/scheduled_operation');
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid scheduled operation type'));
        }
        if ($operationId) {
            $operation->load($operationId);
        } else {
            $operation->setData('operation_type', $request ? $request->getParam('type') : null);
            $operation->setData('status', 1);
        }
        Mage::register('current_operation', $operation);

        parent::__construct();
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $operation = Mage::registry('current_operation');
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid scheduled operation type'));
        }
        $blockName = 'enterprise_importexport/adminhtml_scheduled_operation_edit_form_'
            . $operation->getData('operation_type');
        $formBlock = $this->getLayout()?->createBlock($blockName);
        if ($formBlock instanceof Mage_Core_Block_Abstract) {
            $this->setChild('form', $formBlock);
        } else {
            Mage::throwException(Mage::helper('enterprise_importexport')->__('Invalid scheduled operation type'));
        }

        $this->_updateButton(
            'delete',
            'onclick',
            'deleteConfirm(\''
            . Mage::helper('enterprise_importexport')->getConfirmationDeleteMessage(
                (string) $operation->getData('operation_type'),
            )
            . '\', \'' . $this->getDeleteUrl() . '\')',
        );

        return parent::_prepareLayout();
    }

    #[\Override]
    public function getDeleteUrl(): string
    {
        $operation = Mage::registry('current_operation');
        $operationType = $operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation
            ? (string) $operation->getData('operation_type')
            : '';
        $request = $this->getRequest();
        return $this->getUrl('*/*/delete', [
            $this->_objectId => $request ? $request->getParam($this->_objectId) : null,
            'type' => $operationType,
        ]);
    }

    #[\Override]
    public function getHeaderText(): string
    {
        $operation = Mage::registry('current_operation');
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            return '';
        }
        return Mage::helper('enterprise_importexport')->getOperationHeaderText(
            (string) $operation->getData('operation_type'),
            $operation->getId() ? 'edit' : 'new',
        );
    }
}
