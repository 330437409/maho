<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * GiftRegistry entity item collection
 */
class Enterprise_GiftRegistry_Model_Resource_Item_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * List of product IDs
     * Contains IDs of products related to items and their options
     *
     * @var array<int, int|string>
     */
    protected array $_productIds = [];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/item');
    }

    /**
     * Add gift registry filter to collection
     */
    public function addRegistryFilter(int|string|null $entityId): static
    {
        if ($entityId === null || $entityId === '') {
            $this->getSelect()->where('1 = 0');
            return $this;
        }
        $this->getSelect()
            ->join(
                ['e' => $this->getTable('enterprise_giftregistry/entity')],
                'e.entity_id = main_table.entity_id',
                'website_id',
            )
            ->where('main_table.entity_id = ?', (int) $entityId);

        return $this;
    }

    /**
     * Add product filter to collection
     */
    public function addProductFilter(int $productId): static
    {
        if ($productId > 0) {
            $this->addFieldToFilter('product_id', $productId);
        }
        return $this;
    }

    /**
     * Add website filter to collection
     */
    public function addWebsiteFilter(): static
    {
        $this->getSelect()->join(
            ['cpw' => $this->getTable('catalog/product_website')],
            'cpw.product_id = main_table.product_id AND cpw.website_id = e.website_id',
            [],
        );
        return $this;
    }

    /**
     * Add item filter to collection
     *
     * @param int|string|array<int|string, int|string> $itemId
     */
    public function addItemFilter(int|string|array $itemId): static
    {
        if (is_array($itemId)) {
            $this->addFieldToFilter('item_id', ['in' => $itemId]);
        } elseif ((int) $itemId > 0) {
            $this->addFieldToFilter('item_id', (int) $itemId);
        }
        return $this;
    }

    /**
     * After load processing
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        // Assign options and products
        $this->_assignOptions();
        $this->_assignProducts();
        $this->resetItemsDataChanged();

        return $this;
    }

    /**
     * Assign options to items
     */
    protected function _assignOptions(): static
    {
        $itemIds = array_keys($this->_items);
        $optionModel = Mage::getModel('enterprise_giftregistry/item_option');
        if (!$optionModel instanceof Enterprise_GiftRegistry_Model_Item_Option) {
            return $this;
        }
        $optionCollection = $optionModel->getCollection();
        if (!$optionCollection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Option_Collection) {
            return $this;
        }
        $optionCollection->addItemFilter($itemIds);
        foreach ($this as $item) {
            if ($item instanceof Enterprise_GiftRegistry_Model_Item) {
                $item->setOptions($optionCollection->getOptionsByItem($item));
            }
        }
        $productIds = $optionCollection->getProductIds();
        $this->_productIds = array_merge($this->_productIds, $productIds);

        return $this;
    }

    /**
     * Assign products to items and their options
     */
    protected function _assignProducts(): static
    {
        $productIds = [];
        foreach ($this as $item) {
            if ($item instanceof Enterprise_GiftRegistry_Model_Item) {
                $productIds[] = $item->getProductId();
            }
        }
        $this->_productIds = array_merge($this->_productIds, $productIds);

        $productModel = Mage::getModel('catalog/product');
        if (!$productModel instanceof Mage_Catalog_Model_Product) {
            return $this;
        }
        $productCollection = $productModel->getCollection()
            ->setStoreId((int) Mage::app()->getStore()->getId())
            ->addIdFilter($this->_productIds)
            ->addAttributeToSelect(Mage::getSingleton('sales/quote_config')->getProductAttributes())
            ->addStoreFilter()
            ->addUrlRewrite()
            ->addOptionsToResult();

        foreach ($this as $item) {
            if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
                continue;
            }
            $product = $productCollection->getItemById($item->getProductId());
            if ($product instanceof Mage_Catalog_Model_Product) {
                $product->setCustomOptions([]);
                foreach ($item->getOptions() as $option) {
                    $optionProduct = $productCollection->getItemById((int) $option->getData('product_id'));
                    if ($optionProduct instanceof Mage_Catalog_Model_Product) {
                        $option->setProduct($optionProduct);
                    }
                }
                $item->setProduct($product);
                $item->setProductName($product->getName());
                $item->setProductSku($product->getSku());
                $item->setProductPrice($product->getPrice());
            } else {
                $item->isDeleted(true);
            }
        }
        return $this;
    }

    /**
     * Update items custom price (Depends on custom options)
     */
    public function updateItemAttributes(): static
    {
        foreach ($this->getItems() as $item) {
            if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
                continue;
            }
            $product = $item->getProduct();
            if (!$product instanceof Mage_Catalog_Model_Product) {
                continue;
            }
            $product->setSkipCheckRequiredOption(true);
            $store = $product->getStore();
            if ($store instanceof Mage_Core_Model_Store) {
                $store->setWebsiteId((int) $item->getData('website_id'));
            }
            $product->setCustomOptions($item->getOptionsByCode());
            $item->setPrice($product->getFinalPrice());
            $simpleOption = $product->getCustomOption('simple_product');
            if ($simpleOption) {
                $simpleProduct = $simpleOption->getProduct();
                if ($simpleProduct instanceof Mage_Catalog_Model_Product) {
                    $item->setSku($simpleProduct->getSku());
                }
            } else {
                $item->setSku($product->getSku());
            }
        }
        return $this;
    }
}
