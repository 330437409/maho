<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * GiftRegistry shipping Address block
 */
class Enterprise_GiftRegistry_Block_Customer_Address_Edit extends Enterprise_GiftRegistry_Block_Customer_Edit_Abstract
{
    /**
     * Contains logged in customer
     */
    protected ?Mage_Customer_Model_Customer $_customer = null;

    /**
     * Getter for entity object
     */
    #[\Override]
    public function getEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::registry('enterprise_giftregistry_entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity is unavailable.');
        }
        return $entity;
    }

    /**
     * Getter for address object
     */
    public function getAddress(): Mage_Customer_Model_Address
    {
        $address = Mage::registry('enterprise_giftregistry_address');
        if (!$address instanceof Mage_Customer_Model_Address) {
            throw new Mage_Core_Exception('Gift registry address is unavailable.');
        }
        return $address;
    }

    /**
     * Check customer has address
     */
    public function customerHasAddresses(): bool
    {
        return count($this->getCustomer()->getAddresses()) > 0;
    }

    /**
     * Return html select input element for Address (None/<address1>/<address2>/New/)
     */
    public function getAddressHtmlSelect(string $domId = 'address_type_or_id'): string
    {
        if ($this->isCustomerLoggedIn()) {
            $options = [[
                'value' => Enterprise_GiftRegistry_Helper_Data::ADDRESS_NONE,
                'label' => Mage::helper('enterprise_giftregistry')->__('None'),
            ]];
            foreach ($this->getCustomer()->getAddresses() as $address) {
                $options[] = [
                    'value' => $address->getId(),
                    'label' => $address->format('oneline'),
                ];
            }
            $options[] = [
                'value' => Enterprise_GiftRegistry_Helper_Data::ADDRESS_NEW,
                'label' => Mage::helper('enterprise_giftregistry')->__('New Address'),
            ];

            $select = $this->getLayout()->createBlock('core/html_select');
            if ($select instanceof Mage_Core_Block_Html_Select) {
                $select->setName('address_type_or_id')
                    ->setId($domId)
                    ->setClass('address-select')
                    ->setOptions($options);
                return (string) $select->getHtml();
            }
        }
        return '';
    }

    /**
     * Get logged in customer
     */
    public function getCustomer(): Mage_Customer_Model_Customer
    {
        if ($this->_customer === null) {
            $customer = Mage::getSingleton('customer/session')->getCustomer();
            if (!$customer instanceof Mage_Customer_Model_Customer) {
                throw new Mage_Core_Exception('Customer is unavailable.');
            }
            $this->_customer = $customer;
        }
        return $this->_customer;
    }

    /**
     * Checking customer login status
     */
    public function isCustomerLoggedIn(): bool
    {
        return Mage::getSingleton('customer/session')->isLoggedIn();
    }
}
