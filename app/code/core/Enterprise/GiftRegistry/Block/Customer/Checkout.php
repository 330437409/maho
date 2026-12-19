<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer gift registry checkout block
 */
class Enterprise_GiftRegistry_Block_Customer_Checkout extends Mage_Core_Block_Template
{
    /**
     * Get current checkout session
     */
    protected function _getCheckoutSession(): Mage_Checkout_Model_Session
    {
        $session = Mage::getSingleton('checkout/session');
        if (!$session instanceof Mage_Checkout_Model_Session) {
            throw new Mage_Core_Exception('Checkout session is unavailable.');
        }
        return $session;
    }

    /**
     * Check whether module is available
     */
    public function getEnabled(): bool
    {
        return Mage::helper('enterprise_giftregistry')->isEnabled();
    }

    /**
     * Get customer quote gift registry items
     *
     * @return array<int, array{entity_id: int|string|null, item_id: mixed, is_address: int}>
     */
    protected function _getGiftRegistryQuoteItems(): array
    {
        $items = [];
        $session = $this->_getCheckoutSession();
        if ($session->getQuoteId()) {
            $quote = $session->getQuote();
            $model = Mage::getModel('enterprise_giftregistry/entity');
            if (!$quote instanceof Mage_Sales_Model_Quote
                || !$model instanceof Enterprise_GiftRegistry_Model_Entity
            ) {
                return $items;
            }
            foreach ($quote->getItemsCollection() as $quoteItem) {
                $item = [];
                if ($registryItemId = $quoteItem->getGiftregistryItemId()) {
                    $model->loadByEntityItem((int) $registryItemId);
                    $item['entity_id'] = $model->getId();
                    $item['item_id'] = $registryItemId;
                    $item['is_address'] = $model->getShippingAddress() ? 1 : 0;
                    $items[$quoteItem->getId()] = $item;
                }
            }
        }
        return $items;
    }

    /**
     * Get quote gift registry items for multishipping checkout
     *
     * @return array<int, array{entity_id: int|string|null, item_id: mixed, is_address: int}>
     */
    public function getItems(): array
    {
        $items = [];
        foreach ($this->_getGiftRegistryQuoteItems() as $quoteItemId => $item) {
            if ($item['is_address']) {
                $items[$quoteItemId] = $item;
            }
        }
        return $items;
    }

    /**
     * Get quote unique gift registry item for onepage checkout
     */
    public function getItem(): false|int|string
    {
        $items = [];
        foreach ($this->_getGiftRegistryQuoteItems() as $registryItem) {
            $items[$registryItem['entity_id']] = $registryItem;
        }
        if (count($items) == 1) {
            $item = array_shift($items);
            if ($item['is_address']) {
                return $item['item_id'];
            }
        }
        return false;
    }

    /**
     * Get select shipping address id prefix
     */
    public function getAddressIdPrefix(): string
    {
        return Mage::helper('enterprise_giftregistry')->getAddressIdPrefix();
    }

    /**
     * Retrieve giftregistry selected addresses indexes
     *
     * @return list<int|string>
     */
    public function getGiftregistrySelectedAddressesIndexes(): array
    {
        $result = [];
        $registryQuoteItemIds = array_keys($this->getItems());
        // Maho does not ship the multishipping checkout module.
        $multishippingClass = 'Mage_Checkout_Model_Type_Multishipping';
        if (!class_exists($multishippingClass)) {
            return $result;
        }
        $typeMultishipping = new $multishippingClass();
        if (!method_exists($typeMultishipping, 'getQuoteShippingAddressesItems')) {
            return $result;
        }
        $quoteAddressItems = $typeMultishipping->getQuoteShippingAddressesItems();
        if (!is_iterable($quoteAddressItems)) {
            return $result;
        }
        foreach ($quoteAddressItems as $index => $quoteAddressItem) {
            if (!is_object($quoteAddressItem) || !method_exists($quoteAddressItem, 'getQuoteItem')) {
                continue;
            }
            $quoteItem = $quoteAddressItem->getQuoteItem();
            $quoteItemId = is_object($quoteItem) && method_exists($quoteItem, 'getId') ? $quoteItem->getId() : null;
            if (!$quoteAddressItem->getCustomerAddressId() && in_array($quoteItemId, $registryQuoteItemIds, false)) {
                $result[] = $index;
            }
        }
        return $result;
    }
}
