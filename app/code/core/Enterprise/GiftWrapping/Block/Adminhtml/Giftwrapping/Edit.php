<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping edit page container
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_giftwrapping';
        $this->_blockGroup = 'enterprise_giftwrapping';

        parent::__construct();

        $helper = Mage::helper('enterprise_giftwrapping');
        $this->_removeButton('reset');

        $this->_addButton('save_and_continue_edit', [
            'class' => 'save',
            'label' => $helper->__('Save and Continue Edit'),
            'onclick' => 'editForm.submit(\'' . $this->getSaveUrl() . '\' + \'back/edit/\')',
        ], 3);

        $wrapping = Mage::registry('current_giftwrapping_model');
        if ($wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping && $wrapping->getId()) {
            $confirmMessage = $helper->__('Are you sure you want to delete this gift wrapping?');
            $this->_updateButton(
                'delete',
                'onclick',
                'deleteConfirm(\'' . $this->jsQuoteEscape($confirmMessage) . '\', \'' . $this->getDeleteUrl() . '\')',
            );
        }

        $this->_formScripts[] = '
                function uploadImagesForPreview() {
                    const form = document.getElementById(\'edit_form\');
                    if (!form) {
                        return;
                    }
                    form.querySelectorAll(\'input, select, textarea, button\').forEach(function(elm) {
                        if (elm.getAttribute(\'type\') === \'file\') {
                            elm.classList.add(\'required-entry\');
                        } else {
                            elm.classList.add(\'ignore-validate\');
                        }
                    });

                    editForm.submit(\'' . $this->getUploadUrl() . '\');
                }
            ';
    }

    /**
     * Return form header text
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $wrapping = Mage::registry('current_giftwrapping_model');
        if (!$wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            return '';
        }
        if ($wrapping->getId()) {
            $title = $this->escapeHtml((string) $wrapping->getDesign());
            return Mage::helper('enterprise_giftwrapping')->__('Edit Gift Wrapping "%s"', $title);
        }
        return Mage::helper('enterprise_giftwrapping')->__('New Gift Wrapping');
    }

    /**
     * Return save url (used for Save and Continue button)
     */
    #[\Override]
    public function getSaveUrl(): string
    {
        $wrapping = Mage::registry('current_giftwrapping_model');
        $id = $wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping ? $wrapping->getId() : null;
        $storeId = $wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping ? $wrapping->getStoreId() : 0;
        return $this->getUrl('*/*/save', ['id' => $id, 'store' => $storeId]);
    }

    /**
     * Return upload url (used for Upload button)
     */
    public function getUploadUrl(): string
    {
        $wrapping = Mage::registry('current_giftwrapping_model');
        $storeId = $wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping ? $wrapping->getStoreId() : 0;
        $params = ['store' => $storeId];
        if ($wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            $id = $wrapping->getId();
            if ($id !== null) {
                $params['id'] = $id;
            }
        }
        return $this->getUrl('*/*/upload', $params);
    }
}
