<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Websites fieldset for admin roles edit tab
 */
class Enterprise_AdminGws_Block_Adminhtml_Permissions_Tab_Rolesedit_Gws extends Mage_Core_Block_Template
{
    /**
     * Check whether role assumes all websites permissions
     */
    public function getGwsIsAll(): bool
    {
        return $this->getRoleScopeMode() === Enterprise_AdminGws_Model_Role::SCOPE_ALL;
    }

    /**
     * Get the role object
     */
    public function getRole(): ?Mage_Admin_Model_Roles
    {
        $role = Mage::registry('current_role');
        return $role instanceof Mage_Admin_Model_Roles ? $role : null;
    }

    /**
     * Check an ability to create 'no website restriction' roles
     */
    public function canAssignGwsAll(): bool
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        return $role instanceof Enterprise_AdminGws_Model_Role && $role->getIsAll();
    }

    /**
     * Get the scope mode selected for the role being edited.
     */
    public function getRoleScopeMode(): string
    {
        $available = array_keys($this->getAvailableScopeModes());
        $role = $this->getRole();
        if ($role && $role->getId()) {
            $mode = (string) $role->getData('gws_scope_mode');
            if (in_array($mode, [
                Enterprise_AdminGws_Model_Role::SCOPE_ALL,
                Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
            ], true) && in_array($mode, $available, true)) {
                return $mode;
            }
            if ((bool) (int) $role->getData('gws_is_all') && in_array(
                Enterprise_AdminGws_Model_Role::SCOPE_ALL,
                $available,
                true,
            )) {
                return Enterprise_AdminGws_Model_Role::SCOPE_ALL;
            }
            if ($this->getRoleWebsiteIds() && in_array(Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE, $available, true)) {
                return Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE;
            }
            if ($this->getRoleStoreViewIds() && in_array(Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW, $available, true)) {
                return Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW;
            }
            if (in_array(Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP, $available, true)) {
                return Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP;
            }
        }
        if ($available !== []) {
            return $available[0];
        }
        return Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW;
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableScopeModes(): array
    {
        $actor = Mage::getSingleton('enterprise_admingws/role');
        if (!$actor instanceof Enterprise_AdminGws_Model_Role) {
            return [];
        }
        $modes = [
            Enterprise_AdminGws_Model_Role::SCOPE_ALL => $this->__('All'),
            Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE => $this->__('Websites'),
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP => $this->__('Store Groups'),
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW => $this->__('Store Views'),
        ];
        if ($actor->getIsAll()) {
            return $modes;
        }
        $scope = $actor->getScopeMode();
        $allowed = match ($scope) {
            Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE => [
                Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
            ],
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP => [
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
            ],
            default => [Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW],
        };
        $result = [];
        foreach ($allowed as $mode) {
            $result[$mode] = $modes[$mode];
        }
        return $result;
    }

    /**
     * @return list<int>
     */
    public function getRoleWebsiteIds(): array
    {
        return $this->_getRoleIdList('gws_websites');
    }

    /**
     * @return list<int>
     */
    public function getRoleStoreGroupIds(): array
    {
        return $this->_getRoleIdList('gws_store_groups');
    }

    /**
     * @return list<int>
     */
    public function getRoleStoreViewIds(): array
    {
        return $this->_getRoleIdList('gws_store_views');
    }

    /**
     * @return list<int>
     */
    private function _getRoleIdList(string $field): array
    {
        $role = $this->getRole();
        if (!$role) {
            return [];
        }
        $value = $role->getData($field);
        if (is_array($value)) {
            return array_values(array_filter(array_map(intval(...), $value), static fn(int $id): bool => $id > 0));
        }
        if (is_string($value) && $value !== '') {
            return array_values(array_filter(array_map(intval(...), explode(',', $value)), static fn(int $id): bool => $id > 0));
        }
        return [];
    }

    public function getProductMode(): string
    {
        $role = $this->getRole();
        $mode = $role ? (string) $role->getData('gws_product_mode') : '';
        if (in_array($mode, [
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE,
        ], true)) {
            return $mode;
        }
        return $this->getRoleProductIds() !== []
            ? Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED
            : Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL;
    }

    /**
     * @return array<string, string>
     */
    public function getProductModes(): array
    {
        return [
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL => $this->__('All Products'),
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED => $this->__('Selected Products'),
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN => $this->__('Own Created Products'),
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE => $this->__('Users in same role'),
        ];
    }

    public function getCategoryMode(): string
    {
        $role = $this->getRole();
        $mode = $role ? (string) $role->getData('gws_category_mode') : '';
        if ($mode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            || $mode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL
        ) {
            return $mode;
        }
        return $this->getRoleCategoryIds() !== []
            ? Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            : Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL;
    }

    /**
     * @return array<string, string>
     */
    public function getCategoryModes(): array
    {
        return [
            Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL => $this->__('All Categories'),
            Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED => $this->__('Selected Categories'),
        ];
    }

    public function getAttributeMode(): string
    {
        $role = $this->getRole();
        $mode = $role ? (string) $role->getData('gws_attribute_mode') : '';
        if ($mode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $mode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
        ) {
            return $mode;
        }
        return $this->getRoleAttributeIds() !== []
            ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL;
    }

    /**
     * @return array<string, string>
     */
    public function getAttributeModes(): array
    {
        return [
            Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL => $this->__('All Attributes'),
            Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED => $this->__('Selected Attributes'),
        ];
    }

    public function getCmsPageAttributeMode(): string
    {
        return $this->_getEntityAttributeMode('gws_cms_page_attribute_mode', 'getRoleCmsPageAttributeIds');
    }

    public function getBlogPostAttributeMode(): string
    {
        return $this->_getEntityAttributeMode('gws_blog_post_attribute_mode', 'getRoleBlogPostAttributeIds');
    }

    public function getBlogCategoryAttributeMode(): string
    {
        return $this->_getEntityAttributeMode('gws_blog_category_attribute_mode', 'getRoleBlogCategoryAttributeIds');
    }

    /**
     * @return array<string, string>
     */
    public function getContentAttributeModes(): array
    {
        return $this->getAttributeModes();
    }

    /**
     * @return list<int>
     */
    public function getRoleCmsPageAttributeIds(): array
    {
        return $this->_getRoleIdList('gws_cms_page_attributes');
    }

    /**
     * @return list<int>
     */
    public function getRoleBlogPostAttributeIds(): array
    {
        return $this->_getRoleIdList('gws_blog_post_attributes');
    }

    /**
     * @return list<int>
     */
    public function getRoleBlogCategoryAttributeIds(): array
    {
        return $this->_getRoleIdList('gws_blog_category_attributes');
    }

    /**
     * @return array<int, string>
     */
    public function getAssignableCmsPageAttributes(): array
    {
        return $this->_getAssignableAttributesForEntity('cms_page');
    }

    /**
     * @return array<int, string>
     */
    public function getAssignableBlogPostAttributes(): array
    {
        return $this->_getAssignableAttributesForEntity('blog_post');
    }

    /**
     * @return array<int, string>
     */
    public function getAssignableBlogCategoryAttributes(): array
    {
        return $this->_getAssignableAttributesForEntity('blog_category');
    }

    private function _getEntityAttributeMode(string $field, string $idsMethod): string
    {
        $role = $this->getRole();
        $mode = $role ? (string) $role->getData($field) : '';
        if ($mode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $mode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
        ) {
            return $mode;
        }
        return $this->{$idsMethod}() !== []
            ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL;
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
        $role = $this->getRole();
        if (!$role) {
            return true;
        }
        $value = $role->getData($field);
        if ($value === null || $value === '') {
            return true;
        }
        return (bool) (int) $value;
    }

    /**
     * @return list<int>
     */
    public function getRoleProductIds(): array
    {
        return $this->_getRoleIdList('gws_products');
    }

    /**
     * @return list<int>
     */
    public function getRoleCategoryIds(): array
    {
        return $this->_getRoleIdList('gws_categories');
    }

    /**
     * @return list<int>
     */
    public function getRoleAttributeIds(): array
    {
        return $this->_getRoleIdList('gws_attributes');
    }

    public function getRoleMode(): string
    {
        $available = $this->getAvailableRoleModes();
        $role = $this->getRole();
        $mode = $role ? (string) $role->getData('gws_role_mode') : '';
        if (($mode === Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL
                || $mode === Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED)
            && isset($available[$mode])
        ) {
            return $mode;
        }
        if ($mode === Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
            || (!$mode && $this->getRoleAllowedRoleIds() !== [])
        ) {
            return isset($available[Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED])
                ? Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
                : (string) array_key_first($available);
        }
        if ($available !== []) {
            return (string) array_key_first($available);
        }
        return Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL;
    }

    /**
     * @return array<string, string>
     */
    public function getRoleModes(): array
    {
        return [
            Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL => $this->__('All User Roles'),
            Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED => $this->__('Selected User Roles'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableRoleModes(): array
    {
        $modes = $this->getRoleModes();
        $actor = Mage::getSingleton('enterprise_admingws/role');
        if ($actor instanceof Enterprise_AdminGws_Model_Role && $actor->hasAdminRoleRestrictions()) {
            unset($modes[Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL]);
        }
        return $modes;
    }

    /**
     * @return list<int>
     */
    public function getRoleAllowedRoleIds(): array
    {
        return $this->_getRoleIdList('gws_allowed_roles');
    }

    /**
     * @return list<int>
     */
    public function getRoleAllowedAdminRoleIds(): array
    {
        return $this->getRoleAllowedRoleIds();
    }

    /**
     * @return array<int, string>
     */
    public function getAssignableAdminRoles(): array
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        $options = $helper->getAdminRoleOptions();
        $actor = Mage::getSingleton('enterprise_admingws/role');
        if (!$actor instanceof Enterprise_AdminGws_Model_Role) {
            return $options;
        }
        if ($actor->hasAdminRoleRestrictions()) {
            $allowed = array_fill_keys($actor->getAllowedRoleIds(), true);
            $options = array_filter(
                $options,
                static fn(int $roleId): bool => isset($allowed[$roleId]),
                ARRAY_FILTER_USE_KEY,
            );
        }
        if (!$actor->getIsAll()) {
            $resource = Mage::getResourceModel('enterprise_admingws/collections');
            if ($resource instanceof Enterprise_AdminGws_Model_Resource_Collections) {
                $outside = $resource->getRolesOutsideLimitedScope(
                    $actor->getIsAll(),
                    $actor->getWebsiteIds(),
                    $actor->getStoreGroupIds(),
                );
                $outsideMap = array_fill_keys($outside, true);
                $options = array_filter(
                    $options,
                    static fn(int $roleId): bool => !isset($outsideMap[$roleId]),
                    ARRAY_FILTER_USE_KEY,
                );
            }
        }
        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function getAssignableCategories(): array
    {
        $options = [];
        $collection = Mage::getResourceModel('catalog/category_collection');
        if (!$collection instanceof Mage_Catalog_Model_Resource_Category_Collection) {
            return [];
        }
        $collection->addAttributeToSelect('name');
        $collection->setOrder('path', 'ASC');
        $actor = Mage::getSingleton('enterprise_admingws/role');
        $actorHasCategoryRestriction = $actor instanceof Enterprise_AdminGws_Model_Role
            && $actor->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED;
        $actorEditable = $actorHasCategoryRestriction ? $actor->getEditableCategoryIds() : [];
        $actorRoots = $actor instanceof Enterprise_AdminGws_Model_Role && !$actor->getIsAll()
            ? $actor->getAllowedRootCategories()
            : [];
        foreach ($collection as $category) {
            $id = (int) $category->getId();
            if ($id <= 0 || $id === (int) Mage_Catalog_Model_Category::TREE_ROOT_ID) {
                continue;
            }
            if ($actorHasCategoryRestriction) {
                if (!in_array($id, $actorEditable, true)) {
                    continue;
                }
            } elseif ($actorRoots !== []) {
                $path = (string) $category->getPath();
                $allowed = false;
                foreach ($actorRoots as $rootPath) {
                    if ($path === $rootPath || str_starts_with($path, $rootPath . '/')) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    continue;
                }
            }
            $level = max(1, (int) $category->getLevel());
            $options[$id] = str_repeat('— ', $level) . (string) $category->getName();
        }
        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function getAssignableAttributes(): array
    {
        return $this->_getAssignableAttributesForEntity('catalog_product');
    }

    /**
     * @return array<int, string>
     */
    private function _getAssignableAttributesForEntity(string $entityType): array
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return [];
        }
        $actor = Mage::getSingleton('enterprise_admingws/role');
        $allowedIds = null;
        if ($actor instanceof Enterprise_AdminGws_Model_Role
            && $actor->getAttributeModeForEntity($entityType) === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
        ) {
            $allowedIds = array_fill_keys($actor->getSelectedAttributeIdsForEntity($entityType), true);
        }
        $selectable = array_fill_keys($helper->getSelectableAttributeIdsForEntity($entityType), true);
        $options = [];
        foreach ($helper->getEntityAttributeDefinitions($entityType) as $id => $definition) {
            if (!isset($selectable[$id])) {
                continue;
            }
            if ($allowedIds !== null && !isset($allowedIds[$id])) {
                continue;
            }
            $label = $definition['frontend_label'] !== ''
                ? $definition['frontend_label']
                : $definition['attribute_code'];
            $options[$id] = $label . ' (' . $definition['attribute_code'] . ')';
        }
        return $options;
    }

    /**
     * Gather disallowed store group ids and return them as Json
     */
    public function getDisallowedStoreGroupsJson(): string
    {
        $result = [];
        foreach ($this->_getWebsites() as $website) {
            $groups = $website->getGroups();
            if (!is_array($groups)) {
                continue;
            }
            foreach ($groups as $group) {
                $groupId = $group->getId();
                if (!$this->canAssignGwsAll() && $groupId !== null && !$this->_hasStoreGroupAccess($groupId)) {
                    $result[(int) $groupId] = (int) $groupId;
                }
            }
        }
        return $this->_jsonEncode($result);
    }

    /**
     * Returns the websites
     *
     * @return array<int|string, Mage_Core_Model_Website>
     */
    protected function _getWebsites(): array
    {
        return Mage::app()->getWebsites();
    }

    /**
     * Checks whether the specified store group ID is allowed
     */
    protected function _hasStoreGroupAccess(int|string $groupId): bool
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        return $role instanceof Enterprise_AdminGws_Model_Role && $role->hasStoreGroupAccess($groupId);
    }

    /**
     * Encodes the $result into the JSON format
     *
     * @param array<int|string, mixed> $result
     */
    protected function _jsonEncode(array $result): string
    {
        return Mage::helper('core')->jsonEncode($result);
    }
}
