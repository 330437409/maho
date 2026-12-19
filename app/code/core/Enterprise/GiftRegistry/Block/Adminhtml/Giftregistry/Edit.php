<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type edit container
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'enterprise_giftregistry';
        $this->_controller = 'adminhtml_giftregistry';

        parent::__construct();

        $helper = Mage::helper('enterprise_giftregistry');
        if (Mage::registry('current_giftregistry_type')) {
            $this->_updateButton('save', 'label', $helper->__('Save'));
            $this->_updateButton('save', 'onclick', 'editForm.submit(\'' . $this->getSaveUrl() . '\');');

            $confirmMessage = $helper->__(
                "Deleting this gift registry type will also remove all customers' gift registries created based on it. Are you sure you want to proceed?",
            );
            $this->_updateButton('delete', 'label', $helper->__('Delete'));
            $this->_updateButton(
                'delete',
                'onclick',
                'deleteConfirm(\'' . $this->jsQuoteEscape($confirmMessage) . '\', \'' . $this->getDeleteUrl() . '\')',
            );

            $this->_addButton('save_and_continue_edit', [
                'class' => 'save',
                'label' => $helper->__('Save and Continue Edit'),
                'onclick' => 'editForm.submit(\'' . $this->getSaveUrl() . '\' + \'back/edit/\')',
            ], 3);
        }
    }

    /**
     * Return form header text
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $type = Mage::registry('current_giftregistry_type');
        if ($type instanceof Enterprise_GiftRegistry_Model_Type && $type->getId()) {
            return Mage::helper('enterprise_giftregistry')->__(
                "Edit '%s' Gift Registry Type",
                $this->escapeHtml((string) $type->getLabel()),
            );
        }
        return Mage::helper('enterprise_giftregistry')->__('New Gift Registry Type');
    }

    /**
     * Return save url
     */
    #[\Override]
    public function getSaveUrl(): string
    {
        $type = Mage::registry('current_giftregistry_type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            return $this->getUrl('*/*/save');
        }
        return $this->getUrl('*/*/save', ['id' => $type->getId(), 'store' => $type->getStoreId()]);
    }
}
