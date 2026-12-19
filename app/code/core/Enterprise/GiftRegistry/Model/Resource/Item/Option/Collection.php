<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry item option collection
 */
class Enterprise_GiftRegistry_Model_Resource_Item_Option_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * List of option ids grouped by item id
     *
     * @var array<int|string, list<int|string>>
     */
    protected array $_optionsByItem = [];

    /**
     * List of option ids grouped by product id
     *
     * @var array<int|string, list<int|string>>
     */
    protected array $_optionsByProduct = [];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/item_option');
    }

    /**
     * After load processing
     * Fills the lists of options grouped by item and product
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();

        foreach ($this as $option) {
            if (!$option instanceof Enterprise_GiftRegistry_Model_Item_Option) {
                continue;
            }
            $optionId = $option->getId();
            $itemId = $option->getData('item_id');
            $productId = $option->getData('product_id');
            $this->_optionsByItem[$itemId][] = $optionId;
            $this->_optionsByProduct[$productId][] = $optionId;
        }

        return $this;
    }

    /**
     * Apply gift registry item(s) filter to collection
     *
     * @param int|string|array<int|string, int|string>|Enterprise_GiftRegistry_Model_Item|null $item
     */
    public function addItemFilter(mixed $item): static
    {
        if (empty($item)) {
            $this->_totalRecords = 0;
            $this->_setIsLoaded(true);
        } elseif (is_array($item)) {
            $this->addFieldToFilter('item_id', ['in' => $item]);
        } elseif ($item instanceof Enterprise_GiftRegistry_Model_Item) {
            $this->addFieldToFilter('item_id', $item->getId());
        } else {
            $this->addFieldToFilter('item_id', $item);
        }

        return $this;
    }

    /**
     * Apply product(s) filter to collection
     *
     * @param int|string|array<int|string, int|string>|Mage_Catalog_Model_Product $product
     */
    public function addProductFilter(mixed $product): static
    {
        if (is_array($product)) {
            $this->addFieldToFilter('product_id', ['in' => $product]);
        } elseif ($product instanceof Mage_Catalog_Model_Product) {
            $this->addFieldToFilter('product_id', $product->getId());
        } elseif ((int) $product > 0) {
            $this->addFieldToFilter('product_id', (int) $product);
        } else {
            $this->_totalRecords = 0;
            $this->_setIsLoaded(true);
        }

        return $this;
    }

    /**
     * Retrieve the list of all product IDs
     *
     * @return list<int|string>
     */
    public function getProductIds(): array
    {
        $this->load();

        return array_keys($this->_optionsByProduct);
    }

    /**
     * Retrieve all options related to the specified gift registry item
     *
     * @return list<Enterprise_GiftRegistry_Model_Item_Option>
     */
    public function getOptionsByItem(mixed $item): array
    {
        if ($item instanceof Enterprise_GiftRegistry_Model_Item) {
            $itemId = $item->getId();
        } else {
            $itemId = $item;
        }

        $this->load();

        $options = [];
        if (isset($this->_optionsByItem[$itemId])) {
            foreach ($this->_optionsByItem[$itemId] as $optionId) {
                if (isset($this->_items[$optionId])
                    && $this->_items[$optionId] instanceof Enterprise_GiftRegistry_Model_Item_Option
                ) {
                    $options[] = $this->_items[$optionId];
                }
            }
        }

        return $options;
    }

    /**
     * Retrieve all options related to the specified product
     *
     * @return list<Enterprise_GiftRegistry_Model_Item_Option>
     */
    public function getOptionsByProduct(mixed $product): array
    {
        if ($product instanceof Mage_Catalog_Model_Product) {
            $productId = $product->getId();
        } else {
            $productId = $product;
        }

        $this->load();

        $options = [];
        if (isset($this->_optionsByProduct[$productId])) {
            foreach ($this->_optionsByProduct[$productId] as $optionId) {
                if (isset($this->_items[$optionId])
                    && $this->_items[$optionId] instanceof Enterprise_GiftRegistry_Model_Item_Option
                ) {
                    $options[] = $this->_items[$optionId];
                }
            }
        }

        return $options;
    }
}
