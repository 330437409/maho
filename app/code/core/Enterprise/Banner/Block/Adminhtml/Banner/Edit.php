<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner edit page container
 */
class Enterprise_Banner_Block_Adminhtml_Banner_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_controller = 'adminhtml_banner';
        $this->_blockGroup = 'enterprise_banner';

        parent::__construct();

        $helper = Mage::helper('enterprise_banner');
        $this->_updateButton('save', 'label', $helper->__('Save Banner'));
        $this->_updateButton('delete', 'label', $helper->__('Delete Banner'));

        $this->_addButton('save_and_edit_button', [
            'label' => $helper->__('Save and Continue Edit'),
            'onclick' => 'saveAndContinueEdit()',
            'class' => 'save',
        ], 100);
        $this->_formScripts[] = 'function saveAndContinueEdit() {
            editForm.submit(document.getElementById(\'edit_form\').action + \'back/edit/\');}';
    }

    public function getBannerId(): int|string|null
    {
        $banner = Mage::registry('current_banner');
        return $banner instanceof Enterprise_Banner_Model_Banner ? $banner->getId() : null;
    }

    #[\Override]
    public function getHeaderText(): string
    {
        $banner = Mage::registry('current_banner');
        if (!$banner instanceof Enterprise_Banner_Model_Banner) {
            return '';
        }
        if ($banner->getId()) {
            return $this->escapeHtml((string) $banner->getName());
        }
        return Mage::helper('enterprise_banner')->__('New Banner');
    }

    #[\Override]
    public function getFormActionUrl(): ?string
    {
        return $this->getUrl('*/*/save');
    }
}
