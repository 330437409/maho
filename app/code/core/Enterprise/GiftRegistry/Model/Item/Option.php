<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry item option model
 *
 * @method Enterprise_GiftRegistry_Model_Item_Option setCode(string $value)
 * @method string getCode()
 * @method Enterprise_GiftRegistry_Model_Item_Option setItemId(int $value)
 */
class Enterprise_GiftRegistry_Model_Item_Option extends Mage_Core_Model_Abstract implements Mage_Catalog_Model_Product_Configuration_Item_Option_Interface
{
    /**
     * Related gift registry item
     */
    protected ?Enterprise_GiftRegistry_Model_Item $_item = null;

    /**
     * Product related to option
     */
    protected ?Mage_Catalog_Model_Product $_product = null;

    /**
     * Internal constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/item_option');
    }

    /**
     * Checks if item option model has data changes
     */
    #[\Override]
    protected function _hasModelChanged(): bool
    {
        if (!$this->hasDataChanges()) {
            return false;
        }

        return $this->_getResource()->hasDataChanged($this);
    }

    /**
     * Set related gift registry item
     */
    public function setItem(Enterprise_GiftRegistry_Model_Item $item): static
    {
        $this->setItemId((int) $item->getId());
        $this->_item = $item;
        return $this;
    }

    /**
     * Retrieve related gift registry item
     */
    public function getItem(): ?Enterprise_GiftRegistry_Model_Item
    {
        return $this->_item;
    }

    /**
     * Set product related to option
     */
    public function setProduct(?Mage_Catalog_Model_Product $product): static
    {
        if (!empty($product) && $product->getId() !== null) {
            $this->setData('product_id', $product->getId());
            $this->_product = $product;
        }
        return $this;
    }

    /**
     * Retrieve product related to option
     */
    public function getProduct(): ?Mage_Catalog_Model_Product
    {
        return $this->_product;
    }

    /**
     * Get option value
     */
    #[\Override]
    public function getValue(): ?string
    {
        $value = $this->_getData('value');
        return $value === null ? null : (string) $value;
    }

    /**
     * Set option value
     */
    #[\Override]
    public function setValue(?string $value): static
    {
        return $this->setData('value', $value);
    }

    /**
     * Initialize item identifier before data save
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        if ($this->getItem()) {
            $this->setItemId((int) $this->getItem()->getId());
        }
        return parent::_beforeSave();
    }

    /**
     * Clone option object
     */
    public function __clone()
    {
        $this->setId(null);
        $this->_item = null;
    }
}
