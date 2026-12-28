<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Validates and normalizes role scope data before it is persisted.
 */
class Enterprise_AdminGws_Model_Role_Validator
{
    /**
     * @return array{
     *     scope_mode: string,
     *     is_all: int,
     *     websites: list<int>,
     *     store_groups: list<int>,
     *     store_views: list<int>,
     *     product_mode: string,
     *     products: list<int>,
     *     category_mode: string,
     *     categories: list<int>,
     *     attribute_mode: string,
     *     attributes: list<int>,
     *     cms_page_attribute_mode: string,
     *     cms_page_attributes: list<int>,
     *     blog_post_attribute_mode: string,
     *     blog_post_attributes: list<int>,
     *     blog_category_attribute_mode: string,
     *     blog_category_attributes: list<int>,
     *     limit_orders: int,
     *     limit_invoices: int,
     *     limit_shipments: int,
     *     limit_memos: int,
     *     role_mode: string,
     *     allowed_roles: list<int>
     * }
     * @param array{
     *     attribute_modes?: array<string, array{mode?: mixed, ids?: mixed}>,
     *     limits?: array{orders?: mixed, invoices?: mixed, shipments?: mixed, memos?: mixed},
     *     role_access?: array{mode?: mixed, ids?: mixed},
     *     role_mode?: mixed,
     *     allowed_roles?: mixed,
     *     allowed_role_ids?: mixed
     * } $rawExtended
     */
    public function validate(
        Enterprise_AdminGws_Model_Role $actorRole,
        mixed $rawScopeMode,
        bool $isAllFlag,
        mixed $rawWebsiteIds,
        mixed $rawStoreGroupIds,
        mixed $rawStoreViewIds,
        mixed $rawProductMode = null,
        mixed $rawProductIds = [],
        mixed $rawCategoryMode = null,
        mixed $rawCategoryIds = [],
        mixed $rawAttributeMode = null,
        mixed $rawAttributeIds = [],
        array $rawExtended = [],
        mixed $rawRoleMode = null,
        mixed $rawAllowedRoleIds = [],
    ): array {
        $websites = $this->normalizeIds($rawWebsiteIds);
        $storeGroups = $this->normalizeIds($rawStoreGroupIds);
        $storeViews = $this->normalizeIds($rawStoreViewIds);
        $scopeMode = $this->resolveScopeMode($rawScopeMode, $isAllFlag, $websites, $storeGroups, $storeViews);
        if ($scopeMode === '') {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('Please specify at least one website or one store group.'),
            );
        }

        $scope = match ($scopeMode) {
            Enterprise_AdminGws_Model_Role::SCOPE_ALL => $this->validateAll($actorRole),
            Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE => $this->validateWebsite($actorRole, $websites, $storeGroups),
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP => $this->validateStoreGroup($actorRole, $storeGroups),
            Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW => $this->validateStoreView($actorRole, $storeViews),
            default => throw new InvalidArgumentException('Unsupported AdminGws scope mode: ' . $scopeMode),
        };

        $roleAccess = is_array($rawExtended['role_access'] ?? null) ? $rawExtended['role_access'] : [];
        if ($rawRoleMode === null) {
            $rawRoleMode = $roleAccess['mode'] ?? ($rawExtended['role_mode'] ?? null);
        }
        if ($rawAllowedRoleIds === null || $rawAllowedRoleIds === '' || $rawAllowedRoleIds === []) {
            if (array_key_exists('ids', $roleAccess)) {
                $rawAllowedRoleIds = $roleAccess['ids'];
            } elseif (array_key_exists('allowed_roles', $rawExtended)) {
                $rawAllowedRoleIds = $rawExtended['allowed_roles'];
            } elseif (array_key_exists('allowed_role_ids', $rawExtended)) {
                $rawAllowedRoleIds = $rawExtended['allowed_role_ids'];
            }
        }

        return array_merge(
            $scope,
            $this->validateCatalogAccess(
                $actorRole,
                $rawProductMode,
                $rawProductIds,
                $rawCategoryMode,
                $rawCategoryIds,
                $rawAttributeMode,
                $rawAttributeIds,
                $rawExtended,
            ),
            $this->validateRoleAccess($actorRole, $rawRoleMode, $rawAllowedRoleIds),
        );
    }

    /**
     * @return array{role_mode: string, allowed_roles: list<int>}
     */
    private function validateRoleAccess(
        Enterprise_AdminGws_Model_Role $actorRole,
        mixed $rawRoleMode,
        mixed $rawAllowedRoleIds,
    ): array {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return ['role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL, 'allowed_roles' => []];
        }
        $allowedRoles = $this->normalizeIds($rawAllowedRoleIds);
        $roleMode = $rawRoleMode === Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
            || $rawRoleMode === Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL
            ? (string) $rawRoleMode
            : ($allowedRoles !== []
                ? Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED
                : Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL);

        if ($roleMode !== Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED) {
            if ($actorRole->hasAdminRoleRestrictions()) {
                Mage::throwException(
                    $helper->__('Not enough permissions to allow access to all admin roles.'),
                );
            }
            return ['role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL, 'allowed_roles' => []];
        }

        if ($allowedRoles === []) {
            Mage::throwException($helper->__('Please specify at least one admin role.'));
        }
        $knownRoles = $helper->getAdminRoleOptions();
        $actorRestricted = $actorRole->hasAdminRoleRestrictions();
        $actorAllowedRoles = $actorRestricted ? $actorRole->getAllowedRoleIds() : [];
        $outsideScopeRoles = [];
        if (!$actorRole->getIsAll()) {
            $resource = Mage::getResourceModel('enterprise_admingws/collections');
            if ($resource instanceof Enterprise_AdminGws_Model_Resource_Collections) {
                $outsideScopeRoles = $resource->getRolesOutsideLimitedScope(
                    $actorRole->getIsAll(),
                    $actorRole->getWebsiteIds(),
                    $actorRole->getStoreGroupIds(),
                );
            }
        }
        foreach ($allowedRoles as $roleId) {
            if (!isset($knownRoles[$roleId])) {
                Mage::throwException($helper->__('Wrong admin role ID: %d', $roleId));
            }
            if ($actorRestricted && !in_array($roleId, $actorAllowedRoles, true)) {
                Mage::throwException(
                    $helper->__('Admin role ID %d is not allowed in your current permission scope.', $roleId),
                );
            }
            if (in_array($roleId, $outsideScopeRoles, true)) {
                Mage::throwException(
                    $helper->__('Admin role ID %d is not allowed in your current permission scope.', $roleId),
                );
            }
        }
        sort($allowedRoles);
        return [
            'role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED,
            'allowed_roles' => array_values(array_unique($allowedRoles)),
        ];
    }

    /**
     * @return array{
     *     product_mode: string,
     *     products: list<int>,
     *     category_mode: string,
     *     categories: list<int>,
     *     attribute_mode: string,
     *     attributes: list<int>,
     *     cms_page_attribute_mode: string,
     *     cms_page_attributes: list<int>,
     *     blog_post_attribute_mode: string,
     *     blog_post_attributes: list<int>,
     *     blog_category_attribute_mode: string,
     *     blog_category_attributes: list<int>,
     *     limit_orders: int,
     *     limit_invoices: int,
     *     limit_shipments: int,
     *     limit_memos: int
     * }
     * @param array{
     *     attribute_modes?: array<string, array{mode?: mixed, ids?: mixed}>,
     *     limits?: array{orders?: mixed, invoices?: mixed, shipments?: mixed, memos?: mixed},
     *     role_access?: array{mode?: mixed, ids?: mixed},
     *     role_mode?: mixed,
     *     allowed_roles?: mixed,
     *     allowed_role_ids?: mixed
     * } $rawExtended
     */
    private function validateCatalogAccess(
        Enterprise_AdminGws_Model_Role $actorRole,
        mixed $rawProductMode,
        mixed $rawProductIds,
        mixed $rawCategoryMode,
        mixed $rawCategoryIds,
        mixed $rawAttributeMode,
        mixed $rawAttributeIds,
        array $rawExtended = [],
    ): array {
        $helper = Mage::helper('enterprise_admingws');
        $productIds = $this->normalizeIds($rawProductIds);
        $categoryIds = $this->normalizeIds($rawCategoryIds);
        $attributeIds = $this->normalizeIds($rawAttributeIds);

        $productMode = is_string($rawProductMode) && in_array($rawProductMode, [
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN,
            Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE,
        ], true)
            ? $rawProductMode
            : ($productIds !== [] ? Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED : Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL);

        $actorMode = $actorRole->getProductMode();
        if ($productMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED) {
            if ($productIds === []) {
                Mage::throwException($helper->__('Please specify at least one product.'));
            }
            foreach ($productIds as $productId) {
                if (!$helper->productExists($productId)) {
                    Mage::throwException($helper->__('Wrong product ID: %d', $productId));
                }
            }
            if ($actorMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED) {
                $actorIds = $actorRole->getSelectedProductIds();
                foreach ($productIds as $productId) {
                    if (!in_array($productId, $actorIds, true)) {
                        Mage::throwException(
                            $helper->__('Product ID %d is not allowed in your current permission scope.', $productId),
                        );
                    }
                }
            } elseif ($actorMode !== Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL) {
                Mage::throwException(
                    $helper->__('Not enough permissions to set selected products to a Role.'),
                );
            }
            sort($productIds);
            $productIds = array_values(array_unique($productIds));
        } else {
            if ($productMode !== Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL
                && $actorMode !== Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL
            ) {
                // Own and same-role modes must not broaden an already restricted product scope.
                if ($actorMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED
                    || ($actorMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN
                        && $productMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE)
                ) {
                    Mage::throwException(
                        $helper->__('Not enough permissions to set this product access mode to a Role.'),
                    );
                }
            }
            if ($productMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL
                && $actorMode !== Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ALL
            ) {
                Mage::throwException(
                    $helper->__('Not enough permissions to set All Product access to a Role.'),
                );
            }
            $productIds = [];
        }

        $categoryMode = $rawCategoryMode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            || $rawCategoryMode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL
            ? (string) $rawCategoryMode
            : ($categoryIds !== [] ? Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED : Enterprise_AdminGws_Model_Role::CATEGORY_MODE_ALL);
        if ($categoryMode === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED) {
            if ($categoryIds === []) {
                Mage::throwException($helper->__('Please specify at least one category.'));
            }
            $categoryPaths = $helper->getCategoryPaths();
            $actorCategorySelected = $actorRole->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED;
            $actorEditable = $actorCategorySelected ? $actorRole->getEditableCategoryIds() : [];
            foreach ($categoryIds as $categoryId) {
                if (!isset($categoryPaths[$categoryId])) {
                    Mage::throwException($helper->__('Wrong category ID: %d', $categoryId));
                }
                if ($actorCategorySelected) {
                    if (!in_array($categoryId, $actorEditable, true)) {
                        Mage::throwException(
                            $helper->__('Category ID %d is not allowed in your current permission scope.', $categoryId),
                        );
                    }
                    continue;
                }
                if (!$actorRole->getIsAll()) {
                    $path = $categoryPaths[$categoryId];
                    $allowed = false;
                    foreach ($actorRole->getAllowedRootCategories() as $rootPath) {
                        if ($path === $rootPath || str_starts_with($path, $rootPath . '/')) {
                            $allowed = true;
                            break;
                        }
                    }
                    if (!$allowed) {
                        Mage::throwException(
                            $helper->__('Category ID %d is not allowed in your current permission scope.', $categoryId),
                        );
                    }
                }
            }
            sort($categoryIds);
            $categoryIds = array_values(array_unique($categoryIds));
        } else {
            if ($actorRole->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED) {
                Mage::throwException($helper->__('Not enough permissions to set All Categories to a Role.'));
            }
            $categoryIds = [];
        }

        $attributeMode = $rawAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
            || $rawAttributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
            ? (string) $rawAttributeMode
            : ($attributeIds !== [] ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL);
        if ($attributeMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED) {
            if ($attributeIds === []) {
                Mage::throwException($helper->__('Please specify at least one product attribute.'));
            }
            $selectable = array_fill_keys($helper->getSelectableProductAttributeIds(), true);
            $actorSelected = $actorRole->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED;
            $actorAllowed = $actorSelected ? $actorRole->getSelectedAttributeIds() : [];
            foreach ($attributeIds as $attributeId) {
                if (!isset($selectable[$attributeId])) {
                    Mage::throwException($helper->__('Wrong product attribute ID: %d', $attributeId));
                }
                if ($actorSelected && !in_array($attributeId, $actorAllowed, true)) {
                    Mage::throwException(
                        $helper->__('Product attribute ID %d is not allowed in your current permission scope.', $attributeId),
                    );
                }
            }
            sort($attributeIds);
            $attributeIds = array_values(array_unique($attributeIds));
        } else {
            if ($actorRole->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED) {
                Mage::throwException($helper->__('Not enough permissions to set All Attributes to a Role.'));
            }
            $attributeIds = [];
        }

        $entityAttributes = [];
        $rawAttributeModes = is_array($rawExtended['attribute_modes'] ?? null)
            ? $rawExtended['attribute_modes']
            : [];
        foreach ([
            'cms_page' => 'CMS page',
            'blog_post' => 'blog post',
            'blog_category' => 'blog category',
        ] as $entityType => $label) {
            $rawEntity = is_array($rawAttributeModes[$entityType] ?? null) ? $rawAttributeModes[$entityType] : [];
            $rawMode = $rawEntity['mode'] ?? null;
            $entityIds = $this->normalizeIds($rawEntity['ids'] ?? []);
            $entityMode = $rawMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                || $rawMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL
                ? (string) $rawMode
                : ($entityIds !== []
                    ? Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                    : Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_ALL);
            if ($entityMode === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED) {
                if ($entityIds === []) {
                    Mage::throwException($helper->__('Please specify at least one %s attribute.', $label));
                }
                $selectableIds = array_fill_keys(
                    $helper->getSelectableAttributeIdsForEntity($entityType),
                    true,
                );
                $actorEntitySelected = $actorRole->getAttributeModeForEntity($entityType)
                    === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED;
                $actorEntityIds = $actorEntitySelected
                    ? $actorRole->getSelectedAttributeIdsForEntity($entityType)
                    : [];
                foreach ($entityIds as $entityAttributeId) {
                    if (!isset($selectableIds[$entityAttributeId])) {
                        Mage::throwException($helper->__('Wrong %s attribute ID: %d', $label, $entityAttributeId));
                    }
                    if ($actorEntitySelected && !in_array($entityAttributeId, $actorEntityIds, true)) {
                        Mage::throwException($helper->__(
                            '%s attribute ID %d is not allowed in your current permission scope.',
                            ucfirst($label),
                            $entityAttributeId,
                        ));
                    }
                }
                sort($entityIds);
                $entityIds = array_values(array_unique($entityIds));
            } else {
                if ($actorRole->getAttributeModeForEntity($entityType)
                    === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
                ) {
                    Mage::throwException($helper->__(
                        'Not enough permissions to set All %s Attributes to a Role.',
                        ucfirst($label),
                    ));
                }
                $entityIds = [];
            }
            $entityAttributes[$entityType] = ['mode' => $entityMode, 'ids' => $entityIds];
        }

        $limits = [];
        $rawLimits = is_array($rawExtended['limits'] ?? null) ? $rawExtended['limits'] : [];
        foreach ([
            'orders' => ['limit_orders', 'Orders', $actorRole->getLimitOrders()],
            'invoices' => ['limit_invoices', 'Invoices', $actorRole->getLimitInvoices()],
            'shipments' => ['limit_shipments', 'Shipments', $actorRole->getLimitShipments()],
            'memos' => ['limit_memos', 'Credit Memos', $actorRole->getLimitMemos()],
        ] as $key => [$resultKey, $label, $actorLimit]) {
            $rawLimit = $rawLimits[$key] ?? null;
            $limit = ($rawLimit === null || $rawLimit === '')
                ? 1
                : ((int) ((bool) $rawLimit) ? 1 : 0);
            if (!$actorRole->getIsAll() && $actorLimit && $limit === 0) {
                Mage::throwException($helper->__(
                    'Not enough permissions to disable access limits for %s.',
                    $label,
                ));
            }
            $limits[$resultKey] = $limit;
        }

        return array_merge([
            'product_mode' => $productMode,
            'products' => $productIds,
            'category_mode' => $categoryMode,
            'categories' => $categoryIds,
            'attribute_mode' => $attributeMode,
            'attributes' => $attributeIds,
            'cms_page_attribute_mode' => $entityAttributes['cms_page']['mode'],
            'cms_page_attributes' => $entityAttributes['cms_page']['ids'],
            'blog_post_attribute_mode' => $entityAttributes['blog_post']['mode'],
            'blog_post_attributes' => $entityAttributes['blog_post']['ids'],
            'blog_category_attribute_mode' => $entityAttributes['blog_category']['mode'],
            'blog_category_attributes' => $entityAttributes['blog_category']['ids'],
        ], $limits);
    }

    /**
     * @param list<int> $websites
     * @param list<int> $storeGroups
     * @param list<int> $storeViews
     */
    public function resolveScopeMode(
        mixed $rawScopeMode,
        bool $isAllFlag,
        array $websites,
        array $storeGroups,
        array $storeViews,
    ): string {
        if (is_string($rawScopeMode)
            && in_array($rawScopeMode, [
                Enterprise_AdminGws_Model_Role::SCOPE_ALL,
                Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
                Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
            ], true)
        ) {
            return $rawScopeMode;
        }
        if ($isAllFlag) {
            return Enterprise_AdminGws_Model_Role::SCOPE_ALL;
        }
        if ($websites) {
            return Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE;
        }
        if ($storeViews) {
            return Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW;
        }
        if ($storeGroups) {
            return Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP;
        }
        return '';
    }

    /**
     * @return array{scope_mode: string, is_all: int, websites: list<int>, store_groups: list<int>, store_views: list<int>}
     */
    private function validateAll(Enterprise_AdminGws_Model_Role $actorRole): array
    {
        if (!$actorRole->getIsAll()) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('Not enough permissions to set All Scopes to a Role.'),
            );
        }
        return [
            'scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            'is_all' => 1,
            'websites' => [],
            'store_groups' => [],
            'store_views' => [],
        ];
    }

    /**
     * @param list<int> $websites
     * @param list<int> $storeGroups
     * @return array{scope_mode: string, is_all: int, websites: list<int>, store_groups: list<int>, store_views: list<int>}
     */
    private function validateWebsite(
        Enterprise_AdminGws_Model_Role $actorRole,
        array $websites,
        array $storeGroups,
    ): array {
        if (!$actorRole->getIsAll() && !$actorRole->getIsWebsiteLevel()) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('Not enough permissions to set Website scope to a Role.'),
            );
        }
        if ($websites === []) {
            Mage::throwException(Mage::helper('enterprise_admingws')->__('Please specify at least one website.'));
        }

        $allWebsites = Mage::helper('enterprise_admingws')->getWebsiteIds();
        foreach ($websites as $websiteId) {
            if (!in_array($websiteId, $allWebsites, true)) {
                Mage::throwException(
                    Mage::helper('enterprise_admingws')->__('Wrong website ID: %d', $websiteId),
                );
            }
            if (!$actorRole->getIsAll() && !$actorRole->hasWebsiteAccess($websiteId, true)) {
                $website = Mage::app()->getWebsite($websiteId);
                Mage::throwException(
                    Mage::helper('enterprise_admingws')->__(
                        'Website "%s" is not allowed in your current permission scope.',
                        $website ? $website->getName() : '',
                    ),
                );
            }
        }

        $allStoreGroupWebsites = Mage::helper('enterprise_admingws')->getStoreGroupWebsiteMap();
        if ($storeGroups === []) {
            foreach ($allStoreGroupWebsites as $groupId => $websiteId) {
                if ($groupId > 0 && in_array($websiteId, $websites, true)) {
                    if (!$actorRole->getIsAll() && !$actorRole->hasStoreGroupAccess($groupId)) {
                        Mage::throwException(
                            Mage::helper('enterprise_admingws')
                                ->__('Not enough permissions to save specified Combination of Store Scopes.'),
                        );
                    }
                    $storeGroups[] = $groupId;
                }
            }
        } else {
            foreach ($storeGroups as $groupId) {
                if (!isset($allStoreGroupWebsites[$groupId])
                    || $groupId <= 0
                    || !in_array($allStoreGroupWebsites[$groupId], $websites, true)
                ) {
                    Mage::throwException(
                        Mage::helper('enterprise_admingws')->__('Wrong store ID: %d', $groupId),
                    );
                }
                if (!$actorRole->getIsAll() && !$actorRole->hasStoreGroupAccess($groupId)) {
                    Mage::throwException(
                        Mage::helper('enterprise_admingws')
                            ->__('Not enough permissions to save specified Combination of Store Scopes.'),
                    );
                }
            }
        }

        sort($websites);
        sort($storeGroups);
        return [
            'scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            'is_all' => 0,
            'websites' => array_values(array_unique($websites)),
            'store_groups' => array_values(array_unique($storeGroups)),
            'store_views' => [],
        ];
    }

    /**
     * @param list<int> $storeGroups
     * @return array{scope_mode: string, is_all: int, websites: list<int>, store_groups: list<int>, store_views: list<int>}
     */
    private function validateStoreGroup(Enterprise_AdminGws_Model_Role $actorRole, array $storeGroups): array
    {
        if (!$actorRole->getIsAll()
            && $actorRole->getScopeMode() === Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW
        ) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')
                    ->__('Not enough permissions to save specified Combination of Store Scopes.'),
            );
        }
        if ($storeGroups === []) {
            Mage::throwException(Mage::helper('enterprise_admingws')->__('Please specify at least one store group.'));
        }
        $allStoreGroupWebsites = Mage::helper('enterprise_admingws')->getStoreGroupWebsiteMap();
        foreach ($storeGroups as $groupId) {
            if ($groupId <= 0 || !isset($allStoreGroupWebsites[$groupId])) {
                Mage::throwException(Mage::helper('enterprise_admingws')->__('Wrong store ID: %d', $groupId));
            }
            if (!$actorRole->getIsAll() && !$actorRole->hasStoreGroupAccess($groupId)) {
                Mage::throwException(
                    Mage::helper('enterprise_admingws')
                        ->__('Not enough permissions to save specified Combination of Store Scopes.'),
                );
            }
        }
        sort($storeGroups);
        return [
            'scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
            'is_all' => 0,
            'websites' => [],
            'store_groups' => array_values(array_unique($storeGroups)),
            'store_views' => [],
        ];
    }

    /**
     * @param list<int> $storeViews
     * @return array{scope_mode: string, is_all: int, websites: list<int>, store_groups: list<int>, store_views: list<int>}
     */
    private function validateStoreView(Enterprise_AdminGws_Model_Role $actorRole, array $storeViews): array
    {
        if ($storeViews === []) {
            Mage::throwException(Mage::helper('enterprise_admingws')->__('Please specify at least one store view.'));
        }
        $storeMap = Mage::helper('enterprise_admingws')->getStoreScopeMap();
        $storeGroups = [];
        foreach ($storeViews as $storeId) {
            if ($storeId <= 0 || !isset($storeMap[$storeId])) {
                Mage::throwException(Mage::helper('enterprise_admingws')->__('Wrong store view ID: %d', $storeId));
            }
            if (!$actorRole->getIsAll() && !$actorRole->hasStoreAccess($storeId)) {
                Mage::throwException(
                    Mage::helper('enterprise_admingws')->__(
                        'Store view ID %d is not allowed in your current permission scope.',
                        $storeId,
                    ),
                );
            }
            $storeGroups[] = $storeMap[$storeId]['group_id'];
        }
        sort($storeViews);
        $storeGroups = array_values(array_unique(array_filter(
            $storeGroups,
            static fn(int $groupId): bool => $groupId > 0,
        )));
        sort($storeGroups);
        return [
            'scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
            'is_all' => 0,
            'websites' => [],
            'store_groups' => $storeGroups,
            'store_views' => array_values(array_unique($storeViews)),
        ];
    }

    /**
     * @return list<int>
     */
    private function normalizeIds(mixed $value): array
    {
        return array_values(array_filter(
            array_map(intval(...), Mage::helper('enterprise_admingws')->explodeIds($value)),
            static fn(int $id): bool => $id > 0,
        ));
    }
}
