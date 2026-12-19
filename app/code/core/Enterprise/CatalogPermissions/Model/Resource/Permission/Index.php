<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Permission indexer resource
 */
class Enterprise_CatalogPermissions_Model_Resource_Permission_Index extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Catalog permissions config path prefix
     */
    public const string XML_PATH_GRANT_BASE = 'catalog/enterprise_catalogpermissions/';

    /**
     * Store ids
     *
     * @var list<int>
     */
    protected array $_storeIds = [];

    /**
     * Data for insert
     *
     * @var array<string, list<array<string, mixed>>>
     */
    protected array $_insertData = [];

    /**
     * Table fields for insert
     *
     * @var array<string, list<string>>
     */
    protected array $_tableFields = [];

    /**
     * Permission cache
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    protected array $_permissionCache = [];

    /**
     * Inheritance of grant appling in categories tree
     *
     * @var array<string, string>
     */
    protected array $_grantsInheritance = [
        'grant_catalog_category_view' => 'deny',
        'grant_catalog_product_price' => 'allow',
        'grant_checkout_items' => 'allow',
    ];

    /**
     * Initialize resource
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogpermissions/permission_index', 'category_id');
    }

    /**
     * Reindex category permissions
     */
    public function reindex(?string $categoryPath = null): static
    {
        $readAdapter = $this->_getReadAdapter();
        $writeAdapter = $this->_getWriteAdapter();

        $select = $readAdapter->select()
            ->from($this->getTable('catalog/category'), ['entity_id', 'path']);
        if ($categoryPath !== null) {
            $select->where('path LIKE ?', $categoryPath . '/%')
                ->orWhere('entity_id IN(?)', explode('/', $categoryPath));
        }
        $select->order('level ASC');

        $categoryPath = $readAdapter->fetchPairs($select);
        $categoryIds = array_keys($categoryPath);

        $select = $readAdapter->select()
            ->from(['permission' => $this->getTable('enterprise_catalogpermissions/permission')], [
                'category_id',
                'website_id',
                'customer_group_id',
                'grant_catalog_category_view',
                'grant_catalog_product_price',
                'grant_checkout_items',
            ])
            ->where('permission.category_id IN (?)', $categoryIds);

        $websiteModel = Mage::getModel('core/website');
        $websiteIds = $websiteModel instanceof Mage_Core_Model_Website
            ? $websiteModel->getCollection()
                ->addFieldToFilter('website_id', ['neq' => 0])
                ->getAllIds()
            : [];

        $groupModel = Mage::getModel('customer/group');
        $customerGroupIds = $groupModel instanceof Mage_Customer_Model_Group
            ? $groupModel->getCollection()->getAllIds()
            : [];

        $notEmptyWhere = [];

        foreach (array_keys($this->_grantsInheritance) as $grant) {
            $notEmptyWhere[] = $readAdapter->quoteInto(
                'permission.' . $grant . ' != ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            );
        }

        $select->where('(' . implode(' OR ', $notEmptyWhere) . ')');
        $select->order(['category_id', 'website_id', 'customer_group_id']);

        $permissions = $readAdapter->fetchAll($select);

        // Delete old index
        if (!empty($categoryIds)) {
            $writeAdapter->delete(
                $this->getMainTable(),
                ['category_id IN (?)' => $categoryIds],
            );
        }

        $this->_permissionCache = [];

        foreach ($permissions as $permission) {
            $currentWebsiteIds = $permission['website_id'] === null
                ? $websiteIds
                : [$permission['website_id']];

            $currentCustomerGroupIds = $permission['customer_group_id'] === null
                ? $customerGroupIds
                : [$permission['customer_group_id']];

            $path = (string) $categoryPath[(int) $permission['category_id']];
            foreach ($currentWebsiteIds as $websiteId) {
                foreach ($currentCustomerGroupIds as $customerGroupId) {
                    $permission['website_id'] = $websiteId;
                    $permission['customer_group_id'] = $customerGroupId;
                    $this->_permissionCache[$path][$websiteId . '_' . $customerGroupId] = $permission;
                }
            }
        }

        $fields = [
            'category_id',
            'website_id',
            'customer_group_id',
            'grant_catalog_category_view',
            'grant_catalog_product_price',
            'grant_checkout_items',
        ];

        $this->_beginInsert('permission_index', $fields);

        $permissionDeny = Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
        foreach ($categoryPath as $categoryId => $path) {
            $path = (string) $path;
            $this->_inheritCategoryPermission($path);
            if (isset($this->_permissionCache[$path])) {
                foreach ($this->_permissionCache[$path] as $permission) {
                    if ($permission['grant_catalog_category_view'] == $permissionDeny) {
                        $permission['grant_catalog_product_price'] = $permissionDeny;
                    }
                    if ($permission['grant_catalog_product_price'] == $permissionDeny) {
                        $permission['grant_checkout_items'] = $permissionDeny;
                    }
                    $this->_insert('permission_index', [
                        'category_id' => $categoryId,
                        'website_id' => $permission['website_id'],
                        'customer_group_id' => $permission['customer_group_id'],
                        'grant_catalog_category_view' => $permission['grant_catalog_category_view'],
                        'grant_catalog_product_price' => $permission['grant_catalog_product_price'],
                        'grant_checkout_items' => $permission['grant_checkout_items'],
                    ]);
                }
            }
        }

        $this->_commitInsert('permission_index');

        return $this;
    }

    /**
     * Inherit category permission from it's parent
     */
    protected function _inheritCategoryPermission(string $path): static
    {
        if (str_contains($path, '/')) {
            $parentPath = substr($path, 0, (int) strrpos($path, '/'));
        } else {
            $parentPath = '';
        }

        $permissionParent = Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT;
        if (isset($this->_permissionCache[$path])) {
            foreach (array_keys($this->_permissionCache[$path]) as $uniqKey) {
                if (isset($this->_permissionCache[$parentPath][$uniqKey])) {
                    foreach (array_keys($this->_grantsInheritance) as $grant) {
                        $value = $this->_permissionCache[$parentPath][$uniqKey][$grant];

                        if ($this->_permissionCache[$path][$uniqKey][$grant] == $permissionParent) {
                            $this->_permissionCache[$path][$uniqKey][$grant] = $value;
                        }
                    }
                }
            }
            if (isset($this->_permissionCache[$parentPath])) {
                foreach (array_keys($this->_permissionCache[$parentPath]) as $uniqKey) {
                    $this->_permissionCache[$path][$uniqKey] ??= $this->_permissionCache[$parentPath][$uniqKey];
                }
            }
        } elseif (isset($this->_permissionCache[$parentPath])) {
            $this->_permissionCache[$path] = $this->_permissionCache[$parentPath];
        }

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
        $adapter = $this->_getReadAdapter();
        if (!is_array($categoryId)) {
            $categoryId = [$categoryId];
        }

        $select = $adapter->select()
            ->from($this->getMainTable())
            ->where('category_id IN(?)', $categoryId);

        if ($customerGroupId !== null) {
            $select->where('customer_group_id = ?', $customerGroupId);
        }
        if ($websiteId !== null) {
            $select->where('website_id = ?', $websiteId);
        }

        return ($customerGroupId !== null && $websiteId !== null)
            ? $adapter->fetchAssoc($select)
            : $adapter->fetchAll($select);
    }

    /**
     * Retrieve restricted category ids for customer group and website
     *
     * @return list<mixed>
     */
    public function getRestrictedCategoryIds(int $customerGroupId, int $websiteId): array
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), 'category_id')
            ->where('grant_catalog_category_view = :grant_catalog_category_view');
        $bind = [];
        $select->where('customer_group_id = :customer_group_id');
        $bind[':customer_group_id'] = $customerGroupId;
        $select->where('website_id = :website_id');
        $bind[':website_id'] = $websiteId;
        $helper = Mage::helper('enterprise_catalogpermissions');
        if (!$helper->isAllowedCategoryView()) {
            $bind[':grant_catalog_category_view'] = Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW;
        } else {
            $bind[':grant_catalog_category_view'] = Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
        }

        $restrictedCatIds = $adapter->fetchCol($select, $bind);

        $select = $adapter->select()
            ->from($this->getTable('catalog/category'), 'entity_id');

        if (!empty($restrictedCatIds) && !$helper->isAllowedCategoryView()) {
            $select->where('entity_id NOT IN(?)', $restrictedCatIds);
        } elseif (!empty($restrictedCatIds) && $helper->isAllowedCategoryView()) {
            $select->where('entity_id IN(?)', $restrictedCatIds);
        } elseif ($helper->isAllowedCategoryView()) {
            $select->where('1 = 0'); // category view allowed for all
        }

        return $adapter->fetchCol($select);
    }

    /**
     * Apply price grant on price index select
     *
     * @deprecated after 1.12.0.2
     */
    public function applyPriceGrantToPriceIndex(Maho\DataObject $data, int $customerGroupId): static
    {
        return $this;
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
        return $this;
    }

    /**
     * Add index to category collection
     */
    public function addIndexToCategoryCollection(
        Mage_Catalog_Model_Resource_Category_Collection $collection,
        int $customerGroupId,
        int $websiteId,
    ): static {
        $adapter = $this->_getReadAdapter();
        $select = $collection->getSelect();
        if ($select === null) {
            return $this;
        }

        $tableAlias = 'e';

        $select->joinLeft(
            ['perm' => $this->getTable('permission_index')],
            'perm.category_id = ' . $tableAlias . '.entity_id'
            . ' AND ' . $adapter->quoteInto('perm.website_id = ?', $websiteId)
            . ' AND ' . $adapter->quoteInto('perm.customer_group_id = ?', $customerGroupId),
            [],
        );

        $helper = Mage::helper('enterprise_catalogpermissions');
        if (!$helper->isAllowedCategoryView()) {
            $select->where(
                'perm.grant_catalog_category_view = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW,
            );
        } else {
            $select->where(
                'perm.grant_catalog_category_view != ? OR perm.grant_catalog_category_view IS NULL',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY,
            );
        }

        return $this;
    }

    /**
     * Set flag for disable root category filter
     */
    public function setCollectionLimitationCondition(Maho\Data\Collection $collection): static
    {
        $collection->setFlag('disable_root_category_filter', true);
        return $this;
    }

    /**
     * Add index select in product collection
     */
    public function addIndexToProductCollection(
        Mage_Catalog_Model_Resource_Product_Collection $collection,
        int $customerGroupId,
    ): static {
        $select = $collection->getSelect();
        if ($select === null) {
            return $this;
        }

        $parts = $select->getPart(Maho\Db\Select::FROM);
        if (is_array($parts) && isset($parts['perm'])) {
            return $this;
        }

        if ($collection->getFlag('disable_root_category_filter')) {
            $permColumns = $this->_getPermColumns();
        } else {
            $permColumns = [
                'grant_catalog_category_view',
                'grant_catalog_product_price',
                'grant_checkout_items',
            ];
        }

        $select->joinLeft(
            ['perm' => $this->getTable('permission_index')],
            'perm.category_id=cat_index.category_id'
            . ' AND perm.customer_group_id= ' . $customerGroupId
            . ' AND perm.website_id=' . (int) Mage::app()->getStore()->getWebsiteId(),
            $permColumns,
        );

        $helper = Mage::helper('enterprise_catalogpermissions');
        if (!$helper->isAllowedCategoryView()) {
            $select->where(
                'perm.grant_catalog_category_view = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW,
            );
        } else {
            $select->where(
                'perm.grant_catalog_category_view != ? OR perm.grant_catalog_category_view IS NULL',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY,
            );
        }

        $select->where('cat_index.store_id=' . $collection->getStoreId());

        if ($collection->getFlag('disable_root_category_filter')) {
            $select->where('cat_index.is_parent=1');
            $select->group('cat_index.product_id');
        }

        if ($this->_isLinkCollection($collection)) {
            $select->where(
                'perm.grant_catalog_product_price!='
                . Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY
                . ' OR perm.grant_catalog_product_price IS NULL',
            )->where(
                'perm.grant_checkout_items!='
                . Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY
                . ' OR perm.grant_checkout_items IS NULL',
            );
        }

        return $this;
    }

    /**
     * Get permissions columns
     *
     * @return array<string, Maho\Db\Expr>
     */
    protected function _getPermColumns(): array
    {
        $helper = Mage::helper('enterprise_catalogpermissions');
        $grantView = $helper->isAllowedCategoryView()
            ? Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW
            : Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
        $grantPrice = $helper->isAllowedProductPrice()
            ? Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW
            : Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
        $grantCheckout = $helper->isAllowedCheckoutItems()
            ? Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW
            : Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;

        $adapter = $this->_getWriteAdapter();

        return [
            'grant_catalog_category_view' => $adapter->getCheckSql(
                'MAX(grant_catalog_category_view) IS NULL',
                $adapter->quoteInto('?', $grantView),
                'MAX(grant_catalog_category_view)',
            ),
            'grant_catalog_product_price' => $adapter->getCheckSql(
                'MAX(grant_catalog_product_price) IS NULL',
                $adapter->quoteInto('?', $grantPrice),
                'MAX(grant_catalog_product_price)',
            ),
            'grant_checkout_items' => $adapter->getCheckSql(
                'MAX(grant_checkout_items) IS NULL',
                $adapter->quoteInto('?', $grantCheckout),
                'MAX(grant_checkout_items)',
            ),
        ];
    }

    /**
     * Check if its linked collection
     */
    protected function _isLinkCollection(Maho\Data\Collection $collection): bool
    {
        return method_exists($collection, 'getLinkModel') || (bool) $collection->getFlag('is_link_collection');
    }

    /**
     * Add permission index to product model
     */
    public function addIndexToProduct(Mage_Catalog_Model_Product $product, int $customerGroupId): static
    {
        $adapter = $this->_getReadAdapter();

        $select = $adapter->select()
            ->from(['cat_index' => $this->getTable('catalog/category_product_index')], [])
            ->joinLeft(
                ['perm' => $this->getTable('permission_index')],
                'perm.category_id=cat_index.category_id'
                . ' AND perm.customer_group_id=:customer_group_id'
                . ' AND perm.website_id=:website_id',
                $this->_getPermColumns(),
            )
            ->where('product_id = :product_id')
            ->where('customer_group_id = :customer_group_id OR customer_group_id IS NULL')
            ->where('store_id = :store_id')
            ->group('cat_index.product_id');

        $bind = [
            ':product_id' => $product->getId(),
            ':customer_group_id' => $customerGroupId,
            ':store_id' => $product->getStoreId(),
            ':website_id' => Mage::app()->getStore($product->getStoreId())->getWebsiteId(),
        ];

        $category = $product->getCategory();
        if ($category instanceof Mage_Catalog_Model_Category) {
            $select->where('perm.category_id = :category_id');
            $bind[':category_id'] = $category->getId();
        }

        $permission = $adapter->fetchRow($select, $bind);

        if ($permission) {
            $product->addData($permission);
        }
        return $this;
    }

    /**
     * Get permission index for products
     *
     * @param int|array<int, int|string> $productId
     * @return array<int|string, array<string, mixed>>
     */
    public function getIndexForProduct(int|array $productId, int $customerGroupId, int $storeId): array
    {
        $adapter = $this->_getReadAdapter();
        if (!is_array($productId)) {
            $productId = [$productId];
        }

        $select = $adapter->select()
            ->from(
                ['cat_index' => $this->getTable('catalog/category_product_index')],
                ['cat_index.product_id'],
            )
            ->joinLeft(
                ['perm' => $this->getTable('permission_index')],
                'perm.category_id=cat_index.category_id'
                . ' AND perm.customer_group_id=:customer_group_id'
                . ' AND perm.website_id=:website_id',
                $this->_getPermColumns(),
            )
            ->where('product_id IN(?)', $productId)
            ->where('customer_group_id = :customer_group_id OR customer_group_id IS NULL')
            ->where('store_id = :store_id')
            ->group('cat_index.product_id');

        $bind = [
            ':customer_group_id' => $customerGroupId,
            ':store_id' => $storeId,
            ':website_id' => Mage::app()->getStore($storeId)->getWebsiteId(),
        ];

        return $adapter->fetchAssoc($select, $bind);
    }

    /**
     * Prepare base information for data insert
     *
     * @param list<string> $fields
     */
    protected function _beginInsert(string $table, array $fields): static
    {
        $this->_tableFields[$table] = $fields;
        return $this;
    }

    /**
     * Put data into table
     */
    protected function _commitInsert(string $table, bool $forced = true): static
    {
        $writeAdapter = $this->_getWriteAdapter();
        if (isset($this->_insertData[$table]) && count($this->_insertData[$table])
            && ($forced || count($this->_insertData[$table]) >= 100)
        ) {
            $writeAdapter->insertMultiple($this->getTable($table), $this->_insertData[$table]);

            $this->_insertData[$table] = [];
        }
        return $this;
    }

    /**
     * Insert data to table
     *
     * @param array<string, mixed> $data
     */
    protected function _insert(string $table, array $data): static
    {
        $this->_insertData[$table] ??= [];
        $this->_insertData[$table][] = $data;
        $this->_commitInsert($table, false);
        return $this;
    }

    /**
     * Reindex all
     */
    public function reindexAll(): static
    {
        $this->beginTransaction();
        try {
            $this->reindex();
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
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
        $readAdapter = $this->_getReadAdapter();
        $writeAdapter = $this->_getWriteAdapter();
        /** @var Mage_Catalog_Model_Resource_Eav_Attribute|false $isActive */
        $isActive = Mage::getSingleton('eav/config')->getAttribute('catalog_category', 'is_active');
        if (!$isActive instanceof Mage_Catalog_Model_Resource_Eav_Attribute) {
            return $this;
        }

        $selectCategory = $readAdapter->select()
            ->from(
                ['category_product_index' => $this->getTable('catalog/category_product_index')],
                ['product_id', 'store_id'],
            );

        $backendTable = $isActive->getBackend()->getTable();
        if ($backendTable === null) {
            return $this;
        }

        if ($isActive->isScopeGlobal()) {
            $selectCategory
                ->joinLeft(
                    ['category_is_active' => $backendTable],
                    'category_product_index.category_id = category_is_active.entity_id'
                    . ' AND category_is_active.store_id = 0'
                    . $readAdapter->quoteInto(
                        ' AND category_is_active.attribute_id = ?',
                        $isActive->getAttributeId(),
                    ),
                    [],
                )
                ->where('category_is_active.value = 1');
        } else {
            $whereExpr = $readAdapter->getCheckSql(
                'category_is_active.value_id > 0',
                'category_is_active.value',
                'category_is_active_default.value',
            );

            $selectCategory
                ->joinLeft(
                    ['category_is_active' => $backendTable],
                    'category_product_index.category_id = category_is_active.entity_id'
                    . ' AND category_is_active.store_id = category_product_index.store_id'
                    . $readAdapter->quoteInto(
                        ' AND category_is_active.attribute_id = ?',
                        $isActive->getAttributeId(),
                    ),
                    [],
                )
                ->joinLeft(
                    ['category_is_active_default' => $backendTable],
                    'category_product_index.category_id = category_is_active_default.entity_id'
                    . ' AND category_is_active_default.store_id = 0'
                    . ' AND ' . $readAdapter->quoteInto(
                        'category_is_active_default.attribute_id=?',
                        $isActive->getAttributeId(),
                    ),
                    [],
                )
                ->where("{$whereExpr} = 1");
        }

        $exprCatalogCategoryView = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index.grant_catalog_category_view = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index.grant_catalog_category_view',
        );

        $exprCatalogProductPrice = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index.grant_catalog_product_price = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index.grant_catalog_product_price',
        );

        $exprCheckoutItems = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index.grant_checkout_items = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index.grant_checkout_items',
        );

        $selectCategory
            ->join(
                ['store' => $this->getTable('core/store')],
                'category_product_index.store_id = store.store_id',
                [],
            )
            ->group([
                'category_product_index.store_id',
                'category_product_index.product_id',
                'permission_index.customer_group_id',
            ])
            ->columns('category_id', 'category_product_index')
            ->join(
                ['permission_index' => $this->getTable('permission_index')],
                'category_product_index.category_id = permission_index.category_id'
                . ' AND store.website_id = permission_index.website_id',
                [
                    'customer_group_id',
                    'grant_catalog_category_view' => 'MAX(' . $exprCatalogCategoryView . ')',
                    'grant_catalog_product_price' => 'MAX(' . $exprCatalogProductPrice . ')',
                    'grant_checkout_items' => 'MAX(' . $exprCheckoutItems . ')',
                ],
            )
            ->group('category_product_index.category_id')
            ->where('category_product_index.is_parent = ?', 1);

        $exprCatalogCategoryView = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index_product.grant_catalog_category_view = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index_product.grant_catalog_category_view',
        );

        $exprCatalogProductPrice = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index_product.grant_catalog_product_price = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index_product.grant_catalog_product_price',
        );

        $exprCheckoutItems = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index_product.grant_checkout_items = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index_product.grant_checkout_items',
        );

        $selectAnchorCategory = $readAdapter->select();
        $selectAnchorCategory
            ->from(
                ['permission_index_product' => $this->getTable('permission_index_product')],
                ['product_id', 'store_id'],
            )
            ->join(
                ['category_product_index' => $this->getTable('catalog/category_product_index')],
                'permission_index_product.product_id = category_product_index.product_id',
                ['category_id'],
            )
            ->join(
                ['category' => $this->getTable('catalog/category')],
                'category.entity_id = category_product_index.category_id',
                [],
            )
            ->join(
                ['category_child' => $this->getTable('catalog/category')],
                $readAdapter->quoteIdentifier('category_child.path') . ' LIKE '
                . $readAdapter->getConcatSql([
                    $readAdapter->quoteIdentifier('category.path'),
                    $readAdapter->quote('/%'),
                ])
                . ' AND category_child.entity_id = permission_index_product.category_id',
                [],
            )
            ->columns(
                [
                    'customer_group_id',
                    'grant_catalog_category_view' => 'MAX(' . $exprCatalogCategoryView . ')',
                    'grant_catalog_product_price' => 'MAX(' . $exprCatalogProductPrice . ')',
                    'grant_checkout_items' => 'MAX(' . $exprCheckoutItems . ')',
                ],
                'permission_index_product',
            )
            ->group([
                'permission_index_product.store_id',
                'permission_index_product.product_id',
                'permission_index_product.customer_group_id',
                'category_product_index.category_id',
            ])
            ->where('category_product_index.is_parent = 0');

        if ($productIds !== null && !empty($productIds)) {
            if (!is_array($productIds)) {
                $productIds = [$productIds];
            }
            $selectCategory->where('category_product_index.product_id IN(?)', $productIds);
            $selectAnchorCategory->where('permission_index_product.product_id IN(?)', $productIds);
            $condition = ['product_id IN (?)' => $productIds];
        } else {
            $condition = '';
        }

        $fields = [
            'product_id',
            'store_id',
            'category_id',
            'customer_group_id',
            'grant_catalog_category_view',
            'grant_catalog_product_price',
            'grant_checkout_items',
        ];

        $writeAdapter->delete($this->getTable('permission_index_product'), $condition);
        $writeAdapter->query(
            $selectCategory->insertFromSelect($this->getTable('permission_index_product'), $fields),
        );
        $writeAdapter->query(
            $selectAnchorCategory->insertFromSelect($this->getTable('permission_index_product'), $fields),
        );

        $this->reindexProductsStandalone($productIds);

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
        $readAdapter = $this->_getReadAdapter();
        $writeAdapter = $this->_getWriteAdapter();
        $selectConfig = $readAdapter->select();

        //columns expression
        $colCtlgCtgrView = $this->_getConfigGrantDbExpr('grant_catalog_category_view', 'permission_index_product');
        $colCtlgPrdctPrc = $this->_getConfigGrantDbExpr('grant_catalog_product_price', 'permission_index_product');
        $colChcktItms = $this->_getConfigGrantDbExpr('grant_checkout_items', 'permission_index_product');

        // Config depend index select
        $selectConfig
            ->from(
                ['category_product_index' => $this->getTable('catalog/category_product_index')],
                [],
            )
            ->join(
                ['permission_index_product' => $this->getTable('permission_index_product')],
                'permission_index_product.product_id = category_product_index.product_id'
                . ' AND permission_index_product.store_id = category_product_index.store_id'
                . ' AND permission_index_product.is_config = 0',
                ['product_id', 'store_id'],
            )
            ->joinLeft(
                ['permission_idx_product_exists' => $this->getTable('permission_index_product')],
                'permission_idx_product_exists.product_id = permission_index_product.product_id'
                . ' AND permission_idx_product_exists.store_id = permission_index_product.store_id'
                . ' AND permission_idx_product_exists.customer_group_id=permission_index_product.customer_group_id'
                . ' AND permission_idx_product_exists.category_id = category_product_index.category_id',
                [],
            )
            ->columns('category_id')
            ->columns(
                [
                    'customer_group_id',
                    'grant_catalog_category_view' => $colCtlgCtgrView,
                    'grant_catalog_product_price' => $colCtlgPrdctPrc,
                    'grant_checkout_items' => $colChcktItms,
                    'is_config' => new Maho\Db\Expr('1'),
                ],
                'permission_index_product',
            )
            ->group([
                'category_product_index.category_id',
                'permission_index_product.product_id',
                'permission_index_product.store_id',
                'permission_index_product.customer_group_id',
            ])
            ->where('permission_idx_product_exists.category_id IS NULL');

        $exprCatalogCategoryView = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index_product.grant_catalog_category_view = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index_product.grant_catalog_category_view',
        );

        $exprCatalogProductPrice = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index_product.grant_catalog_product_price = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index_product.grant_catalog_product_price',
        );

        $exprCheckoutItems = $readAdapter->getCheckSql(
            $readAdapter->quoteInto(
                'permission_index_product.grant_checkout_items = ?',
                Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT,
            ),
            'NULL',
            'permission_index_product.grant_checkout_items',
        );

        // Select for standalone product index
        $selectStandalone = $readAdapter->select();
        $selectStandalone
            ->from(
                ['permission_index_product' => $this->getTable('permission_index_product')],
                ['product_id', 'store_id'],
            )
            ->columns(
                [
                    'category_id' => new Maho\Db\Expr('NULL'),
                    'customer_group_id',
                    'grant_catalog_category_view' => 'MAX(' . $exprCatalogCategoryView . ')',
                    'grant_catalog_product_price' => 'MAX(' . $exprCatalogProductPrice . ')',
                    'grant_checkout_items' => 'MAX(' . $exprCheckoutItems . ')',
                    'is_config' => new Maho\Db\Expr('1'),
                ],
                'permission_index_product',
            )
            ->group([
                'permission_index_product.store_id',
                'permission_index_product.product_id',
                'permission_index_product.customer_group_id',
            ]);

        $condition = ['is_config = 1'];

        if ($productIds !== null && !empty($productIds)) {
            if (!is_array($productIds)) {
                $productIds = [$productIds];
            }
            $selectConfig->where('category_product_index.product_id IN(?)', $productIds);
            $selectStandalone->where('permission_index_product.product_id IN(?)', $productIds);
            $condition['product_id IN (?)'] = $productIds;
        }

        $fields = [
            'product_id',
            'store_id',
            'category_id',
            'customer_group_id',
            'grant_catalog_category_view',
            'grant_catalog_product_price',
            'grant_checkout_items',
            'is_config',
        ];

        $writeAdapter->delete($this->getTable('permission_index_product'), $condition);
        $writeAdapter->query(
            $selectConfig->insertFromSelect($this->getTable('permission_index_product'), $fields),
        );
        $writeAdapter->query(
            $selectStandalone->insertFromSelect($this->getTable('permission_index_product'), $fields),
        );
        // Fix inherited permissions
        $deny = (int) Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;

        $data = [
            'grant_catalog_product_price' => $readAdapter->getCheckSql(
                $readAdapter->quoteInto('grant_catalog_category_view = ?', $deny),
                (string) $deny,
                'grant_catalog_product_price',
            ),
            'grant_checkout_items' => $readAdapter->getCheckSql(
                $readAdapter->quoteInto('grant_catalog_category_view = ?', $deny)
                . ' OR ' . $readAdapter->quoteInto('grant_catalog_product_price = ?', $deny),
                (string) $deny,
                'grant_checkout_items',
            ),
        ];
        $writeAdapter->update($this->getTable('permission_index_product'), $data, $condition);

        return $this;
    }

    /**
     * Generates CASE ... WHEN .... THEN expression for grant depends on config
     */
    protected function _getConfigGrantDbExpr(string $grant, string $tableAlias): Maho\Db\Expr
    {
        $result = new Maho\Db\Expr('0');
        $conditions = [];
        $readAdapter = $this->_getReadAdapter();

        foreach ($this->_getStoreIds() as $storeId) {
            $config = Mage::getStoreConfig(self::XML_PATH_GRANT_BASE . $grant);

            if ((int) $config === 2) {
                $groups = explode(',', trim((string) Mage::getStoreConfig(
                    self::XML_PATH_GRANT_BASE . $grant . '_groups',
                )));

                foreach ($groups as $groupId) {
                    if (is_numeric($groupId)) {
                        // Case per customer group
                        $condition = $readAdapter->quoteInto($tableAlias . '.store_id = ?', $storeId)
                            . ' AND ' . $readAdapter->quoteInto($tableAlias . '.customer_group_id = ?', (int) $groupId);
                        $conditions[$condition] = Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW;
                    }
                }

                $condition = $readAdapter->quoteInto($tableAlias . '.store_id = ?', $storeId);
                $conditions[$condition] = Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
            } else {
                $condition = $readAdapter->quoteInto($tableAlias . '.store_id = ?', $storeId);
                $conditions[$condition] = $config
                    ? Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW
                    : Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
            }
        }

        if (!empty($conditions)) {
            $expr = 'CASE ';
            foreach ($conditions as $condition => $value) {
                $expr .= ' WHEN ' . $condition . ' THEN ' . $readAdapter->quote($value);
            }
            $expr .= ' END';
            $result = new Maho\Db\Expr($expr);
        }

        return $result;
    }

    /**
     * Retrieve store ids
     *
     * @return list<int>
     */
    protected function _getStoreIds(): array
    {
        if (empty($this->_storeIds)) {
            $this->_storeIds = [];
            $stores = Mage::app()->getConfig()->getNode('stores');
            if ($stores instanceof Maho\Simplexml\Element) {
                foreach ($stores->children() as $store) {
                    $storeId = (int) $store->descend('system/store/id');
                    if ($storeId) {
                        $this->_storeIds[] = $storeId;
                    }
                }
            }
        }

        return $this->_storeIds;
    }
}
