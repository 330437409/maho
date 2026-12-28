<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Admin GWS helper
 */
class Enterprise_AdminGws_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string OWNER_ATTRIBUTE_CODE = 'admingws_owner';

    public const string ENTITY_TYPE_PRODUCT = 'catalog_product';
    public const string ENTITY_TYPE_CMS_PAGE = 'cms_page';
    public const string ENTITY_TYPE_BLOG_POST = 'blog_post';
    public const string ENTITY_TYPE_BLOG_CATEGORY = 'blog_category';

    public const string ACL_RESOURCE_OWNER = 'enterprise_admingws/product_owner';
    public const string ACL_SAVE_PRODUCTS = 'enterprise_admingws/save_products';
    public const string ACL_DELETE_PRODUCTS = 'enterprise_admingws/delete_products';
    public const string ACL_CREATE_CATEGORIES = 'enterprise_admingws/create_categories';
    public const string ACL_DELETE_CATEGORIES = 'enterprise_admingws/delete_categories';
    public const string ACL_SAVE_CUSTOMERS = 'enterprise_admingws/save_customers';
    public const string ACL_DELETE_CUSTOMERS = 'enterprise_admingws/delete_customers';


    /**
     * @var array<int, array{attribute_id: int, attribute_code: string, frontend_label: string, frontend_input: string, is_visible: int, is_user_defined: int, is_required: int, is_global: int}>|null
     */
    private ?array $_productAttributeDefinitions = null;

    /**
     * @var array{0: array<int, string>, 1: array<string, int>}|null
     */
    private ?array $_productAttributeMaps = null;

    /**
     * @var array<int, string>|null
     */
    private ?array $_adminUserNames = null;

    /**
     * Load store scopes without AdminGws collection filtering.
     *
     * @return array<int, array{group_id: int, website_id: int}>
     */
    public function getStoreScopeMap(): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()->from(
                $resource->getTableName('core/store'),
                ['store_id', 'group_id', 'website_id'],
            ),
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['store_id']] = [
                'group_id' => (int) $row['group_id'],
                'website_id' => (int) $row['website_id'],
            ];
        }
        return $map;
    }

    /**
     * Load positive website ids without AdminGws collection filtering.
     *
     * @return list<int>
     */
    public function getWebsiteIds(): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        return array_map(
            intval(...),
            $adapter->fetchCol(
                $adapter->select()
                    ->from($resource->getTableName('core/website'), ['website_id'])
                    ->where('website_id > 0'),
            ),
        );
    }

    /**
     * Load store group to website relation without AdminGws collection filtering.
     *
     * @return array<int, int>
     */
    public function getStoreGroupWebsiteMap(): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()->from(
                $resource->getTableName('core/store_group'),
                ['group_id', 'website_id'],
            ),
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['group_id']] = (int) $row['website_id'];
        }
        return $map;
    }

    /**
     * Product attribute definitions loaded directly without AdminGws collection filtering.
     *
     * @return array<int, array{attribute_id: int, attribute_code: string, frontend_label: string, frontend_input: string, is_visible: int, is_user_defined: int, is_required: int, is_global: int}>
     */
    public function getProductAttributeDefinitions(): array
    {
        if ($this->_productAttributeDefinitions !== null) {
            return $this->_productAttributeDefinitions;
        }
        $definitions = [];
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()
                ->from(['ea' => $resource->getTableName('eav/attribute')], [
                    'attribute_id',
                    'attribute_code',
                    'frontend_label',
                    'frontend_input',
                    'is_user_defined',
                    'is_required',
                ])
                ->join(
                    ['et' => $resource->getTableName('eav/entity_type')],
                    'et.entity_type_id = ea.entity_type_id',
                    [],
                )
                ->joinLeft(
                    ['ca' => $resource->getTableName('catalog/eav_attribute')],
                    'ca.attribute_id = ea.attribute_id',
                    ['is_visible', 'is_global', 'is_searchable', 'is_filterable'],
                )
                ->where('et.entity_type_code = ?', 'catalog_product')
                ->order('ea.attribute_id ASC'),
        );
        foreach ($rows as $row) {
            $attributeId = (int) $row['attribute_id'];
            $definitions[$attributeId] = [
                'attribute_id' => $attributeId,
                'attribute_code' => (string) $row['attribute_code'],
                'frontend_label' => (string) ($row['frontend_label'] ?? ''),
                'frontend_input' => (string) ($row['frontend_input'] ?? ''),
                'is_visible' => (int) ($row['is_visible'] ?? 0),
                'is_user_defined' => (int) ($row['is_user_defined'] ?? 0),
                'is_required' => (int) ($row['is_required'] ?? 0),
                'is_global' => (int) ($row['is_global'] ?? 0),
            ];
        }
        return $this->_productAttributeDefinitions = $definitions;
    }

    /**
     * Attribute definitions for any EAV entity type managed by AdminGws.
     *
     * @return array<int, array{attribute_id: int, attribute_code: string, frontend_label: string, frontend_input: string, is_visible: int, is_user_defined: int, is_required: int, is_global: int}>
     */
    public function getEntityAttributeDefinitions(string $entityType): array
    {
        if ($entityType === self::ENTITY_TYPE_PRODUCT) {
            return $this->getProductAttributeDefinitions();
        }
        $definitions = [];
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()
                ->from(['ea' => $resource->getTableName('eav/attribute')], [
                    'attribute_id',
                    'attribute_code',
                    'frontend_label',
                    'frontend_input',
                    'is_user_defined',
                    'is_required',
                ])
                ->join(
                    ['et' => $resource->getTableName('eav/entity_type')],
                    'et.entity_type_id = ea.entity_type_id',
                    [],
                )
                ->where('et.entity_type_code = ?', $entityType)
                ->order('ea.attribute_id ASC'),
        );
        foreach ($rows as $row) {
            $attributeId = (int) $row['attribute_id'];
            $definitions[$attributeId] = [
                'attribute_id' => $attributeId,
                'attribute_code' => (string) $row['attribute_code'],
                'frontend_label' => (string) ($row['frontend_label'] ?? ''),
                'frontend_input' => (string) ($row['frontend_input'] ?? ''),
                'is_visible' => isset($row['is_visible']) ? (int) $row['is_visible'] : 1,
                'is_user_defined' => (int) ($row['is_user_defined'] ?? 0),
                'is_required' => (int) ($row['is_required'] ?? 0),
                'is_global' => isset($row['is_global']) ? (int) $row['is_global'] : 1,
            ];
        }
        return $definitions;
    }

    /**
     * Attribute IDs selectable in role permissions for the entity type.
     *
     * @return list<int>
     */
    public function getSelectableAttributeIdsForEntity(string $entityType): array
    {
        if ($entityType === self::ENTITY_TYPE_PRODUCT) {
            return $this->getSelectableProductAttributeIds();
        }
        $ids = [];
        foreach ($this->getEntityAttributeDefinitions($entityType) as $id => $definition) {
            if ($definition['is_user_defined'] && $definition['attribute_code'] !== '') {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    public function getAttributeIdByCodeForEntity(string $entityType, string $code): ?int
    {
        if ($code === '') {
            return null;
        }
        if ($entityType === self::ENTITY_TYPE_PRODUCT) {
            return $this->getProductAttributeIdByCode($code);
        }
        foreach ($this->getEntityAttributeDefinitions($entityType) as $definition) {
            if ($definition['attribute_code'] === $code) {
                return (int) $definition['attribute_id'];
            }
        }
        return null;
    }

    /**
     * @return array<int, string>
     */
    public function getAdminRoleOptions(): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()
                ->from($resource->getTableName('admin/role'), ['role_id', 'role_name'])
                ->where('role_type = ?', Mage_Admin_Model_Acl::ROLE_TYPE_GROUP)
                ->where('role_id > 0')
                ->order('role_name ASC'),
        );
        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row['role_id']] = (string) $row['role_name'];
        }
        return $options;
    }

    /**
     * @return list<int>
     */
    public function getAdminGroupRoleIds(): array
    {
        return array_map(intval(...), array_keys($this->getAdminRoleOptions()));
    }

    /**
     * Return the attribute codes of product conditions used by a catalog/cart price rule.
     *
     * @return list<string>
     */
    public function getRuleConditionAttributeCodes(Mage_Rule_Model_Abstract $rule): array
    {
        $codes = [];
        $serializedValues = [];
        foreach ([
            $rule->getData('conditions_serialized'),
            $rule->getOrigData('conditions_serialized'),
        ] as $serialized) {
            if (is_string($serialized) && $serialized !== '' && !in_array($serialized, $serializedValues, true)) {
                $serializedValues[] = $serialized;
            }
        }
        foreach ($serializedValues as $serialized) {
            $data = json_validate($serialized)
                ? json_decode($serialized, true)
                : @unserialize($serialized, ['allowed_classes' => false]);
            if (is_array($data)) {
                $this->_collectConditionAttributeCodesFromArray($data, $codes);
            }
        }
        try {
            $this->_collectConditionAttributeCodesFromObject($rule->getConditions(), $codes);
        } catch (Throwable) {
            // Keep codes collected from serialized data.
        }
        return array_values(array_unique($codes));
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $codes
     */
    private function _collectConditionAttributeCodesFromArray(array $data, array &$codes): void
    {
        if (isset($data['attribute']) && is_scalar($data['attribute'])) {
            $code = (string) $data['attribute'];
            if ($code !== '') {
                $codes[] = $code;
            }
        }
        foreach ($data as $value) {
            if (is_array($value)) {
                $this->_collectConditionAttributeCodesFromArray($value, $codes);
            }
        }
    }

    /**
     * @param list<string> $codes
     */
    private function _collectConditionAttributeCodesFromObject(mixed $condition, array &$codes): void
    {
        if (!is_object($condition)) {
            return;
        }
        if ($condition instanceof Mage_Rule_Model_Condition_Product_Abstract) {
            $code = (string) $condition->getAttribute();
            if ($code !== '') {
                $codes[] = $code;
            }
        }
        if ($condition instanceof Mage_Rule_Model_Condition_Combine) {
            foreach ($condition->getConditions() ?? [] as $child) {
                $this->_collectConditionAttributeCodesFromObject($child, $codes);
            }
        }
    }

    /**
     * @return list<string>
     */
    public function getRuleRestrictedAttributeCodes(Mage_Rule_Model_Abstract $rule): array
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        if (!$role instanceof Enterprise_AdminGws_Model_Role
            || $role->getAttributeMode() !== Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
        ) {
            return [];
        }
        $restricted = [];
        foreach ($this->getRuleConditionAttributeCodes($rule) as $code) {
            if (!$role->isProductAttributeAllowed($code)) {
                $restricted[] = $code;
            }
        }
        return array_values(array_unique($restricted));
    }

    public function isRuleAllowedForRole(Mage_Rule_Model_Abstract $rule): bool
    {
        return $this->getRuleRestrictedAttributeCodes($rule) === [];
    }

    public function isAdminAclAllowed(string $resource): bool
    {
        $session = Mage::getSingleton('admin/session');
        if (!$session instanceof Mage_Admin_Model_Session) {
            return true;
        }
        if (!$session->getUser() || !$session->getAcl()) {
            try {
                $method = new \ReflectionMethod($session, 'isAllowed');
                if ($method->getDeclaringClass()->getName() !== Mage_Admin_Model_Session::class) {
                    return (bool) $session->isAllowed($resource);
                }
            } catch (Throwable) {
                // Fall through to the unrestricted CLI/API default.
            }
            return true;
        }
        return (bool) $session->isAllowed($resource);
    }

    public function isProductOwnerAllowed(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_RESOURCE_OWNER);
    }

    public function canSaveProducts(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_SAVE_PRODUCTS);
    }

    public function canDeleteProducts(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_DELETE_PRODUCTS);
    }

    public function canCreateCategories(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_CREATE_CATEGORIES);
    }

    public function canDeleteCategories(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_DELETE_CATEGORIES);
    }

    public function canSaveCustomers(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_SAVE_CUSTOMERS);
    }

    public function canDeleteCustomers(): bool
    {
        return $this->isAdminAclAllowed(self::ACL_DELETE_CUSTOMERS);
    }

    /**
     * @return array{0: array<int, string>, 1: array<string, int>}
     */
    private function _getProductAttributeMaps(): array
    {
        if ($this->_productAttributeMaps !== null) {
            return $this->_productAttributeMaps;
        }
        $byId = [];
        $byCode = [];
        foreach ($this->getProductAttributeDefinitions() as $id => $definition) {
            $byId[$id] = $definition['attribute_code'];
            $byCode[$definition['attribute_code']] = $id;
        }
        return $this->_productAttributeMaps = [$byId, $byCode];
    }

    public function getProductAttributeIdByCode(string $code): ?int
    {
        [, $byCode] = $this->_getProductAttributeMaps();
        return isset($byCode[$code]) ? (int) $byCode[$code] : null;
    }

    public function getProductAttributeCodeById(int $attributeId): ?string
    {
        [$byId] = $this->_getProductAttributeMaps();
        return $byId[$attributeId] ?? null;
    }

    /**
     * Product attribute IDs selectable for role permissions (visible catalog attributes excluding the owner field).
     *
     * @return list<int>
     */
    public function getSelectableProductAttributeIds(): array
    {
        $ids = [];
        foreach ($this->getProductAttributeDefinitions() as $id => $definition) {
            if ($definition['attribute_code'] === self::OWNER_ATTRIBUTE_CODE) {
                continue;
            }
            if ($definition['is_visible']) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Admin user labels keyed by user id.
     *
     * @return array<int, string>
     */
    public function getAdminUserNames(): array
    {
        if ($this->_adminUserNames !== null) {
            return $this->_adminUserNames;
        }
        $names = [];
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()->from(
                $resource->getTableName('admin/user'),
                ['user_id', 'firstname', 'lastname', 'username'],
            )->order('user_id ASC'),
        );
        foreach ($rows as $row) {
            $name = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
            if ($name === '') {
                $name = (string) ($row['username'] ?? '');
            }
            $names[(int) $row['user_id']] = $name;
        }
        return $this->_adminUserNames = $names;
    }

    public function getCurrentAdminUser(): ?Mage_Admin_Model_User
    {
        try {
            $session = Mage::getSingleton('admin/session');
        } catch (Throwable) {
            return null;
        }
        if (!$session instanceof Mage_Admin_Model_Session) {
            return null;
        }
        $user = $session->getUser();
        return $user instanceof Mage_Admin_Model_User ? $user : null;
    }

    public function getCurrentAdminUserId(): int
    {
        $user = $this->getCurrentAdminUser();
        if (!$user || !$user->getId()) {
            return 0;
        }
        return (int) $user->getId();
    }

    /**
     * @return list<int>
     */
    public function getAdminRoleUserIds(int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $ids = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('admin/role'), ['user_id'])
                ->where('parent_id = ?', $roleId)
                ->where('role_type = ?', Mage_Admin_Model_Acl::ROLE_TYPE_USER)
                ->where('user_id > 0'),
        );
        return array_values(array_unique(array_map(intval(...), $ids)));
    }

    /**
     * Load the group role ids assigned to an admin user.
     *
     * @return list<int>
     */
    public function getAdminUserRoleIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $table = $resource->getTableName('admin/role');
        $adapter = $resource->getConnection('core_read');
        $roleType = Mage_Admin_Model_Acl::ROLE_TYPE_GROUP;
        $ids = $adapter->fetchCol(
            $adapter->select()
                ->from(['ur' => $table], ['role_id' => 'ur.parent_id'])
                ->join(
                    ['gr' => $table],
                    "gr.role_id = ur.parent_id AND gr.role_type = '{$roleType}'",
                    [],
                )
                ->where('ur.user_id = ?', $userId)
                ->where('ur.role_type = ?', Mage_Admin_Model_Acl::ROLE_TYPE_USER)
                ->where('ur.parent_id > 0'),
        );
        return array_values(array_unique(array_map(intval(...), $ids)));
    }

    /**
     * Load admin user ids that are members of any of the given group roles.
     *
     * @param array<int|string> $roleIds
     * @return list<int>
     */
    public function getAdminUserIdsByRoleIds(array $roleIds): array
    {
        $roleIds = $this->normalizeIdList($roleIds);
        if ($roleIds === []) {
            return [];
        }
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $ids = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('admin/role'), ['user_id'])
                ->where('parent_id IN (?)', $roleIds)
                ->where('role_type = ?', Mage_Admin_Model_Acl::ROLE_TYPE_USER)
                ->where('user_id > 0'),
        );
        return array_values(array_unique(array_map(intval(...), $ids)));
    }

    /**
     * Product attribute set IDs that contain at least one attribute restricted for the current role.
     *
     * @return list<int>
     */
    public function getRestrictedProductAttributeSetIds(): array
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        if (!$role instanceof Enterprise_AdminGws_Model_Role
            || $role->getAttributeMode() !== Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
        ) {
            return [];
        }
        $restrictedAttributeIds = $role->getRestrictedProductAttributeIds();
        if ($restrictedAttributeIds === []) {
            return [];
        }
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $ids = $adapter->fetchCol(
            $adapter->select()
                ->distinct()
                ->from(['ea' => $resource->getTableName('eav/entity_attribute')], ['attribute_set_id'])
                ->join(
                    ['eas' => $resource->getTableName('eav/attribute_set')],
                    'eas.attribute_set_id = ea.attribute_set_id',
                    [],
                )
                ->join(
                    ['et' => $resource->getTableName('eav/entity_type')],
                    'et.entity_type_id = eas.entity_type_id',
                    [],
                )
                ->where('et.entity_type_code = ?', 'catalog_product')
                ->where('ea.attribute_id IN (?)', $restrictedAttributeIds),
        );
        return array_values(array_unique(array_map(intval(...), $ids)));
    }

    /**
     * @return list<int>
     */
    public function getRestrictedAttributeSetIds(): array
    {
        return $this->getRestrictedProductAttributeSetIds();
    }

    /**
     * @return list<int>
     */
    public function getRestrictedSetIds(): array
    {
        return $this->getRestrictedProductAttributeSetIds();
    }

    /**
     * @return list<int>
     */
    public function getProductAttributeSetIds(): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $typeId = (int) $adapter->fetchOne(
            $adapter->select()
                ->from($resource->getTableName('eav/entity_type'), ['entity_type_id'])
                ->where('entity_type_code = ?', 'catalog_product')
                ->limit(1),
        );
        if ($typeId <= 0) {
            return [];
        }
        return array_map(
            intval(...),
            $adapter->fetchCol(
                $adapter->select()
                    ->from($resource->getTableName('eav/attribute_set'), ['attribute_set_id'])
                    ->where('entity_type_id = ?', $typeId),
            ),
        );
    }

    /**
     * Product attribute set IDs that the current role may use for product creation/change.
     *
     * @return list<int>
     */
    public function getAllowedProductAttributeSetIds(): array
    {
        $all = $this->getProductAttributeSetIds();
        $restricted = array_fill_keys($this->getRestrictedProductAttributeSetIds(), true);
        if ($restricted === []) {
            return $all;
        }
        return array_values(array_filter(
            $all,
            static fn(int $setId): bool => !isset($restricted[$setId]),
        ));
    }

    /**
     * @return list<int>
     */
    public function getAllowedAttributeSetIds(): array
    {
        return $this->getAllowedProductAttributeSetIds();
    }

    /**
     * @return list<int>
     */
    public function getAllowedSetIds(): array
    {
        return $this->getAllowedProductAttributeSetIds();
    }

    public function isProductAttributeSetAllowed(int $setId): bool
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        if (!$role instanceof Enterprise_AdminGws_Model_Role
            || $role->getAttributeMode() !== Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
        ) {
            return true;
        }
        if ($setId <= 0) {
            return true;
        }
        return in_array($setId, $this->getAllowedProductAttributeSetIds(), true);
    }

    public function hasAllowedProductAttributeSets(): bool
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        if (!$role instanceof Enterprise_AdminGws_Model_Role
            || $role->getAttributeMode() !== Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
        ) {
            return true;
        }
        return $this->getAllowedProductAttributeSetIds() !== [];
    }

    /**
     * Load category id to path map without AdminGws collection filtering.
     *
     * @return array<int, string>
     */
    public function getCategoryPaths(): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $rows = $adapter->fetchAll(
            $adapter->select()->from(
                $resource->getTableName('catalog/category'),
                ['entity_id', 'path'],
            ),
        );
        $paths = [];
        foreach ($rows as $row) {
            $paths[(int) $row['entity_id']] = (string) $row['path'];
        }
        return $paths;
    }

    /**
     * @return list<int>
     */
    public function getCategoryIds(): array
    {
        return array_keys($this->getCategoryPaths());
    }

    public function categoryExists(int $categoryId): bool
    {
        return $categoryId > 0 && isset($this->getCategoryPaths()[$categoryId]);
    }

    public function productExists(int $productId): bool
    {
        if ($productId <= 0) {
            return false;
        }
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return false;
        }
        $adapter = $resource->getConnection('core_read');
        return (bool) $adapter->fetchOne(
            $adapter->select()
                ->from($resource->getTableName('catalog/product'), ['entity_id'])
                ->where('entity_id = ?', $productId)
                ->limit(1),
        );
    }

    /**
     * Transform comma-separated ids string into array
     *
     * @return array<int|string, mixed>
     */
    public function explodeIds(mixed $ids, string $separator = ','): array
    {
        if (empty($ids) && $ids !== 0 && $ids !== '0') {
            return [];
        }
        if (!is_array($ids)) {
            return explode($separator, (string) $ids);
        }
        return $ids;
    }

    /**
     * Normalize a list of positive numeric ids from any common input form.
     *
     * @return list<int>
     */
    public function normalizeIdList(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }
        if (!is_array($value)) {
            $value = [$value];
        }
        $ids = [];
        foreach ($value as $id) {
            if (is_array($id)) {
                $ids = array_merge($ids, $this->normalizeIdList($id));
                continue;
            }
            if (is_int($id) || (is_string($id) && ctype_digit(trim($id)))) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Resolve the store view IDs of a target entity of Maho_ContentVersion.
     *
     * @return list<int>|null null when the entity type is unknown or the entity does not exist
     */
    public function getContentVersionEntityStoreIds(string $entityType, int $entityId): ?array
    {
        if ($entityId <= 0) {
            return null;
        }

        switch ($entityType) {
            case 'cms_page':
                $page = Mage::getModel('cms/page');
                if (!$page instanceof Mage_Cms_Model_Page) {
                    return null;
                }
                $resource = $page->getResource();
                if (!$resource instanceof Mage_Cms_Model_Resource_Page) {
                    return null;
                }
                $resource->load($page, $entityId);
                if (!$page->getId()) {
                    return null;
                }
                return array_map(intval(...), $resource->lookupStoreIds($entityId));

            case 'cms_block':
                $block = Mage::getModel('cms/block');
                if (!$block instanceof Mage_Cms_Model_Block) {
                    return null;
                }
                $resource = $block->getResource();
                if (!$resource instanceof Mage_Cms_Model_Resource_Block) {
                    return null;
                }
                $resource->load($block, $entityId);
                if (!$block->getId()) {
                    return null;
                }
                return array_map(intval(...), $resource->lookupStoreIds($entityId));

            case 'blog_post':
                if (!Mage::helper('core')->isModuleEnabled('Maho_Blog')) {
                    return null;
                }
                $post = Mage::getModel('blog/post');
                if (!$post instanceof Maho_Blog_Model_Post) {
                    return null;
                }
                $resource = $post->getResource();
                if (!$resource instanceof Maho_Blog_Model_Resource_Post) {
                    return null;
                }
                $resource->load($post, $entityId);
                if (!$post->getId()) {
                    return null;
                }
                return array_map(intval(...), $resource->lookupStoreIds($entityId));

            default:
                return null;
        }
    }
}
