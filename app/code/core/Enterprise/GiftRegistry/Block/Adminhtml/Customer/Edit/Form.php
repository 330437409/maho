<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Adminhtml customer gift registry info form block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/giftregistry/customer/form.phtml');
    }

    /**
     * Prepare layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $this->setChild(
            'entity_items',
            $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_customer_edit_items'),
        );
        $this->setChild(
            'cart_items',
            $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_customer_edit_cart'),
        );
        $this->setChild(
            'sharing_form',
            $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_customer_edit_sharing'),
        );
        $button = $this->getLayout()->createBlock('adminhtml/widget_button');
        if ($button instanceof Mage_Adminhtml_Block_Widget_Button) {
            $button->addData([
                'label' => $this->helper('enterprise_giftregistry')->__("Update Items and Qty's"),
                'type' => 'submit',
            ]);
        }
        $this->setChild('update_button', $button);

        return parent::_prepareLayout();
    }

    /**
     * Retrieve website name
     */
    public function getWebsiteName(): string
    {
        return (string) Mage::app()->getWebsite($this->getEntity()->getWebsiteId())->getName();
    }

    /**
     * Retrieve owner name
     */
    public function getOwnerName(): string
    {
        $customer = Mage::getModel('customer/customer')
            ->load($this->getEntity()->getCustomerId());

        return (string) $this->escapeHtml($customer->getName());
    }

    /**
     * Retrieve customer edit form url
     */
    public function getOwnerUrl(): string
    {
        return $this->getUrl('*/customer/edit', ['id' => $this->getEntity()->getCustomerId()]);
    }

    /**
     * Retrieve gift registry type name
     */
    public function getTypeName(): string
    {
        $type = Mage::getModel('enterprise_giftregistry/type')
            ->load($this->getEntity()->getTypeId());

        return (string) $this->escapeHtml((string) $type->getLabel());
    }

    /**
     * Retrieve escaped entity title
     */
    public function getEntityTitle(): string
    {
        return (string) $this->escapeHtml((string) $this->getEntity()->getTitle());
    }

    /**
     * Retrieve escaped entity message
     */
    public function getEntityMessage(): string
    {
        return (string) $this->escapeHtml((string) $this->getEntity()->getMessage());
    }

    /**
     * Retrieve list of registrants
     */
    public function getRegistrants(): string
    {
        return (string) $this->escapeHtml($this->getEntity()->getRegistrants());
    }

    /**
     * Return gift registry entity object
     */
    public function getEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::registry('current_giftregistry_entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity is unavailable.');
        }
        return $entity;
    }

    /**
     * Return shipping address
     */
    public function getShippingAddressHtml(): string
    {
        return $this->getEntity()->getFormatedShippingAddress();
    }

    /**
     * Return gift registry creation date
     */
    public function getCreatedAt(): string
    {
        return $this->formatDate(
            $this->getEntity()->getCreatedAt(),
            Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM,
            true,
        );
    }

    /**
     * Return update items form action url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('*/*/update', ['_current' => true]);
    }
}
