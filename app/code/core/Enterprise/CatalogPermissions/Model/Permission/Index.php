<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Permission indexer model
 *
 * @method Enterprise_CatalogPermissions_Model_Resource_Permission_Index getResource()
 */
class Enterprise_CatalogPermissions_Model_Permission_Index extends Mage_Core_Model_Abstract
{
    /**
     * Reindex products permissions event type
     *
     * @deprecated after 1.12.0.2
     */
    public const string EVENT_TYPE_REINDEX_PRODUCTS = 'reindex_permissions';

    /**
     * Category entity for indexers
     */
    public const string ENTITY_CATEGORY = 'catalogpermissions_category';

    /**
     * Product entity for indexers
     *
     * @deprecated after 1.12.0.2
     */
    public const string ENTITY_PRODUCT = 'catalogpermissions_product';

    /**
     * Config entity for indexers
     *
     * @deprecated after 1.12.0.2
     */
    public const string ENTITY_CONFIG = 'catalogpermissions_config';

    /**
     * Disable visibility of the index
     */
    protected bool $_isVisible = false;

    /**
     * Initialize resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogpermissions/permission_index');
    }

    /**
     * Reindex category permissions
     */
    public function reindex(?string $categoryPath = null): static
    {
        $this->getResource()->reindex($categoryPath);
        return $this;
    }

    /**
     * Reindex products permissions
     *
     * @deprecated after 1.12.0.2
     *
     * @param array<int, int|string>|int|string|null $productIds
     */
    public function reindexProducts(array|int|string|null $productIds = null): static
    {
        $this->getResource()->reindexProducts($productIds);
        return $this;
    }

    /**
     * Reindex products permissions for standalone mode
     *
     * @deprecated after 1.12.0.2
     *
     * @param array<int, int|string>|int|string|null $productIds
     */
    public function reindexProductsStandalone(array|int|string|null $productIds = null): static
    {
        $this->getResource()->reindexProductsStandalone($productIds);
        return $this;
    }

    /**
     * Retrieve permission index for category or categories with specified customer group and website id
     *
     * @param int|array<int, int|string> $categoryId
     * @return array<int|string, mixed>
     */
    public function getIndexForCategory(int|array $categoryId, ?int $customerGroupId = null, ?int $websiteId = null): array
    {
        return $this->getResource()->getIndexForCategory($categoryId, $customerGroupId, $websiteId);
    }

    /**
     * Add index to category collection
     */
    public function addIndexToCategoryCollection(
        Mage_Catalog_Model_Resource_Category_Collection $collection,
        int $customerGroupId,
        int $websiteId,
    ): static {
        $this->getResource()->addIndexToCategoryCollection($collection, $customerGroupId, $websiteId);
        return $this;
    }

    /**
     * Apply price grant on price index select
     */
    public function applyPriceGrantToPriceIndex(Maho\DataObject $data, int $customerGroupId): static
    {
        // @phpstan-ignore method.deprecated
        $this->getResource()->applyPriceGrantToPriceIndex($data, $customerGroupId);
        return $this;
    }

    /**
     * Retrieve restricted category ids for customer group and website
     *
     * @return list<int|string>
     */
    public function getRestrictedCategoryIds(int $customerGroupId, int $websiteId): array
    {
        return $this->getResource()->getRestrictedCategoryIds($customerGroupId, $websiteId);
    }

    /**
     * Set collection limitation condition
     */
    public function setCollectionLimitationCondition(Maho\Data\Collection $collection): static
    {
        $this->getResource()->setCollectionLimitationCondition($collection);
        return $this;
    }

    /**
     * Add index select in product collection
     */
    public function addIndexToProductCollection(
        Mage_Catalog_Model_Resource_Product_Collection $collection,
        int $customerGroupId,
    ): static {
        $this->getResource()->addIndexToProductCollection($collection, $customerGroupId);
        return $this;
    }

    /**
     * Add permission index to product model
     */
    public function addIndexToProduct(Mage_Catalog_Model_Product $product, int $customerGroupId): static
    {
        $this->getResource()->addIndexToProduct($product, $customerGroupId);
        return $this;
    }

    /**
     * Get permission index for products
     *
     * @param int|array<int, int|string> $productId
     * @return array<int|string, mixed>
     */
    public function getIndexForProduct(int|array $productId, int $customerGroupId, int $storeId): array
    {
        return $this->getResource()->getIndexForProduct($productId, $customerGroupId, $storeId);
    }

    /**
     * Get name of the index
     */
    public function getName(): string
    {
        return Mage::helper('enterprise_catalogpermissions')->__('Catalog Permissions');
    }

    /**
     * Add index to product count select in product collection
     *
     * @deprecated after 1.12.0.2
     */
    public function addIndexToProductCount(
        Mage_Catalog_Model_Resource_Product_Collection $collection,
        int $customerGroupId,
    ): static {
        $this->getResource()->addIndexToProductCount($collection, $customerGroupId);
        return $this;
    }
}
