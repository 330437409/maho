<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Attributes Edit container
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Item_Attribute_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    /**
     * Return current RMA item attribute instance
     */
    protected function _getAttribute(): Enterprise_Rma_Model_Item_Attribute
    {
        $attribute = Mage::registry('entity_attribute');
        if (!$attribute instanceof Enterprise_Rma_Model_Item_Attribute) {
            $attribute = Mage::getModel('enterprise_rma/item_attribute');
            if (!$attribute instanceof Enterprise_Rma_Model_Item_Attribute) {
                throw new Mage_Core_Exception('Invalid RMA item attribute model.');
            }
        }
        return $attribute;
    }

    /**
     * Initialize RMA Item Attribute Edit Container
     */
    public function __construct()
    {
        $this->_objectId = 'attribute_id';
        $this->_blockGroup = 'enterprise_rma';
        $this->_controller = 'adminhtml_rma_item_attribute';

        parent::__construct();

        $helper = Mage::helper('enterprise_rma');
        $this->_addButton('save_and_edit_button', [
            'label'   => $helper->__('Save and Continue Edit'),
            'onclick' => 'saveAndContinueEdit()',
            'class'   => 'save',
        ], 100);

        $this->_updateButton('save', 'label', $helper->__('Save Attribute'));

        if (!$this->_getAttribute()->getIsUserDefined()) {
            $this->_removeButton('delete');
        } else {
            $this->_updateButton('delete', 'label', $helper->__('Delete Attribute'));
        }
    }

    /**
     * Return header text for edit block
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $attribute = $this->_getAttribute();
        if ($attribute->getId()) {
            $label = $attribute->getFrontendLabel();
            if (is_array($label)) {
                $label = $label[0] ?? '';
            }
            return Mage::helper('enterprise_rma')->__('Edit RMA Item Attribute "%s"', $label);
        }
        return Mage::helper('enterprise_rma')->__('New RMA Item Attribute');
    }

    /**
     * Return validation url for edit form
     */
    public function getValidationUrl(): string
    {
        return $this->getUrl('*/*/validate', ['_current' => true]);
    }

    /**
     * Return save url for edit form
     */
    #[\Override]
    public function getSaveUrl(): string
    {
        return $this->getUrl('*/*/save', ['_current' => true, 'back' => null]);
    }
}
