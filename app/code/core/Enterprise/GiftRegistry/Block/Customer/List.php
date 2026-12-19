<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer giftregistry list block
 */
class Enterprise_GiftRegistry_Block_Customer_List extends Mage_Customer_Block_Account_Dashboard
{
    /**
     * Instantiate pagination
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $pager = $this->getLayout()->createBlock('page/html_pager', 'giftregistry.list.pager');
        if ($pager instanceof Mage_Page_Block_Html_Pager) {
            $pager->setCollection($this->getEntityCollection())->setIsOutputRequired(false);
            $this->setChild('pager', $pager);
        }
        return parent::_prepareLayout();
    }

    /**
     * Return list of gift registries
     */
    public function getEntityCollection(): Enterprise_GiftRegistry_Model_Resource_Entity_Collection
    {
        if (!$this->hasData('entity_collection')) {
            $entity = Mage::getModel('enterprise_giftregistry/entity');
            if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
                throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
            }
            $collection = $entity->getCollection();
            if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Entity_Collection) {
                throw new Mage_Core_Exception('Gift registry entity collection is unavailable.');
            }
            $collection->filterByCustomerId((int) Mage::getSingleton('customer/session')->getCustomerId());
            $this->setData('entity_collection', $collection);
        }
        $collection = $this->_getData('entity_collection');
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Entity_Collection) {
            throw new Mage_Core_Exception('Gift registry entity collection is unavailable.');
        }
        return $collection;
    }

    /**
     * Check exist listed gift registry types on the current store
     */
    public function canAddNewEntity(): bool
    {
        $type = Mage::getModel('enterprise_giftregistry/type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            return false;
        }
        $collection = $type->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Type_Collection) {
            return false;
        }
        $collection->addStoreData((int) Mage::app()->getStore()->getId())->applyListedFilter();
        return (bool) $collection->getSize();
    }

    /**
     * Return add button form url
     */
    public function getAddUrl(): string
    {
        return $this->getUrl('giftregistry/index/addselect');
    }

    /**
     * Return view entity items url
     */
    public function getItemsUrl(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return $this->getUrl('giftregistry/index/items', ['id' => $item->getEntityId()]);
    }

    /**
     * Return share entity url
     */
    public function getShareUrl(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return $this->getUrl('giftregistry/index/share', ['id' => $item->getEntityId()]);
    }

    /**
     * Return edit entity url
     */
    public function getEditUrl(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return $this->getUrl('giftregistry/index/edit', ['entity_id' => $item->getEntityId()]);
    }

    /**
     * Return delete entity url
     */
    public function getDeleteUrl(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return $this->getUrl('giftregistry/index/delete', ['id' => $item->getEntityId()]);
    }

    /**
     * Retrieve item title
     */
    public function getEscapedTitle(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return (string) $this->escapeHtml((string) $item->getData('title'));
    }

    /**
     * Retrieve item formatted date
     */
    public function getFormattedDate(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        $createdAt = $item->getCreatedAt();
        if (!$createdAt) {
            return '';
        }
        try {
            return $this->formatDate($createdAt, Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);
        } catch (Exception) {
            return '';
        }
    }

    /**
     * Retrieve escaped item message
     */
    public function getEscapedMessage(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return (string) $this->escapeHtml((string) $item->getData('message'));
    }

    /**
     * Retrieve item active status
     */
    public function getIsActive(Enterprise_GiftRegistry_Model_Entity $item): int
    {
        return (int) $item->getData('is_active');
    }
}
