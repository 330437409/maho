<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Adminhtml gift registry entity edit form container
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'enterprise_giftregistry';
        $this->_controller = 'adminhtml_customer';

        parent::__construct();

        $this->_removeButton('reset');
        $this->_removeButton('save');

        $confirmMessage = Mage::helper('enterprise_giftregistry')
            ->__('Are you sure you want to delete this gift registry?');
        $this->_updateButton('delete', 'label', Mage::helper('enterprise_giftregistry')->__('Delete Registry'));
        $this->_updateButton(
            'delete',
            'onclick',
            'deleteConfirm(\'' . $this->jsQuoteEscape($confirmMessage) . '\', \'' . $this->getDeleteUrl() . '\')',
        );
    }

    /**
     * Return form header text
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $entity = Mage::registry('current_giftregistry_entity');
        if ($entity instanceof Enterprise_GiftRegistry_Model_Entity && $entity->getId()) {
            return (string) $this->escapeHtml($entity->getTitle());
        }
        return Mage::helper('enterprise_giftregistry')->__('Gift Registry Entity');
    }

    /**
     * Retrieve form back url
     */
    #[\Override]
    public function getBackUrl(): string
    {
        $entity = Mage::registry('current_giftregistry_entity');
        $customerId = $entity instanceof Enterprise_GiftRegistry_Model_Entity ? $entity->getCustomerId() : null;
        return $this->getUrl('*/customer/edit', ['id' => $customerId, 'active_tab' => 'giftregistry']);
    }
}
