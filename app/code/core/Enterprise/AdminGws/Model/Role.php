<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Permissions checker
 */
class Enterprise_AdminGws_Model_Role extends Maho\DataObject
{
    public const string SCOPE_ALL = 'all';
    public const string SCOPE_WEBSITE = 'website';
    public const string SCOPE_STORE_GROUP = 'store_group';
    public const string SCOPE_STORE_VIEW = 'store_view';

    public const string PRODUCT_MODE_ALL = 'all';
    public const string PRODUCT_MODE_SELECTED = 'selected';
    public const string PRODUCT_MODE_OWN = 'own';
    public const string PRODUCT_MODE_ROLE = 'role';

    public const string CATEGORY_MODE_ALL = 'all';
    public const string CATEGORY_MODE_SELECTED = 'selected';

    public const string ATTRIBUTE_MODE_ALL = 'all';
    public const string ATTRIBUTE_MODE_SELECTED = 'selected';

    public const string ROLE_MODE_ALL = 'all';
    public const string ROLE_MODE_SELECTED = 'selected';

    private const array ATTRIBUTE_MODE_FIELDS = [
        'catalog_product' => 'gws_attribute_mode',
        'cms_page' => 'gws_cms_page_attribute_mode',
        'blog_post' => 'gws_blog_post_attribute_mode',
        'blog_category' => 'gws_blog_category_attribute_mode',
    ];

    private const array ATTRIBUTE_DATA_KEYS = [
        'catalog_product' => 'gws_attributes',
        'cms_page' => 'gws_cms_page_attributes',
        'blog_post' => 'gws_blog_post_attributes',
        'blog_category' => 'gws_blog_category_attributes',
    ];

    /**
     * Store ACL role model instance
     */
    protected ?Mage_Admin_Model_Roles $_adminRole = null;

    /**
     * Storage for disallowed website ids
     *
     * @var array<int|string>
     */
    protected array $_disallowedWebsiteIds = [];

    /**
     * Storage for disallowed stores
     *
     * @var list<Mage_Core_Model_Store>
     */
    protected array $_disallowedStores = [];

    /**
     * Storage for disallowed store ids
     *
     * @var list<int|string>
     */
    protected array $_disallowedStoreIds = [];

    /**
     * Storage for disallowed store group ids
     *
     * @var list<int|string>
     */
    protected array $_disallowedStoreGroupIds = [];

    /**
     * Storage for disallowed store groups
     *
     * @var list<Mage_Core_Model_Store_Group>
     */
    protected array $_disallowedStoreGroups = [];

    /**
     * Storage for categories which are used in allowed store groups
     *
     * @var array<int|string, string>|null
     */
    protected ?array $_allowedRootCategories = null;

    /**
     * Storage for categories which are not used in disallowed store groups
     *
     * @var array<int|string, string>|null
     */
    protected ?array $_exclusiveRootCategories = null;

    /**
     * Storage for exclusive checked categories using category path as key
     *
     * @var array<string, bool>
     */
    protected array $_exclusiveAccessToCategory = [];

    /**
     * @var array{editable: list<int>, visible: list<int>}|null
     */
    private ?array $_categorySelectionSets = null;

    /**
     * Set ACL role and determine its limitations
     */
    public function setAdminRole(?Mage_Admin_Model_Roles $role): void
    {
        $this->_adminRole = $role;
        $this->_disallowedWebsiteIds = [];
        $this->_disallowedStores = [];
        $this->_disallowedStoreIds = [];
        $this->_disallowedStoreGroupIds = [];
        $this->_disallowedStoreGroups = [];
        $this->_allowedRootCategories = null;
        $this->_exclusiveRootCategories = null;
        $this->_exclusiveAccessToCategory = [];
        $this->_categorySelectionSets = null;

        if ($role) {
            foreach (Mage::app()->getWebsites(true) as $websiteId => $website) {
                if (!in_array($websiteId, $this->getRelevantWebsiteIds())) {
                    $this->_disallowedWebsiteIds[] = $websiteId;
                }
            }
            foreach (Mage::app()->getStores(true) as $storeId => $store) {
                if (!in_array($storeId, $this->getStoreIds())) {
                    $this->_disallowedStores[] = $store;
                    $this->_disallowedStoreIds[] = $storeId;
                }
            }
            foreach (Mage::app()->getGroups(true) as $groupId => $group) {
                if (!in_array($groupId, $this->getStoreGroupIds())) {
                    $this->_disallowedStoreGroups[] = $group;
                    $this->_disallowedStoreGroupIds[] = $groupId;
                }
            }
        }
    }

    /**
     * Retrieve a normalized array value stored on the admin role.
     *
     * @return list<mixed>
     */
    private function getRoleArray(string $key): array
    {
        if (!$this->_adminRole) {
            return [];
        }
        $value = $this->_adminRole->getData($key);
        if (is_array($value)) {
            return array_values($value);
        }
        if (is_string($value) && $value !== '') {
            return explode(',', $value);
        }
        return [];
    }

    /**
     * Check whether GWS permissions are applicable
     */
    public function getIsAll(): bool
    {
        if ($this->_adminRole) {
            return (bool) (int) $this->_adminRole->getData('gws_is_all');
        }

        return true;
    }

    /**
     * Get the effective scope mode.
     */
    public function getScopeMode(): string
    {
        if (!$this->_adminRole) {
            return self::SCOPE_ALL;
        }
        $mode = (string) $this->_adminRole->getData('gws_scope_mode');
        if (in_array($mode, [
            self::SCOPE_ALL,
            self::SCOPE_WEBSITE,
            self::SCOPE_STORE_GROUP,
            self::SCOPE_STORE_VIEW,
        ], true)) {
            return $mode;
        }
        if ($this->getIsAll()) {
            return self::SCOPE_ALL;
        }
        if (!empty($this->getWebsiteIds())) {
            return self::SCOPE_WEBSITE;
        }
        if (!empty($this->getStoreViewIds())) {
            return self::SCOPE_STORE_VIEW;
        }
        return self::SCOPE_STORE_GROUP;
    }

    /**
     * Checks whether GWS permissions on website level
     */
    public function getIsWebsiteLevel(): bool
    {
        if ($this->getIsAll()) {
            return true;
        }
        if ($this->getScopeMode() === self::SCOPE_STORE_VIEW) {
            return false;
        }
        return !empty($this->getWebsiteIds());
    }

    /**
     * Checks whether GWS permissions on store view level
     */
    public function getIsStoreViewLevel(): bool
    {
        return $this->getScopeMode() === self::SCOPE_STORE_VIEW;
    }

    /**
     * Checks whether GWS permissions on store level
     */
    public function getIsStoreLevel(): bool
    {
        return empty($this->getWebsiteIds());
    }

    /**
     * Access to the underlying core admin role model.
     */
    public function getAdminRole(): ?Mage_Admin_Model_Roles
    {
        return $this->_adminRole;
    }

    /**
     * Get explicitly selected store view ids.
     *
     * @return list<int|string>
     */
    public function getStoreViewIds(): array
    {
        return $this->getRoleArray('gws_store_views');
    }

    /**
     * @return list<int>
     */
    private function _getRoleIdList(string $key): array
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$this->_adminRole || !$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        return $helper->normalizeIdList($this->_adminRole->getData($key));
    }

    public function getRoleMode(): string
    {
        if (!$this->_adminRole) {
            return self::ROLE_MODE_ALL;
        }
        $mode = (string) $this->_adminRole->getData('gws_role_mode');
        if ($mode === self::ROLE_MODE_SELECTED || $mode === self::ROLE_MODE_ALL) {
            return $mode;
        }
        return $this->getAllowedRoleIds() !== [] ? self::ROLE_MODE_SELECTED : self::ROLE_MODE_ALL;
    }

    public function getRoleAccessMode(): string
    {
        return $this->getRoleMode();
    }

    public function hasAdminRoleRestrictions(): bool
    {
        return $this->getRoleMode() === self::ROLE_MODE_SELECTED;
    }

    public function hasRoleAccessRestrictions(): bool
    {
        return $this->hasAdminRoleRestrictions();
    }

    /**
     * @return list<int>
     */
    public function getAllowedRoleIds(): array
    {
        if (!$this->_adminRole) {
            return [];
        }
        foreach (['gws_allowed_roles', 'gws_roles', 'gws_allowed_role_ids'] as $key) {
            $ids = $this->_getRoleIdList($key);
            if ($ids !== []) {
                return $ids;
            }
        }
        return [];
    }

    /**
     * @return list<int>
     */
    public function getAllowedAdminRoleIds(): array
    {
        return $this->getAllowedRoleIds();
    }

    /**
     * @return list<int>
     */
    public function getAllowedRoles(): array
    {
        return $this->getAllowedRoleIds();
    }

    public function isAdminRoleAllowed(int|string $roleId): bool
    {
        if (!$this->hasAdminRoleRestrictions()) {
            return true;
        }
        $roleId = (int) $roleId;
        return $roleId > 0 && in_array($roleId, $this->getAllowedRoleIds(), true);
    }

    public function canAccessAdminRole(int|string $roleId): bool
    {
        return $this->isAdminRoleAllowed($roleId);
    }

    public function canManageAdminRole(int|string $roleId): bool
    {
        $roleId = (int) $roleId;
        if ($roleId <= 0 || !$this->isAdminRoleAllowed($roleId)) {
            return false;
        }
        if (!$this->getIsAll()) {
            $resource = Mage::getResourceModel('enterprise_admingws/collections');
            if ($resource instanceof Enterprise_AdminGws_Model_Resource_Collections
                && in_array($roleId, $resource->getRolesOutsideLimitedScope(
                    $this->getIsAll(),
                    $this->getWebsiteIds(),
                    $this->getStoreGroupIds(),
                ), true)
            ) {
                return false;
            }
        }
        return true;
    }

    public function canAssignAdminRole(int|string $roleId): bool
    {
        return $this->canManageAdminRole($roleId);
    }

    public function canManageRole(int|string $roleId): bool
    {
        return $this->canManageAdminRole($roleId);
    }

    /**
     * @return list<int>
     */
    public function getAllowedAdminUsers(): array
    {
        return $this->getAllowedAdminUserIds();
    }

    /**
     * @return list<int>
     */
    public function getAllowedAdminUserIds(): array
    {
        if (!$this->hasAdminRoleRestrictions()) {
            $helper = Mage::helper('enterprise_admingws');
            return $helper instanceof Enterprise_AdminGws_Helper_Data
                ? array_map(intval(...), array_keys($helper->getAdminUserNames()))
                : [];
        }
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        return $helper->getAdminUserIdsByRoleIds($this->getAllowedRoleIds());
    }

    public function canManageAdminUser(int|string $userId): bool
    {
        $userId = (int) $userId;
        if (!$this->hasAdminRoleRestrictions()) {
            return true;
        }
        if ($userId <= 0) {
            return true;
        }
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return true;
        }
        $roleIds = $helper->getAdminUserRoleIds($userId);
        if ($roleIds === []) {
            return false;
        }
        return array_intersect($roleIds, $this->getAllowedRoleIds()) !== [];
    }

    public function canManageUser(int|string $userId): bool
    {
        return $this->canManageAdminUser($userId);
    }

    public function getProductMode(): string
    {
        if (!$this->_adminRole) {
            return self::PRODUCT_MODE_ALL;
        }
        $mode = (string) $this->_adminRole->getData('gws_product_mode');
        if (in_array($mode, [
            self::PRODUCT_MODE_ALL,
            self::PRODUCT_MODE_SELECTED,
            self::PRODUCT_MODE_OWN,
            self::PRODUCT_MODE_ROLE,
        ], true)) {
            return $mode;
        }
        return $this->getSelectedProductIds() !== [] ? self::PRODUCT_MODE_SELECTED : self::PRODUCT_MODE_ALL;
    }

    public function getCategoryMode(): string
    {
        if (!$this->_adminRole) {
            return self::CATEGORY_MODE_ALL;
        }
        $mode = (string) $this->_adminRole->getData('gws_category_mode');
        if ($mode === self::CATEGORY_MODE_SELECTED || $mode === self::CATEGORY_MODE_ALL) {
            return $mode;
        }
        return $this->getSelectedCategoryIds() !== [] ? self::CATEGORY_MODE_SELECTED : self::CATEGORY_MODE_ALL;
    }

    public function getAttributeMode(): string
    {
        return $this->getAttributeModeForEntity('catalog_product');
    }

    public function getCmsPageAttributeMode(): string
    {
        return $this->getAttributeModeForEntity('cms_page');
    }

    public function getBlogPostAttributeMode(): string
    {
        return $this->getAttributeModeForEntity('blog_post');
    }

    public function getBlogCategoryAttributeMode(): string
    {
        return $this->getAttributeModeForEntity('blog_category');
    }

    public function getAttributeModeForEntity(string $entityType): string
    {
        if (!$this->_adminRole) {
            return self::ATTRIBUTE_MODE_ALL;
        }
        $field = self::ATTRIBUTE_MODE_FIELDS[$entityType] ?? null;
        if ($field === null) {
            return self::ATTRIBUTE_MODE_ALL;
        }
        $mode = (string) $this->_adminRole->getData($field);
        if ($mode === self::ATTRIBUTE_MODE_SELECTED || $mode === self::ATTRIBUTE_MODE_ALL) {
            return $mode;
        }
        return $this->getSelectedAttributeIdsForEntity($entityType) !== []
            ? self::ATTRIBUTE_MODE_SELECTED
            : self::ATTRIBUTE_MODE_ALL;
    }

    public function getLimitOrders(): bool
    {
        return $this->_getLimitSetting('gws_limit_orders');
    }

    public function getLimitInvoices(): bool
    {
        return $this->_getLimitSetting('gws_limit_invoices');
    }

    public function getLimitShipments(): bool
    {
        return $this->_getLimitSetting('gws_limit_shipments');
    }

    public function getLimitMemos(): bool
    {
        return $this->_getLimitSetting('gws_limit_memos');
    }

    private function _getLimitSetting(string $field): bool
    {
        if (!$this->_adminRole) {
            return true;
        }
        $value = $this->_adminRole->getData($field);
        if ($value === null || $value === '') {
            return true;
        }
        return (bool) (int) $value;
    }

    /**
     * @return list<int>
     */
    public function getSelectedProductIds(): array
    {
        return $this->_getRoleIdList('gws_products');
    }

    /**
     * @return list<int>
     */
    public function getSelectedCategoryIds(): array
    {
        return $this->_getRoleIdList('gws_categories');
    }

    /**
     * @return list<int>
     */
    public function getSelectedAttributeIds(): array
    {
        return $this->getSelectedAttributeIdsForEntity('catalog_product');
    }

    /**
     * @return list<int>
     */
    public function getSelectedCmsPageAttributeIds(): array
    {
        return $this->getSelectedAttributeIdsForEntity('cms_page');
    }

    /**
     * @return list<int>
     */
    public function getSelectedBlogPostAttributeIds(): array
    {
        return $this->getSelectedAttributeIdsForEntity('blog_post');
    }

    /**
     * @return list<int>
     */
    public function getSelectedBlogCategoryAttributeIds(): array
    {
        return $this->getSelectedAttributeIdsForEntity('blog_category');
    }

    /**
     * @return list<int>
     */
    public function getSelectedAttributeIdsForEntity(string $entityType): array
    {
        $key = self::ATTRIBUTE_DATA_KEYS[$entityType] ?? null;
        if ($key === null) {
            return [];
        }
        return $this->_getRoleIdList($key);
    }

    /**
     * Whether any catalog-level access restriction is configured for this role.
     */
    public function hasCatalogRestrictions(): bool
    {
        return $this->getProductMode() !== self::PRODUCT_MODE_ALL
            || $this->getCategoryMode() !== self::CATEGORY_MODE_ALL
            || $this->getAttributeMode() !== self::ATTRIBUTE_MODE_ALL;
    }

    /**
     * Category IDs that may be viewed/navigated (selected subtrees plus automatically added parents).
     *
     * @return list<int>
     */
    public function getAllowedCategoryIds(): array
    {
        return $this->_getCategoryAccessSets()['visible'];
    }

    /**
     * Category IDs that may be edited/deleted (selected categories and all their descendants).
     *
     * @return list<int>
     */
    public function getEditableCategoryIds(): array
    {
        return $this->_getCategoryAccessSets()['editable'];
    }

    /**
     * @return array{editable: list<int>, visible: list<int>}
     */
    private function _getCategoryAccessSets(): array
    {
        if ($this->_categorySelectionSets !== null) {
            return $this->_categorySelectionSets;
        }
        $editable = [];
        $visible = [];
        if ($this->getCategoryMode() === self::CATEGORY_MODE_SELECTED) {
            $selected = array_fill_keys($this->getSelectedCategoryIds(), true);
            $helper = Mage::helper('enterprise_admingws');
            $paths = $helper instanceof Enterprise_AdminGws_Helper_Data ? $helper->getCategoryPaths() : [];
            foreach ($paths as $categoryId => $path) {
                $segments = array_values(array_filter(explode('/', trim($path, '/')), static fn(string $s): bool => $s !== ''));
                foreach ($segments as $segment) {
                    if (isset($selected[(int) $segment])) {
                        $editable[$categoryId] = true;
                        foreach ($segments as $ancestorId) {
                            $visible[(int) $ancestorId] = true;
                        }
                        break;
                    }
                }
            }
        }
        ksort($editable);
        ksort($visible);
        return $this->_categorySelectionSets = [
            'editable' => array_map(intval(...), array_keys($editable)),
            'visible' => array_map(intval(...), array_keys($visible)),
        ];
    }

    public function resetCategorySelectionCache(): void
    {
        $this->_categorySelectionSets = null;
        $this->_exclusiveAccessToCategory = [];
    }

    public function hasCategoryAccess(int|string $categoryId): bool
    {
        if ($this->getCategoryMode() !== self::CATEGORY_MODE_SELECTED) {
            return true;
        }
        return in_array((int) $categoryId, $this->getAllowedCategoryIds(), true);
    }

    public function getFirstAllowedCategoryId(): ?int
    {
        if ($this->getCategoryMode() === self::CATEGORY_MODE_SELECTED) {
            $ids = $this->getEditableCategoryIds();
            return $ids[0] ?? null;
        }
        $roots = $this->getAllowedRootCategories();
        $firstRoot = array_key_first($roots);
        return $firstRoot !== null ? (int) $firstRoot : null;
    }

    /**
     * @return list<int>
     */
    public function getRestrictedProductAttributeIds(): array
    {
        return $this->getRestrictedAttributeIdsForEntity('catalog_product');
    }

    /**
     * @return list<string>
     */
    public function getRestrictedProductAttributeCodes(): array
    {
        return $this->getRestrictedAttributeCodesForEntity('catalog_product');
    }

    /**
     * @return list<int>
     */
    public function getRestrictedAttributeIdsForEntity(string $entityType): array
    {
        if ($this->getAttributeModeForEntity($entityType) !== self::ATTRIBUTE_MODE_SELECTED) {
            return [];
        }
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        $allowed = array_fill_keys($this->getSelectedAttributeIdsForEntity($entityType), true);
        $restricted = [];
        foreach ($helper->getSelectableAttributeIdsForEntity($entityType) as $attributeId) {
            if (!isset($allowed[$attributeId])) {
                $restricted[] = $attributeId;
            }
        }
        return $restricted;
    }

    /**
     * @return list<string>
     */
    public function getRestrictedAttributeCodesForEntity(string $entityType): array
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        $definitions = $helper->getEntityAttributeDefinitions($entityType);
        $codes = [];
        foreach ($this->getRestrictedAttributeIdsForEntity($entityType) as $attributeId) {
            if (isset($definitions[$attributeId])) {
                $codes[] = $definitions[$attributeId]['attribute_code'];
            }
        }
        return array_values(array_unique($codes));
    }

    /**
     * @return list<string>
     */
    public function getAllowedProductAttributeCodes(): array
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        if ($this->getAttributeMode() !== self::ATTRIBUTE_MODE_SELECTED) {
            return array_values(array_unique(array_filter(
                array_map(
                    static fn(array $definition): string => $definition['attribute_code'],
                    $helper->getProductAttributeDefinitions(),
                ),
                static fn(string $code): bool => $code !== '',
            )));
        }
        $codes = [];
        foreach ($this->getSelectedAttributeIds() as $attributeId) {
            $code = $helper->getProductAttributeCodeById($attributeId);
            if ($code !== null) {
                $codes[] = $code;
            }
        }
        return array_values(array_unique($codes));
    }

    /**
     * @return list<int>
     */
    public function getRestrictedProductAttributeSetIds(): array
    {
        $helper = Mage::helper('enterprise_admingws');
        return $helper instanceof Enterprise_AdminGws_Helper_Data
            ? $helper->getRestrictedProductAttributeSetIds()
            : [];
    }

    /**
     * @return list<int>
     */
    public function getAllowedProductAttributeSetIds(): array
    {
        $helper = Mage::helper('enterprise_admingws');
        return $helper instanceof Enterprise_AdminGws_Helper_Data
            ? $helper->getAllowedProductAttributeSetIds()
            : [];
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
    public function getAllowedAttributeSetIds(): array
    {
        return $this->getAllowedProductAttributeSetIds();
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
    public function getAllowedSetIds(): array
    {
        return $this->getAllowedProductAttributeSetIds();
    }

    public function isProductAttributeSetAllowed(int $setId): bool
    {
        $helper = Mage::helper('enterprise_admingws');
        return $helper instanceof Enterprise_AdminGws_Helper_Data
            ? $helper->isProductAttributeSetAllowed($setId)
            : true;
    }

    public function hasAllowedProductAttributeSets(): bool
    {
        $helper = Mage::helper('enterprise_admingws');
        return $helper instanceof Enterprise_AdminGws_Helper_Data
            ? $helper->hasAllowedProductAttributeSets()
            : true;
    }

    public function isProductAttributeAllowed(int|string $attribute): bool
    {
        return $this->isAttributeAllowedForEntity('catalog_product', $attribute);
    }

    public function isAttributeAllowedForEntity(string $entityType, int|string $attribute): bool
    {
        if ($this->getAttributeModeForEntity($entityType) !== self::ATTRIBUTE_MODE_SELECTED) {
            return true;
        }
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return true;
        }
        $definitions = $helper->getEntityAttributeDefinitions($entityType);
        $selectable = array_fill_keys($helper->getSelectableAttributeIdsForEntity($entityType), true);
        $attributeId = is_numeric($attribute)
            ? (int) $attribute
            : $helper->getAttributeIdByCodeForEntity($entityType, (string) $attribute);
        if (!$attributeId || !isset($definitions[$attributeId]) || !isset($selectable[$attributeId])) {
            return true;
        }
        return in_array($attributeId, $this->getSelectedAttributeIdsForEntity($entityType), true);
    }

    public function getCurrentAdminUserId(): int
    {
        $helper = Mage::helper('enterprise_admingws');
        return $helper instanceof Enterprise_AdminGws_Helper_Data ? $helper->getCurrentAdminUserId() : 0;
    }

    /**
     * @return list<int>
     */
    public function getCurrentRoleUserIds(): array
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        $roleId = $this->_adminRole?->getId() ? (int) $this->_adminRole->getId() : 0;
        if ($roleId > 0) {
            $ids = $helper->getAdminRoleUserIds($roleId);
            if ($ids !== []) {
                return $ids;
            }
        }
        $userId = $helper->getCurrentAdminUserId();
        return $userId > 0 ? [$userId] : [];
    }

    public function canAccessProduct(Mage_Catalog_Model_Product $product): bool
    {
        $mode = $this->getProductMode();
        if ($mode === self::PRODUCT_MODE_ALL) {
            return true;
        }
        $productId = (int) $product->getId();
        if ($mode === self::PRODUCT_MODE_SELECTED) {
            return $productId <= 0 || in_array($productId, $this->getSelectedProductIds(), true);
        }
        $ownerId = (int) $product->getData(Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE);
        if ($mode === self::PRODUCT_MODE_OWN) {
            $userId = $this->getCurrentAdminUserId();
            return $userId > 0 && $ownerId === $userId;
        }
        if ($mode === self::PRODUCT_MODE_ROLE) {
            $userIds = $this->getCurrentRoleUserIds();
            return $userIds !== [] && in_array($ownerId, $userIds, true);
        }
        return true;
    }

    /**
     * Get allowed store ids from core admin role object
     *
     * @return list<int|string>
     */
    public function getStoreIds(): array
    {
        $ids = $this->getRoleArray('gws_stores');
        if ($ids === [] && $this->getScopeMode() === self::SCOPE_STORE_VIEW) {
            $ids = $this->getStoreViewIds();
        }
        return $ids;
    }

    /**
     * Set allowed store ids for the core admin role object in session
     *
     * @param array<int|string> $value
     */
    public function setStoreIds(array $value): static
    {
        if ($this->_adminRole) {
            $this->_adminRole->setData('gws_stores', array_values($value));
        }

        return $this;
    }

    /**
     * Get allowed store group ids from core admin role object
     *
     * @return list<int|string>
     */
    public function getStoreGroupIds(): array
    {
        $ids = $this->getRoleArray('gws_store_groups');
        if ($ids === [] && $this->getScopeMode() === self::SCOPE_STORE_VIEW) {
            $storeMap = $this->_getStoreScopeMap();
            foreach ($this->getStoreViewIds() as $storeId) {
                $info = $storeMap[(int) $storeId] ?? null;
                if ($info !== null && $info['group_id'] > 0) {
                    $ids[] = $info['group_id'];
                }
            }
            $ids = array_values(array_unique($ids));
        }
        return $ids;
    }

    /**
     * Set allowed store group ids for the core admin role object in session
     *
     * @param array<int|string> $value
     */
    public function setStoreGroupIds(array $value): static
    {
        if ($this->_adminRole) {
            $this->_adminRole->setData('gws_store_groups', array_values($value));
        }

        return $this;
    }

    /**
     * Get allowed website ids from core admin role object
     *
     * @return list<int|string>
     */
    public function getWebsiteIds(): array
    {
        $ids = $this->getRoleArray('gws_websites');
        if ($ids === [] && $this->getIsAll()) {
            $helper = Mage::helper('enterprise_admingws');
            if ($helper instanceof Enterprise_AdminGws_Helper_Data) {
                $ids = $helper->getWebsiteIds();
            }
        }
        return $ids;
    }

    /**
     * Get website ids of allowed store groups
     *
     * @return list<int|string>
     */
    public function getRelevantWebsiteIds(): array
    {
        $ids = $this->getRoleArray('gws_relevant_websites');
        if ($ids === [] && $this->getScopeMode() === self::SCOPE_STORE_VIEW) {
            $storeMap = $this->_getStoreScopeMap();
            foreach ($this->getStoreViewIds() as $storeId) {
                $info = $storeMap[(int) $storeId] ?? null;
                if ($info !== null && $info['website_id'] > 0) {
                    $ids[] = $info['website_id'];
                }
            }
            $ids = array_values(array_unique($ids));
        } elseif ($ids === [] && $this->getIsAll()) {
            $ids = $this->getWebsiteIds();
        }
        return $ids;
    }

    /**
     * @return array<int, array{group_id: int, website_id: int}>
     */
    private function _getStoreScopeMap(): array
    {
        $helper = Mage::helper('enterprise_admingws');
        return $helper instanceof Enterprise_AdminGws_Helper_Data ? $helper->getStoreScopeMap() : [];
    }

    /**
     * Get website IDs that are not allowed
     *
     * @return array<int|string>
     */
    public function getDisallowedWebsiteIds(): array
    {
        return $this->_disallowedWebsiteIds;
    }

    /**
     * Get store IDs that are not allowed
     *
     * @return list<int|string>
     */
    public function getDisallowedStoreIds(): array
    {
        $result = [];

        foreach ($this->_disallowedStores as $store) {
            $result[] = $store->getId();
        }

        return $result;
    }

    /**
     * Get stores that are not allowed
     *
     * @return list<Mage_Core_Model_Store>
     */
    public function getDisallowedStores(): array
    {
        return $this->_disallowedStores;
    }

    /**
     * Get root categories that are allowed in current permissions scope
     *
     * @return array<int|string, string>
     */
    public function getAllowedRootCategories(): array
    {
        if (!$this->getIsAll() && $this->_allowedRootCategories === null) {
            $this->_allowedRootCategories = [];

            $categoryIds = [];
            foreach ($this->getStoreGroupIds() as $groupId) {
                $group = $this->getGroup($groupId);
                if ($group) {
                    $categoryIds[] = $group->getRootCategoryId();
                }
            }

            if ($categoryIds) {
                $collection = Mage::getResourceModel('catalog/category_collection');
                if ($collection instanceof Mage_Catalog_Model_Resource_Category_Collection) {
                    foreach ($collection->addIdFilter($categoryIds) as $category) {
                        $this->_allowedRootCategories[$category->getId()] = (string) $category->getPath();
                    }
                }
            }
        }

        return $this->_allowedRootCategories ?? [];
    }

    /**
     * Get root categories that are allowed in current permissions scope
     *
     * @return array<int|string, string>
     */
    public function getExclusiveRootCategories(): array
    {
        if (!$this->getIsAll() && $this->_exclusiveRootCategories === null) {
            $this->_exclusiveRootCategories = $this->getAllowedRootCategories();
            foreach ($this->_disallowedStoreGroups as $group) {
                $catId = $group->getRootCategoryId();

                $pos = array_search($catId, array_keys($this->_exclusiveRootCategories));
                if ($pos !== false) {
                    unset($this->_exclusiveRootCategories[$catId]);
                }
            }
        }

        return $this->_exclusiveRootCategories ?? [];
    }

    /**
     * Check if current user has exclusive access to specified category (by path)
     */
    public function hasExclusiveCategoryAccess(string $categoryPath): bool
    {
        if (!isset($this->_exclusiveAccessToCategory[$categoryPath])) {
            $result = true;
            $categoryPathArray = explode('/', $categoryPath);
            $categoryId = (int) end($categoryPathArray);
            if ($this->getCategoryMode() === self::CATEGORY_MODE_SELECTED) {
                $result = in_array($categoryId, $this->getEditableCategoryIds(), true);
            }

            if ($result && !$this->getIsAll()) {
                if (count($categoryPathArray) < 2) {
                    $result = false;
                } elseif (count(array_intersect(
                    $categoryPathArray,
                    array_keys($this->getExclusiveRootCategories()),
                )) === 0) {
                    $result = false;
                }
            }
            $this->_exclusiveAccessToCategory[$categoryPath] = $result;
        }

        return $this->_exclusiveAccessToCategory[$categoryPath];
    }

    /**
     * Check whether specified website ID is allowed
     *
     * @param int|string|array<int|string>|null $websiteId
     */
    public function hasWebsiteAccess(int|string|array|null $websiteId, bool $isExplicit = false): bool
    {
        $websitesToCompare = $this->getRelevantWebsiteIds();
        if ($isExplicit) {
            $websitesToCompare = $this->getWebsiteIds();
        }
        if (is_array($websiteId)) {
            return count(array_intersect($websiteId, $websitesToCompare)) > 0;
        }
        if ($websiteId === null) {
            return false;
        }
        return in_array($websiteId, $websitesToCompare);
    }

    /**
     * Check whether specified store ID is allowed
     *
     * @param int|string|array<int|string>|null $storeId
     */
    public function hasStoreAccess(int|string|array|null $storeId): bool
    {
        if (is_array($storeId)) {
            return count(array_intersect($storeId, $this->getStoreIds())) > 0;
        }
        if ($storeId === null) {
            return false;
        }
        return in_array($storeId, $this->getStoreIds());
    }

    /**
     * Check whether specified store group ID is allowed
     *
     * @param int|string|array<int|string>|null $storeGroupId
     */
    public function hasStoreGroupAccess(int|string|array|null $storeGroupId): bool
    {
        if (is_array($storeGroupId)) {
            return count(array_intersect($storeGroupId, $this->getStoreGroupIds())) > 0;
        }
        if ($storeGroupId === null) {
            return false;
        }
        return in_array($storeGroupId, $this->getStoreGroupIds());
    }

    /**
     * Check whether website access is exclusive
     *
     * @param array<int|string> $websiteIds
     */
    public function hasExclusiveAccess(array $websiteIds): bool
    {
        return $this->getIsAll()
            || (count(array_intersect($this->getWebsiteIds(), $websiteIds)) === count($websiteIds)
                && $this->getIsWebsiteLevel());
    }

    /**
     * Websites whose gift cards this role may manage.
     *
     * Gift cards are website-scoped entities. Store view roles may manage cards whose websites contain
     * their selected store views, while legacy store-group roles remain read-only.
     *
     * @return list<int>
     */
    public function getManageableGiftcardWebsiteIds(): array
    {
        if ($this->getIsAll()) {
            $helper = Mage::helper('enterprise_admingws');
            return $helper instanceof Enterprise_AdminGws_Helper_Data ? $helper->getWebsiteIds() : [];
        }
        return match ($this->getScopeMode()) {
            self::SCOPE_STORE_VIEW => array_values(array_filter(
                array_map(intval(...), $this->getRelevantWebsiteIds()),
                static fn(int $websiteId): bool => $websiteId > 0,
            )),
            self::SCOPE_WEBSITE => array_values(array_filter(
                array_map(intval(...), $this->getWebsiteIds()),
                static fn(int $websiteId): bool => $websiteId > 0,
            )),
            default => [],
        };
    }

    public function hasManageableGiftcardWebsites(): bool
    {
        return $this->getIsAll() || $this->getManageableGiftcardWebsiteIds() !== [];
    }

    /**
     * @param array<int|string> $websiteIds
     */
    public function canManageGiftcardWebsites(array $websiteIds): bool
    {
        if ($this->getIsAll()) {
            return true;
        }
        $websiteIds = array_values(array_unique(array_filter(
            array_map(intval(...), $websiteIds),
            static fn(int $websiteId): bool => $websiteId > 0,
        )));
        if ($websiteIds === []) {
            return false;
        }
        return array_diff($websiteIds, $this->getManageableGiftcardWebsiteIds()) === [];
    }

    /**
     * Check whether a gift card can be viewed by this role.
     *
     * @param array<int|string> $websiteIds
     */
    public function canViewGiftcardWebsites(array $websiteIds): bool
    {
        if ($this->getIsAll()) {
            return true;
        }
        if ($this->getIsStoreViewLevel()) {
            return $this->canManageGiftcardWebsites($websiteIds);
        }
        return $this->hasWebsiteAccess($websiteIds);
    }

    /**
     * Check whether store access is exclusive
     *
     * @param array<int|string> $storeIds
     */
    public function hasExclusiveStoreAccess(array $storeIds): bool
    {
        return $this->getIsAll()
            || (count(array_intersect($this->getStoreIds(), $storeIds)) === count($storeIds));
    }

    /**
     * Find a store group by id
     */
    public function getGroup(int|string $findGroupId): ?Mage_Core_Model_Store_Group
    {
        foreach (Mage::app()->getGroups() as $groupId => $group) {
            if ((string) $findGroupId === (string) $groupId && $group instanceof Mage_Core_Model_Store_Group) {
                return $group;
            }
        }
        return null;
    }
}
