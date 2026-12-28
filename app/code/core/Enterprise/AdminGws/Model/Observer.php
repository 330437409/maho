<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Permissions observer
 */
class Enterprise_AdminGws_Model_Observer extends Enterprise_AdminGws_Model_Observer_Abstract
{
    public const string XML_PATH_ACL_DENY_RULES = 'adminhtml/enterprise/admingws/acl_deny';
    public const string XML_PATH_VALIDATE_CALLBACK = 'adminhtml/enterprise/admingws/';

    public const string ACL_WEBSITE_LEVEL = 'website_level';
    public const string ACL_STORE_LEVEL = 'store_level';

    protected ?Mage_Core_Model_Resource_Store_Group_Collection $_storeGroupCollection = null;

    /**
     * @var array<string, array<string, string|array{0: string, 1: string}>>
     */
    protected array $_callbacks = [];

    /**
     * @var array{full: array<string, array<string, array<string, string|array{0: string, 1: string}>>>, partial: array<string, array<string, string|array{0: string, 1: string}>>}|null
     */
    protected ?array $_controllersMap = null;

    /**
     * Put websites/stores permissions data after loading admin role
     */
    #[Maho\Config\Observer(
        'admin_roles_load_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_add_data_after_role_load',
    )]
    public function addDataAfterRoleLoad(Maho\Event\Observer $observer): static
    {
        $object = $observer->getEvent()?->getObject();
        if (!$object instanceof Mage_Admin_Model_Roles) {
            return $this;
        }
        $roleId = $object->getId() ? (int) $object->getId() : 0;
        $storeViewIds = $roleId > 0 ? $this->_loadRoleRelationIds('role_storeview', 'store_id', $roleId) : [];
        $object->setData('gws_store_views', $storeViewIds);
        if ($roleId > 0) {
            $object->setData('gws_products', $this->_loadRoleRelationIds('role_product', 'product_id', $roleId));
            $object->setData('gws_categories', $this->_loadRoleRelationIds('role_category', 'category_id', $roleId));
        }
        $attributesByType = $roleId > 0 ? $this->_loadRoleAttributeIdsByType($roleId) : [];
        $object->setData('gws_attributes', $attributesByType['catalog_product'] ?? []);
        $object->setData('gws_cms_page_attributes', $attributesByType['cms_page'] ?? []);
        $object->setData('gws_blog_post_attributes', $attributesByType['blog_post'] ?? []);
        $object->setData('gws_blog_category_attributes', $attributesByType['blog_category'] ?? []);

        $allowedRoleIds = $roleId > 0
            ? $this->_loadRoleRelationIds('role_allowed_role', 'allowed_role_id', $roleId)
            : [];
        $object->setData('gws_allowed_roles', $allowedRoleIds);
        $object->setData('gws_roles', $allowedRoleIds);
        $rawRoleMode = (string) $object->getData('gws_role_mode');
        if ($roleId > 0) {
            if ($rawRoleMode !== Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
                && $rawRoleMode !== Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL
            ) {
                $rawRoleMode = $allowedRoleIds !== []
                    ? Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
                    : Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL;
            }
            $object->setData('gws_role_mode', $rawRoleMode);
        } elseif ($rawRoleMode !== Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
            && $rawRoleMode !== Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL
        ) {
            $object->setData('gws_role_mode', '');
        }

        $gwsIsAll = (bool) (int) $object->getData('gws_is_all');
        $rawScopeMode = (string) $object->getData('gws_scope_mode');
        $scopeMode = $rawScopeMode;
        if ($roleId > 0) {
            $scopeMode = (new Enterprise_AdminGws_Model_Role_Validator())->resolveScopeMode(
                $rawScopeMode,
                $gwsIsAll,
                $this->_normalizeIds($object->getData('gws_websites')),
                $this->_normalizeIds($object->getData('gws_store_groups')),
                $storeViewIds,
            );
            if ($scopeMode === '') {
                $scopeMode = Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP;
            }
            $object->setData('gws_scope_mode', $scopeMode);
        } elseif (!in_array($scopeMode, [
            Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
        ], true)) {
            $scopeMode = '';
        }

        $storeGroupIds = [];

        if ($scopeMode === Enterprise_AdminGws_Model_Role::SCOPE_ALL) {
            $object->setData('gws_is_all', true);
            $object->setData('gws_websites', Mage::helper('enterprise_admingws')->getWebsiteIds());
            foreach ($this->_getAllStoreGroups() as $storeGroup) {
                $storeGroupIds[] = (int) $storeGroup->getId();
            }
            $object->setData('gws_store_groups', $storeGroupIds);
            $object->setData('gws_store_views', []);

            $storeIds = [];
            foreach (Mage::app()->getStores() as $store) {
                $storeIds[] = (int) $store->getId();
            }
            $object->setData('gws_stores', $storeIds);

            $relevantWebsites = [];
            foreach ($this->_getAllStoreGroups() as $storeGroup) {
                if (in_array((int) $storeGroup->getId(), $storeGroupIds, true)) {
                    $relevantWebsites[] = (int) $storeGroup->getWebsiteId();
                }
            }
            $object->setData('gws_relevant_websites', array_values(array_unique(array_filter(
                $relevantWebsites,
                static fn(int $websiteId): bool => $websiteId > 0,
            ))));
            return $this;
        }

        if ($scopeMode === Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW) {
            $storeMap = Mage::helper('enterprise_admingws')->getStoreScopeMap();
            $validStoreViewIds = [];
            $relevantWebsites = [];
            foreach ($storeViewIds as $storeId) {
                if ($storeId > 0 && isset($storeMap[$storeId])) {
                    $validStoreViewIds[] = $storeId;
                    $storeGroupIds[] = $storeMap[$storeId]['group_id'];
                    $relevantWebsites[] = $storeMap[$storeId]['website_id'];
                }
            }
            $storeGroupIds = array_values(array_unique(array_filter(
                $storeGroupIds,
                static fn(int $groupId): bool => $groupId > 0,
            )));
            $relevantWebsites = array_values(array_unique(array_filter(
                $relevantWebsites,
                static fn(int $websiteId): bool => $websiteId > 0,
            )));
            $object->setData('gws_is_all', false);
            $object->setData('gws_websites', []);
            $object->setData('gws_store_groups', $storeGroupIds);
            $object->setData('gws_stores', $validStoreViewIds);
            $object->setData('gws_relevant_websites', $relevantWebsites);
            $object->setData('gws_store_views', $validStoreViewIds);
            return $this;
        }

        $object->setData('gws_is_all', $gwsIsAll);

        // set selected website ids
        $websiteIds = $this->_normalizeIds($object->getData('gws_websites'));
        $object->setData('gws_websites', $websiteIds);

        // set either the set store group ids or all of allowed websites
        $storeGroupIds = $this->_normalizeIds($object->getData('gws_store_groups'));
        if (!$storeGroupIds && $websiteIds) {
            foreach ($this->_getAllStoreGroups() as $storeGroup) {
                if (in_array((int) $storeGroup->getWebsiteId(), $websiteIds, true)) {
                    $storeGroupIds[] = (int) $storeGroup->getId();
                }
            }
        }
        $object->setData('gws_store_groups', $storeGroupIds);
        $object->setData('gws_store_views', []);

        // determine and set store ids
        $storeIds = [];
        foreach (Mage::app()->getStores() as $store) {
            if (in_array((int) $store->getGroupId(), $storeGroupIds, true)) {
                $storeIds[] = (int) $store->getId();
            }
        }
        $object->setData('gws_stores', $storeIds);

        // set relevant website ids from allowed store group ids
        $relevantWebsites = [];
        foreach ($this->_getAllStoreGroups() as $storeGroup) {
            if (in_array((int) $storeGroup->getId(), $storeGroupIds, true)) {
                $website = $storeGroup->getWebsite();
                if ($website) {
                    $relevantWebsites[] = (int) $website->getId();
                }
            }
        }
        $object->setData('gws_relevant_websites', array_values(array_unique($relevantWebsites)));

        return $this;
    }

    /**
     * @return list<int>
     */
    private function _normalizeIds(mixed $value): array
    {
        return Mage::helper('enterprise_admingws')->normalizeIdList($value);
    }

    /**
     * @return list<int>
     */
    private function _loadRoleRelationIds(string $entity, string $column, int $roleId): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $ids = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('enterprise_admingws/' . $entity), [$column])
                ->where('role_id = ?', $roleId),
        );
        return array_values(array_unique(array_map(intval(...), $ids)));
    }

    /**
     * @return array<string, list<int>>
     */
    private function _loadRoleAttributeIdsByType(int $roleId): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()
                ->from(
                    $resource->getTableName('enterprise_admingws/role_attribute'),
                    ['attribute_id', 'entity_type'],
                )
                ->where('role_id = ?', $roleId)
                ->order('attribute_id ASC'),
        );
        $result = [];
        foreach ($rows as $row) {
            $type = (string) ($row['entity_type'] ?? '');
            if ($type === '') {
                $type = 'catalog_product';
            }
            $result[$type][] = (int) $row['attribute_id'];
        }
        foreach ($result as &$ids) {
            $ids = array_values(array_unique($ids));
        }
        unset($ids);
        return $result;
    }

    /**
     * Get all store groups
     */
    protected function _getAllStoreGroups(): Mage_Core_Model_Resource_Store_Group_Collection
    {
        if ($this->_storeGroupCollection === null) {
            $collection = Mage::getResourceSingleton('core/store_group_collection');
            if (!$collection instanceof Mage_Core_Model_Resource_Store_Group_Collection) {
                Mage::throwException('Unable to load store group collection.');
            }
            $this->_storeGroupCollection = $collection;
        }
        return $this->_storeGroupCollection;
    }

    /**
     * Transform array of website ids and array of store group ids into comma-separated strings
     */
    #[Maho\Config\Observer(
        'admin_roles_save_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_set_data_before_role_save',
    )]
    public function setDataBeforeRoleSave(Maho\Event\Observer $observer): static
    {
        $object = $observer->getEvent()?->getObject();
        if (!$object instanceof Mage_Admin_Model_Roles) {
            return $this;
        }

        $allowedRoleIds = $object->getData('gws_allowed_roles');
        if ($allowedRoleIds === null || $allowedRoleIds === '' || $allowedRoleIds === []) {
            $allowedRoleIds = $object->getData('gws_roles');
        }
        if ($allowedRoleIds === null || $allowedRoleIds === '' || $allowedRoleIds === []) {
            $allowedRoleIds = $object->getData('gws_allowed_role_ids');
        }
        $extended = [
            'attribute_modes' => [
                'cms_page' => [
                    'mode' => $object->getData('gws_cms_page_attribute_mode'),
                    'ids' => $object->getData('gws_cms_page_attributes'),
                ],
                'blog_post' => [
                    'mode' => $object->getData('gws_blog_post_attribute_mode'),
                    'ids' => $object->getData('gws_blog_post_attributes'),
                ],
                'blog_category' => [
                    'mode' => $object->getData('gws_blog_category_attribute_mode'),
                    'ids' => $object->getData('gws_blog_category_attributes'),
                ],
            ],
            'limits' => [
                'orders' => $object->getData('gws_limit_orders'),
                'invoices' => $object->getData('gws_limit_invoices'),
                'shipments' => $object->getData('gws_limit_shipments'),
                'memos' => $object->getData('gws_limit_memos'),
            ],
            'role_access' => [
                'mode' => $object->getData('gws_role_mode'),
                'ids' => $allowedRoleIds,
            ],
        ];
        $normalized = (new Enterprise_AdminGws_Model_Role_Validator())->validate(
            $this->_role,
            $object->getData('gws_scope_mode'),
            (bool) (int) $object->getData('gws_is_all'),
            $object->getData('gws_websites'),
            $object->getData('gws_store_groups'),
            $object->getData('gws_store_views'),
            $object->getData('gws_product_mode'),
            $object->getData('gws_products'),
            $object->getData('gws_category_mode'),
            $object->getData('gws_categories'),
            $object->getData('gws_attribute_mode'),
            $object->getData('gws_attributes'),
            $extended,
        );

        $object->setData('gws_scope_mode', $normalized['scope_mode']);
        $object->setData('gws_is_all', $normalized['is_all']);
        $object->setData('gws_websites', implode(',', $normalized['websites']));
        $object->setData('gws_store_groups', implode(',', $normalized['store_groups']));
        $object->setData('gws_store_views', $normalized['store_views']);
        $object->setData('gws_product_mode', $normalized['product_mode']);
        $object->setData('gws_products', $normalized['products']);
        $object->setData('gws_category_mode', $normalized['category_mode']);
        $object->setData('gws_categories', $normalized['categories']);
        $object->setData('gws_attribute_mode', $normalized['attribute_mode']);
        $object->setData('gws_attributes', $normalized['attributes']);
        $object->setData('gws_cms_page_attribute_mode', $normalized['cms_page_attribute_mode']);
        $object->setData('gws_cms_page_attributes', $normalized['cms_page_attributes']);
        $object->setData('gws_blog_post_attribute_mode', $normalized['blog_post_attribute_mode']);
        $object->setData('gws_blog_post_attributes', $normalized['blog_post_attributes']);
        $object->setData('gws_blog_category_attribute_mode', $normalized['blog_category_attribute_mode']);
        $object->setData('gws_blog_category_attributes', $normalized['blog_category_attributes']);
        $object->setData('gws_limit_orders', $normalized['limit_orders']);
        $object->setData('gws_limit_invoices', $normalized['limit_invoices']);
        $object->setData('gws_limit_shipments', $normalized['limit_shipments']);
        $object->setData('gws_limit_memos', $normalized['limit_memos']);
        $object->setData('gws_role_mode', $normalized['role_mode']);
        $object->setData('gws_allowed_roles', $normalized['allowed_roles']);
        $object->setData('gws_roles', $normalized['allowed_roles']);

        return $this;
    }

    /**
     * Persist the role store view relations after the role itself has been saved.
     */
    #[Maho\Config\Observer(
        'admin_roles_save_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_save_role_storeviews',
    )]
    public function saveRoleStoreViews(Maho\Event\Observer $observer): void
    {
        $object = $observer->getEvent()?->getObject();
        if (!$object instanceof Mage_Admin_Model_Roles || !$object->getId()) {
            return;
        }
        $roleId = (int) $object->getId();
        $storeViewIds = $object->getData('gws_scope_mode') === Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW
            ? $this->_normalizeIds($object->getData('gws_store_views'))
            : [];
        $productIds = $object->getData('gws_product_mode') === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED
            ? $this->_normalizeIds($object->getData('gws_products'))
            : [];
        $categoryIds = $object->getData('gws_category_mode') === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            ? $this->_normalizeIds($object->getData('gws_categories'))
            : [];
        $attributesByType = [
            'catalog_product' => $object->getData('gws_attribute_mode') === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                ? $this->_normalizeIds($object->getData('gws_attributes'))
                : [],
            'cms_page' => $object->getData('gws_cms_page_attribute_mode') === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                ? $this->_normalizeIds($object->getData('gws_cms_page_attributes'))
                : [],
            'blog_post' => $object->getData('gws_blog_post_attribute_mode') === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                ? $this->_normalizeIds($object->getData('gws_blog_post_attributes'))
                : [],
            'blog_category' => $object->getData('gws_blog_category_attribute_mode') === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                ? $this->_normalizeIds($object->getData('gws_blog_category_attributes'))
                : [],
        ];
        $allowedRoleIds = $object->getData('gws_role_mode') === Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
            ? $this->_normalizeIds($object->getData('gws_allowed_roles'))
            : [];

        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return;
        }
        $adapter = $resource->getConnection('core_write');
        $this->_syncRoleRelation($adapter, $resource, 'role_storeview', 'store_id', $roleId, $storeViewIds);
        $this->_syncRoleRelation($adapter, $resource, 'role_product', 'product_id', $roleId, $productIds);
        $this->_syncRoleRelation($adapter, $resource, 'role_category', 'category_id', $roleId, $categoryIds);
        $this->_syncRoleAttributes($adapter, $resource, $roleId, $attributesByType);
        $this->_syncRoleRelation($adapter, $resource, 'role_allowed_role', 'allowed_role_id', $roleId, $allowedRoleIds);
    }

    /**
     * @param array<string, list<int>> $attributesByType
     */
    private function _syncRoleAttributes(
        Maho\Db\Adapter\AdapterInterface $adapter,
        Mage_Core_Model_Resource $resource,
        int $roleId,
        array $attributesByType,
    ): void {
        $table = $resource->getTableName('enterprise_admingws/role_attribute');
        $existing = $adapter->fetchPairs(
            $adapter->select()
                ->from($table, ['attribute_id', 'entity_type'])
                ->where('role_id = ?', $roleId),
        );
        $target = [];
        foreach ($attributesByType as $entityType => $ids) {
            foreach (array_values(array_unique($ids)) as $attributeId) {
                $target[(int) $attributeId] = $entityType;
            }
        }
        $current = [];
        foreach ($existing as $attributeId => $entityType) {
            $current[(int) $attributeId] = (string) $entityType;
        }
        ksort($current);
        ksort($target);
        if ($current === $target) {
            return;
        }
        $adapter->delete($table, ['role_id = ?' => $roleId]);
        if ($target === []) {
            return;
        }
        $rows = [];
        foreach ($target as $attributeId => $entityType) {
            $rows[] = [
                'role_id' => $roleId,
                'attribute_id' => $attributeId,
                'entity_type' => $entityType,
            ];
        }
        $adapter->insertMultiple($table, $rows);
    }

    /**
     * @param list<int> $ids
     */
    private function _syncRoleRelation(
        Maho\Db\Adapter\AdapterInterface $adapter,
        Mage_Core_Model_Resource $resource,
        string $entity,
        string $column,
        int $roleId,
        array $ids,
    ): void {
        $table = $resource->getTableName('enterprise_admingws/' . $entity);
        $oldIds = array_map(
            intval(...),
            $adapter->fetchCol(
                $adapter->select()->from($table, [$column])->where('role_id = ?', $roleId),
            ),
        );
        $toDelete = array_values(array_diff($oldIds, $ids));
        if ($toDelete !== []) {
            $adapter->delete($table, [
                'role_id = ?' => $roleId,
                $column . ' IN (?)' => $toDelete,
            ]);
        }
        $toInsert = array_values(array_diff($ids, $oldIds));
        if ($toInsert !== []) {
            $rows = [];
            foreach ($toInsert as $id) {
                $rows[] = ['role_id' => $roleId, $column => (int) $id];
            }
            $adapter->insertMultiple($table, $rows);
        }
    }

    /**
     * Prepare role object permissions data before saving
     */
    #[Maho\Config\Observer(
        'admin_permissions_role_prepare_save',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_prepare_role_save',
    )]
    public function prepareRoleSave(Maho\Event\Observer $observer): static
    {
        $object = $observer->getEvent()?->getObject();
        $request = $observer->getEvent()?->getRequest();
        if (!$object instanceof Mage_Admin_Model_Roles || !$request instanceof Mage_Core_Controller_Request_Http) {
            return $this;
        }

        $isAll = (bool) (int) $request->getPost('gws_is_all');
        $websiteIds = $this->_normalizeIds($request->getPost('gws_websites'));
        $storeGroupIds = $this->_normalizeIds($request->getPost('gws_store_groups'));
        $storeViewIds = $this->_normalizeIds($request->getPost('gws_store_views'));
        $rawScopeMode = $request->getPost('gws_scope_mode');
        $scopeMode = (new Enterprise_AdminGws_Model_Role_Validator())->resolveScopeMode(
            $rawScopeMode,
            $isAll,
            $websiteIds,
            $storeGroupIds,
            $storeViewIds,
        );

        $productIds = $this->_normalizeIds($request->getPost('gws_products'));
        $categoryIds = $this->_normalizeIds($request->getPost('gws_categories'));
        $attributeIds = $this->_normalizeIds($request->getPost('gws_attributes'));
        $rawProductMode = $request->getPost('gws_product_mode');
        $productMode = is_string($rawProductMode) && in_array($rawProductMode, [
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE,
        ], true)
            ? $rawProductMode
            : ($productIds !== [] ? Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED : Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL);
        $rawCategoryMode = $request->getPost('gws_category_mode');
        $categoryMode = $rawCategoryMode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            || $rawCategoryMode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL
            ? (string) $rawCategoryMode
            : ($categoryIds !== [] ? Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED : Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL);
        $rawAttributeMode = $request->getPost('gws_attribute_mode');
        $attributeMode = $rawAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $rawAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
            ? (string) $rawAttributeMode
            : ($attributeIds !== [] ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL);

        $cmsPageAttributeIds = $this->_normalizeIds($request->getPost('gws_cms_page_attributes'));
        $rawCmsPageAttributeMode = $request->getPost('gws_cms_page_attribute_mode');
        $cmsPageAttributeMode = $rawCmsPageAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $rawCmsPageAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
            ? (string) $rawCmsPageAttributeMode
            : ($cmsPageAttributeIds !== []
                ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL);
        $blogPostAttributeIds = $this->_normalizeIds($request->getPost('gws_blog_post_attributes'));
        $rawBlogPostAttributeMode = $request->getPost('gws_blog_post_attribute_mode');
        $blogPostAttributeMode = $rawBlogPostAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $rawBlogPostAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
            ? (string) $rawBlogPostAttributeMode
            : ($blogPostAttributeIds !== []
                ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL);
        $blogCategoryAttributeIds = $this->_normalizeIds($request->getPost('gws_blog_category_attributes'));
        $rawBlogCategoryAttributeMode = $request->getPost('gws_blog_category_attribute_mode');
        $blogCategoryAttributeMode = $rawBlogCategoryAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $rawBlogCategoryAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
            ? (string) $rawBlogCategoryAttributeMode
            : ($blogCategoryAttributeIds !== []
                ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL);

        $object->setData('gws_scope_mode', $scopeMode);
        $object->setData('gws_is_all', $scopeMode === Enterprise_AdminGws_Model_Role::SCOPE_ALL ? 1 : 0);
        $object->setData('gws_websites', $websiteIds);
        $object->setData('gws_store_groups', $storeGroupIds);
        $object->setData('gws_store_views', $storeViewIds);
        $object->setData('gws_product_mode', $productMode);
        $object->setData('gws_products', $productIds);
        $object->setData('gws_category_mode', $categoryMode);
        $object->setData('gws_categories', $categoryIds);
        $object->setData('gws_attribute_mode', $attributeMode);
        $object->setData('gws_attributes', $attributeIds);
        $object->setData('gws_cms_page_attribute_mode', $cmsPageAttributeMode);
        $object->setData('gws_cms_page_attributes', $cmsPageAttributeIds);
        $object->setData('gws_blog_post_attribute_mode', $blogPostAttributeMode);
        $object->setData('gws_blog_post_attributes', $blogPostAttributeIds);
        $object->setData('gws_blog_category_attribute_mode', $blogCategoryAttributeMode);
        $object->setData('gws_blog_category_attributes', $blogCategoryAttributeIds);
        $allowedRoleIds = $this->_normalizeIds($request->getPost('gws_allowed_roles'));
        if ($allowedRoleIds === []) {
            $allowedRoleIds = $this->_normalizeIds($request->getPost('gws_roles'));
        }
        $rawRoleMode = $request->getPost('gws_role_mode');
        $roleMode = $rawRoleMode === Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
            || $rawRoleMode === Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL
            ? (string) $rawRoleMode
            : ($allowedRoleIds !== []
                ? Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
                : Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL);
        $object->setData('gws_role_mode', $roleMode);
        $object->setData('gws_allowed_roles', $allowedRoleIds);
        $object->setData('gws_roles', $allowedRoleIds);
        foreach ([
            'gws_limit_orders' => $request->getPost('gws_limit_orders'),
            'gws_limit_invoices' => $request->getPost('gws_limit_invoices'),
            'gws_limit_shipments' => $request->getPost('gws_limit_shipments'),
            'gws_limit_memos' => $request->getPost('gws_limit_memos'),
        ] as $field => $rawLimit) {
            if ($rawLimit !== null && $rawLimit !== '') {
                $object->setData($field, (int) ((bool) $rawLimit) ? 1 : 0);
            }
        }
        return $this;
    }

    /**
     * Copy permission scopes to new specified website
     */
    #[Maho\Config\Observer(
        'staging_website_create_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_copy_website_permissions',
    )]
    public function copyWebsiteCopyPermissions(Maho\Event\Observer $observer): void
    {
        $oldWebsiteId = (string) ($observer->getEvent()?->getOldWebsiteId() ?? '');
        $newWebsiteId = (string) ($observer->getEvent()?->getNewWebsiteId() ?? '');
        $roles = Mage::getResourceSingleton('admin/roles_collection');
        if (!$roles instanceof Mage_Admin_Model_Resource_Roles_Collection) {
            return;
        }
        foreach ($roles as $role) {
            if (!$role instanceof Mage_Admin_Model_Roles) {
                continue;
            }
            $shouldRoleBeUpdated = false;
            $rawWebsites = $role->getData('gws_websites');
            $roleWebsites = is_array($rawWebsites)
                ? array_map(strval(...), $rawWebsites)
                : (is_string($rawWebsites) && $rawWebsites !== '' ? explode(',', $rawWebsites) : []);
            if (!$role->getData('gws_is_all') && $roleWebsites) {
                if (in_array($oldWebsiteId, $roleWebsites)) {
                    $roleWebsites[] = $newWebsiteId;
                    $shouldRoleBeUpdated = true;
                }
            }
            if ($shouldRoleBeUpdated) {
                $role->setData('gws_websites', implode(',', $roleWebsites));
                $role->save();
            }
        }
    }

    /**
     * Reinit stores only with allowed scopes
     */
    #[Maho\Config\Observer(
        'controller_action_predispatch',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_admin_controller_predispatch',
    )]
    public function adminControllerPredispatch(Maho\Event\Observer $observer): void
    {
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');

        if ($session->isLoggedIn()) {
            $user = $session->getUser();
            if (!$user) {
                return;
            }
            // load role with true websites and store groups
            $this->_role->setAdminRole($user->getRole());

            if (!$this->_role->getIsAll()) {
                // disable single store mode
                Mage::app()->setIsSingleStoreModeAllowed(false);

                // cleanup Mage::app() from disallowed stores
                Mage::app()->reinitStores();

                // completely block some admin menu items
                $this->_denyAclLevelRules(self::ACL_WEBSITE_LEVEL);
                if (count($this->_role->getWebsiteIds()) === 0) {
                    $this->_denyAclLevelRules(self::ACL_STORE_LEVEL);
                }
                // cleanup dropdowns for forms/grids that are supposed to be built in future
                $systemStore = Mage::getSingleton('adminhtml/system_store');
                if ($systemStore instanceof Mage_Adminhtml_Model_System_Store) {
                    $systemStore->setIsAdminScopeAllowed(false)->reload();
                }
            }

            // inject into request predispatch to block disallowed actions
            $this->validateControllerPredispatch($observer);
        }
    }

    /**
     * Check access to massaction status block
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_product_grid_prepare_massaction',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_product_prepare_massaction',
    )]
    public function catalogProductPrepareMassAction(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            return $this;
        }
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data) {
            $massActionBlock = $block->getMassactionBlock();
            if (!$helper->canDeleteProducts()) {
                $massActionBlock->removeItem('delete');
            }
            if (!$helper->canSaveProducts()) {
                $massActionBlock->removeItem('status');
                $massActionBlock->removeItem('attributes');
                $massActionBlock->removeItem('change_attribute_set');
            }
            if ($this->_role->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                && !$helper->hasAllowedProductAttributeSets()
            ) {
                $massActionBlock->removeItem('change_attribute_set');
            }
        }
        if ($this->_role->getIsAll()) {
            return $this;
        }

        $request = Mage::app()->getRequest();
        $storeId = $request ? $request->getParam('store', Mage_Core_Model_App::ADMIN_STORE_ID) : Mage_Core_Model_App::ADMIN_STORE_ID;
        if ($this->_role->hasStoreAccess(is_scalar($storeId) ? $storeId : Mage_Core_Model_App::ADMIN_STORE_ID)) {
            return $this;
        }

        $massActionBlock = $block->getMassactionBlock();
        $massActionBlock->removeItem('status');
        $massActionBlock->removeItem('attributes');

        return $this;
    }

    /**
     * Deny acl level rules.
     */
    protected function _denyAclLevelRules(string $level): static
    {
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');
        $user = $session->getUser();
        $acl = $session->getAcl();
        if (!$user || !$acl) {
            return $this;
        }

        $node = Mage::getConfig()?->getNode(self::XML_PATH_ACL_DENY_RULES . '/' . $level);
        if (!$node) {
            return $this;
        }
        foreach ($node->children() as $rule) {
            $resource = (string) $rule;
            if ($resource !== '') {
                $acl->deny($user->getAclRole(), $resource);
            }
        }
        return $this;
    }

    /**
     * Limit a collection
     */
    #[Maho\Config\Observer(
        'core_collection_abstract_load_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_limit_core_collection',
    )]
    #[Maho\Config\Observer(
        'eav_collection_abstract_load_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_limit_eav_collection',
    )]
    #[Maho\Config\Observer(
        'log_visitor_collection_load_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_limit_log_visitor_collection',
    )]
    public function limitCollection(Maho\Event\Observer $observer): void
    {
        $collection = $observer->getEvent()?->getCollection();
        if (!is_object($collection)) {
            return;
        }
        if ($collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            $this->_addOwnerAttributeToProductCollection($collection);
        }
        if ($this->_role->getIsAll()) {
            if ($this->_role->hasAdminRoleRestrictions()) {
                if ($collection instanceof Mage_Admin_Model_Resource_Roles_Collection
                    || $collection instanceof Mage_Admin_Model_Resource_Role_Collection
                ) {
                    $this->_invokeCallback('limitAdminPermissionRoles', 'enterprise_admingws/collections', $collection);
                    return;
                }
                if ($collection instanceof Mage_Admin_Model_Resource_User_Collection
                    || $collection instanceof Mage_Admin_Model_Resource_Roles_User_Collection
                ) {
                    $this->_invokeCallback('limitAdminPermissionUsers', 'enterprise_admingws/collections', $collection);
                    return;
                }
            }
            if (!$this->_role->hasCatalogRestrictions()) {
                return;
            }
            if ($collection instanceof Mage_Catalog_Model_Resource_Product_Collection
                && ($this->_role->getProductMode() !== Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL
                    || $this->_role->getCategoryMode() !== Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL)
            ) {
                $this->_invokeCallback('limitProducts', 'enterprise_admingws/collections', $collection);
            } elseif ($collection instanceof Mage_Catalog_Model_Resource_Category_Collection
                && $this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            ) {
                $this->_invokeCallback('limitCatalogCategories', 'enterprise_admingws/collections', $collection);
            } elseif ($collection instanceof Mage_Catalog_Model_Resource_Product_Attribute_Collection
                && $this->_role->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            ) {
                $this->_invokeCallback('limitProductAttributes', 'enterprise_admingws/collections', $collection);
            } elseif ($collection instanceof Mage_Eav_Model_Resource_Entity_Attribute_Set_Collection
                && $this->_role->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            ) {
                $this->_invokeCallback('limitProductAttributeSets', 'enterprise_admingws/collections', $collection);
            }
            return;
        }
        $callback = $this->_pickCallback('collection_load_before', $collection);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/collections', $collection);
    }

    private function _addOwnerAttributeToProductCollection(Mage_Catalog_Model_Resource_Product_Collection $collection): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return;
        }
        if ($helper->getProductAttributeIdByCode(Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE) === null) {
            return;
        }
        $collection->addAttributeToSelect(Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE);
    }

    private function _shouldRunCatalogModelCallback(object $model, string $event): bool
    {
        if (!$this->_role->getIsAll()) {
            return true;
        }
        $helper = Mage::helper('enterprise_admingws');
        $hasHelper = $helper instanceof Enterprise_AdminGws_Helper_Data;
        if ($model instanceof Mage_Catalog_Model_Product) {
            if ($event === 'model_save_before') {
                // Always allow owner assignment on product creation, even for unrestricted roles.
                return true;
            }
            if ($event === 'model_delete_before') {
                return $this->_role->getProductMode() !== Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL
                    || $this->_role->getCategoryMode() !== Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL
                    || ($hasHelper && !$helper->canDeleteProducts());
            }
            return $this->_role->hasCatalogRestrictions()
                || ($hasHelper && (!$helper->canDeleteProducts() || !$helper->canSaveProducts()));
        }
        if ($model instanceof Mage_Catalog_Model_Category) {
            return $this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
                || ($hasHelper && (!$helper->canCreateCategories() || !$helper->canDeleteCategories()));
        }
        if ($model instanceof Mage_Customer_Model_Customer) {
            if (!$hasHelper) {
                return false;
            }
            return match ($event) {
                'model_save_before' => !$helper->canSaveCustomers(),
                'model_delete_before', 'model_load_after' => !$helper->canDeleteCustomers(),
                default => false,
            };
        }
        if ($model instanceof Mage_Admin_Model_User) {
            return $this->_role->hasAdminRoleRestrictions();
        }
        if ($model instanceof Mage_Rule_Model_Abstract) {
            return $this->_role->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED;
        }
        if ($model instanceof Mage_Cms_Model_Page) {
            return $event === 'model_save_before'
                && $this->_role->getCmsPageAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED;
        }
        if ($model instanceof Maho_Blog_Model_Post) {
            return $event === 'model_save_before'
                && $this->_role->getBlogPostAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED;
        }
        if ($model instanceof Maho_Blog_Model_Category) {
            return $event === 'model_save_before'
                && $this->_role->getBlogCategoryAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED;
        }
        return false;
    }

    /**
     * Validate / update a model before saving it
     */
    #[Maho\Config\Observer(
        'model_save_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_model_save_before',
    )]
    public function validateModelSaveBefore(Maho\Event\Observer $observer): void
    {
        $model = $observer->getEvent()?->getObject();
        if (!is_object($model)) {
            return;
        }
        if ($this->_role->getIsAll() && !$this->_shouldRunCatalogModelCallback($model, 'model_save_before')) {
            return;
        }
        $callback = $this->_pickCallback('model_save_before', $model);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/models', $model);
    }

    /**
     * Initialize a model after loading it
     */
    #[Maho\Config\Observer(
        'model_load_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_model_load_after',
    )]
    public function validateModelLoadAfter(Maho\Event\Observer $observer): void
    {
        $model = $observer->getEvent()?->getObject();
        if (!is_object($model)) {
            return;
        }
        if ($this->_role->getIsAll() && !$this->_shouldRunCatalogModelCallback($model, 'model_load_after')) {
            return;
        }
        $callback = $this->_pickCallback('model_load_after', $model);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/models', $model);
    }

    /**
     * Validate a model before delete
     */
    #[Maho\Config\Observer(
        'model_delete_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_model_delete_before',
    )]
    public function validateModelDeleteBefore(Maho\Event\Observer $observer): void
    {
        $model = $observer->getEvent()?->getObject();
        if (!is_object($model)) {
            return;
        }
        if ($this->_role->getIsAll() && !$this->_shouldRunCatalogModelCallback($model, 'model_delete_before')) {
            return;
        }
        $callback = $this->_pickCallback('model_delete_before', $model);
        if (!$callback) {
            return;
        }
        $this->_invokeCallback($callback, 'enterprise_admingws/models', $model);
    }

    /**
     * Validate page by current request (module, controller, action)
     */
    public function validateControllerPredispatch(Maho\Event\Observer $observer): void
    {
        $controllerAction = $observer->getEvent()?->getControllerAction();
        if ($controllerAction instanceof Mage_Core_Controller_Varien_Action) {
            $controllers = Mage::getSingleton('enterprise_admingws/controllers');
            if ($controllers instanceof Enterprise_AdminGws_Model_Controllers
                && !$controllers->validateAdminAclRequest($controllerAction)
            ) {
                return;
            }
        }
        if ($this->_role->getIsAll()) {
            return;
        }

        // initialize controllers map
        if ($this->_controllersMap === null) {
            $this->_controllersMap = ['full' => [], 'partial' => []];
            $node = Mage::getConfig()?->getNode(self::XML_PATH_VALIDATE_CALLBACK . 'controller_predispatch');
            if (!$node) {
                return;
            }
            foreach ($node->children() as $actionName => $method) {
                [$module, $controller, $action] = array_pad(explode('__', (string) $actionName), 3, '');
                if ($action) {
                    $this->_controllersMap['full'][$module][$controller][$action]
                        = $this->_recognizeCallbackString((string) $method);
                } else {
                    $this->_controllersMap['partial'][$module][$controller]
                        = $this->_recognizeCallbackString((string) $method);
                }
            }
        }

        // map request to validator callback
        $request = Mage::app()->getRequest();
        if (!$request) {
            return;
        }
        if ($controllerAction instanceof Mage_Core_Controller_Varien_Action) {
            $controllers = Mage::getSingleton('enterprise_admingws/controllers');
            if ($controllers instanceof Enterprise_AdminGws_Model_Controllers
                && !$controllers->validateRequestScope($controllerAction)
            ) {
                return;
            }
        }
        $routeName = $request->getRouteName();
        $controllerName = strtolower((string) $request->getControllerName());
        $actionName = (string) $request->getActionName();
        $callback = false;
        if ($routeName !== null
            && isset($this->_controllersMap['full'][$routeName][$controllerName][$actionName])
        ) {
            $callback = $this->_controllersMap['full'][$routeName][$controllerName][$actionName];
        } elseif ($routeName !== null
            && isset($this->_controllersMap['partial'][$routeName][$controllerName])
        ) {
            $callback = $this->_controllersMap['partial'][$routeName][$controllerName];
        }

        if ($callback) {
            if (!$controllerAction instanceof Mage_Core_Controller_Varien_Action) {
                return;
            }
            $this->_invokeCallback($callback, 'enterprise_admingws/controllers', $controllerAction);
        }
    }

    /**
     * Apply restrictions to misc blocks before html
     */
    #[Maho\Config\Observer(
        'adminhtml_block_html_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_restrict_blocks',
    )]
    public function restrictBlocks(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }
        $callback = $this->_pickCallback('block_html_before', $block);
        if (!$callback) {
            return;
        }
        /* the $observer is used intentionally */
        $this->_invokeCallback($callback, 'enterprise_admingws/blocks', $observer);
    }

    /**
     * Get a limiter callback for an instance from mappers configuration
     *
     * @return string|array{0: string, 1: string}|false
     */
    public function _pickCallback(string $callbackGroup, object $instance): string|array|false
    {
        $instanceClass = $instance::class;

        // gather callbacks from mapper configuration
        if (!isset($this->_callbacks[$callbackGroup])) {
            $this->_callbacks[$callbackGroup] = [];
            $config = Mage::getConfig();
            if (!$config) {
                return false;
            }
            $node = $config->getNode(self::XML_PATH_VALIDATE_CALLBACK . $callbackGroup);
            if (!$node) {
                return false;
            }
            foreach ($node->children() as $className => $callback) {
                $factoryClassName = str_replace('__', '/', (string) $className);
                switch ($callbackGroup) {
                    case 'collection_load_before':
                        if (str_starts_with($factoryClassName, '_')) {
                            $className = $config->getModelClassName(substr($factoryClassName, 1));
                        } else {
                            $className = $config->getResourceModelClassName($factoryClassName);
                        }
                        break;
                    case 'block_html_before':
                        $className = $config->getBlockClassName($factoryClassName);
                        break;
                    default:
                        $className = $config->getModelClassName($factoryClassName);
                }
                if ($className) {
                    $this->_callbacks[$callbackGroup][$className]
                        = $this->_recognizeCallbackString((string) $callback);
                }
            }
        }

        /**
         * Determine callback for current instance
         * Explicit class name has priority before inherited classes
         */
        $result = false;
        if (isset($this->_callbacks[$callbackGroup][$instanceClass])) {
            $result = $this->_callbacks[$callbackGroup][$instanceClass];
        } else {
            foreach ($this->_callbacks[$callbackGroup] as $className => $callback) {
                if ($instance instanceof $className) {
                    $result = $callback;
                    break;
                }
            }
        }
        return $result;
    }

    /**
     * Seek for factory class name in specified callback string
     *
     * @return string|array{0: string, 1: string}
     */
    protected function _recognizeCallbackString(string $callbackString): string|array
    {
        if (preg_match('/^([^:]+?)::([^:]+?)$/', $callbackString, $matches)) {
            return [$matches[1], $matches[2]];
        }
        return $callbackString;
    }

    /**
     * Invoke specified callback depending on whether it is a string or array
     *
     * @param string|array{0: string, 1: string} $callback
     */
    protected function _invokeCallback(
        string|array $callback,
        string $defaultFactoryClassName,
        object $passthroughObject,
    ): void {
        $class = $defaultFactoryClassName;
        $method = $callback;
        if (is_array($callback)) {
            [$class, $method] = $callback;
        }
        $instance = Mage::getSingleton($class);
        if (!is_object($instance)) {
            return;
        }
        $instance->{$method}($passthroughObject);
    }
}
