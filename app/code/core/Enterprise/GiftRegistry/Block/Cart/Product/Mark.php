<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Cart product gift registry mark block
 */
class Enterprise_GiftRegistry_Block_Cart_Product_Mark extends Mage_Core_Block_Template
{
    /**
     * Check whether module is available
     */
    public function getEnabled(): bool
    {
        return Mage::helper('enterprise_giftregistry')->isEnabled();
    }

    /**
     * Get current quote item from parent block
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $this->setData('item');
        $infoBlock = $this->getLayout()?->getBlock('additional.product.info');
        $item = $infoBlock?->getItem();

        if (is_object($item) && method_exists($item, 'getQuoteItem')) {
            $item = $item->getQuoteItem();
        }

        if (!$item instanceof Maho\DataObject || !$item->getGiftregistryItemId()) {
            return '';
        }

        $this->setItem($item);

        $entity = $this->getEntity();
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity || !$entity->getId()) {
            return '';
        }

        return parent::_toHtml();
    }

    /**
     * Get giftregistry params by quote item
     */
    public function setItem(Maho\DataObject $newItem): static
    {
        $current = $this->getItem();
        if ($current instanceof Maho\DataObject && $current->getId() == $newItem->getId()) {
            return $this;
        }

        if ($newItem->getGiftregistryItemId()) {
            $this->setData('item', $newItem);
            $entity = Mage::getModel('enterprise_giftregistry/entity');
            if ($entity instanceof Enterprise_GiftRegistry_Model_Entity) {
                $entity->loadByEntityItem((int) $newItem->getGiftregistryItemId());
            }
            $this->setEntity($entity);
        }

        return $this;
    }

    /**
     * Return current giftregistry title
     */
    public function getGiftregistryTitle(): string
    {
        $entity = $this->getEntity();
        return $entity instanceof Enterprise_GiftRegistry_Model_Entity
            ? (string) $this->escapeHtml((string) $entity->getTitle())
            : '';
    }

    /**
     * Return current giftregistry view url
     */
    public function getGiftregistryUrl(): string
    {
        $entity = $this->getEntity();
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            return '';
        }
        return $this->getUrl('giftregistry/view/index', ['id' => $entity->getUrlKey()]);
    }
}
