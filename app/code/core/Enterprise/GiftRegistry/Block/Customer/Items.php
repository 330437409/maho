<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer gift registry view items block
 */
class Enterprise_GiftRegistry_Block_Customer_Items extends Mage_Catalog_Block_Product_Abstract
{
    /**
     * Return gift registry form header
     */
    public function getFormHeader(): string
    {
        $entity = Mage::registry('current_entity');
        $title = $entity instanceof Enterprise_GiftRegistry_Model_Entity ? $entity->getTitle() : '';
        return Mage::helper('enterprise_giftregistry')->__('View Gift Registry %s', $title);
    }

    /**
     * Return list of gift registry items
     */
    public function getItemCollection(): Enterprise_GiftRegistry_Model_Resource_Item_Collection
    {
        if (!$this->hasData('item_collection')) {
            $item = Mage::getModel('enterprise_giftregistry/item');
            if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
                throw new Mage_Core_Exception('Gift registry item model is unavailable.');
            }
            $collection = $item->getCollection();
            if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
                throw new Mage_Core_Exception('Gift registry item collection is unavailable.');
            }
            $entity = Mage::registry('current_entity');
            $entityId = $entity instanceof Enterprise_GiftRegistry_Model_Entity ? (int) $entity->getId() : 0;
            $collection->addRegistryFilter($entityId);
            $this->setData('item_collection', $collection);
        }
        $collection = $this->_getData('item_collection');
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
            throw new Mage_Core_Exception('Gift registry item collection is unavailable.');
        }
        return $collection;
    }

    /**
     * Retrieve item formatted date
     */
    public function getFormattedDate(Enterprise_GiftRegistry_Model_Item $item): string
    {
        return $this->formatDate($item->getAddedAt(), Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);
    }

    /**
     * Retrieve escaped item note
     */
    public function getEscapedNote(Enterprise_GiftRegistry_Model_Item $item): string
    {
        return (string) $this->escapeHtml((string) $item->getData('note'));
    }

    /**
     * Retrieve item qty
     */
    public function getItemQty(Enterprise_GiftRegistry_Model_Item $item): float
    {
        return (float) $item->getQty();
    }

    /**
     * Retrieve item fulfilled qty
     */
    public function getItemQtyFulfilled(Enterprise_GiftRegistry_Model_Item $item): float
    {
        return (float) $item->getQtyFulfilled();
    }

    /**
     * Return action form url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('*/*/updateItems', ['_current' => true, '_secure' => $this->_isSecure()]);
    }

    /**
     * Return back url
     */
    public function getBackUrl(): string
    {
        return $this->getUrl('giftregistry');
    }

    /**
     * Return back url to search result page
     */
    public function getSearchBackUrl(): string
    {
        return $this->getUrl('*/search/results');
    }

    /**
     * Returns product price
     */
    public function getPrice(Enterprise_GiftRegistry_Model_Item $item): mixed
    {
        $product = $item->getProduct();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return '';
        }
        $product->setCustomOptions($item->getOptionsByCode());
        return Mage::helper('core')->currency($product->getFinalPrice(), true, true);
    }
}
