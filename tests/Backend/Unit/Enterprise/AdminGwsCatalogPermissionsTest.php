<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

/**
 * @return array{
 *     website: int,
 *     group: int,
 *     store: int,
 *     disallowedWebsite: int,
 *     disallowedStore: int,
 *     rootCategory: int,
 *     selectedCategory: int,
 *     outsideCategory: int,
 *     descendantCategory: int,
 *     ancestorCategory: int,
 *     productInSubtree: int,
 *     productOutsideCategory: int,
 *     descriptionAttribute: int,
 *     nameAttribute: int,
 *     priceAttribute: int
 * }
 */
function adminGwsCatalogTestScope(): array
{
    $helper = Mage::helper('enterprise_admingws');
    assert($helper instanceof Enterprise_AdminGws_Helper_Data);
    $storeMap = $helper->getStoreScopeMap();
    $paths = $helper->getCategoryPaths();

    $selectedCategory = 0;
    $outsideCategory = 0;
    $descendantCategory = 0;
    $ancestorCategory = 0;
    $rootCategory = 0;
    $group = 0;
    $website = 0;
    $store = 0;

    foreach (Mage::app()->getGroups(true) as $groupId => $storeGroup) {
        if ((int) $groupId <= 0 || (int) $storeGroup->getWebsiteId() <= 0) {
            continue;
        }
        $groupRoot = (int) $storeGroup->getRootCategoryId();
        if (!isset($paths[$groupRoot])) {
            continue;
        }
        $groupStore = 0;
        foreach ($storeMap as $storeId => $info) {
            if ($info['group_id'] === (int) $groupId && $storeId > 0) {
                $groupStore = $storeId;
                break;
            }
        }
        if ($groupStore === 0) {
            continue;
        }
        $rootPath = $paths[$groupRoot] . '/';
        $candidates = [];
        foreach ($paths as $id => $path) {
            if ($id !== $groupRoot && str_starts_with($path . '/', $rootPath)) {
                $candidates[$id] = $path;
            }
        }
        foreach ($candidates as $candidateId => $candidatePath) {
            $descendants = [];
            $outside = [];
            foreach ($candidates as $otherId => $otherPath) {
                if ($otherId === $candidateId) {
                    continue;
                }
                if (str_starts_with($otherPath, $candidatePath . '/')) {
                    $descendants[] = $otherId;
                } else {
                    $outside[] = $otherId;
                }
            }
            if ($descendants !== [] && $outside !== []) {
                $selectedCategory = $candidateId;
                $descendantCategory = $descendants[0];
                $outsideCategory = $outside[0];
                $rootCategory = $groupRoot;
                $group = (int) $groupId;
                $website = (int) $storeGroup->getWebsiteId();
                $store = $groupStore;
                $pathParts = array_map(intval(...), explode('/', $candidatePath));
                $ancestorCategory = count($pathParts) >= 2 ? $pathParts[count($pathParts) - 2] : 0;
                break 2;
            }
        }
    }
    if ($selectedCategory === 0) {
        throw new RuntimeException('AdminGws catalog tests require a category tree with children.');
    }

    $disallowedWebsite = 0;
    $disallowedStore = 0;
    foreach ($storeMap as $storeId => $info) {
        if ($storeId > 0 && $info['website_id'] > 0 && $info['website_id'] !== $website) {
            $disallowedWebsite = $info['website_id'];
            $disallowedStore = $storeId;
            if ($info['group_id'] !== $group) {
                break;
            }
        }
    }
    if ($disallowedWebsite === 0 || $disallowedStore === 0) {
        throw new RuntimeException('AdminGws catalog tests require at least two websites.');
    }

    $resource = Mage::getSingleton('core/resource');
    $adapter = $resource->getConnection('core_read');
    $editable = [];
    foreach ($paths as $id => $path) {
        if ($id === $selectedCategory || str_starts_with($path, $paths[$selectedCategory] . '/')) {
            $editable[] = $id;
        }
    }
    $productInSubtree = (int) $adapter->fetchOne(
        $adapter->select()
            ->distinct()
            ->from(['cp' => $resource->getTableName('catalog/category_product')], ['product_id'])
            ->join(
                ['pw' => $resource->getTableName('catalog/product_website')],
                'pw.product_id = cp.product_id',
                [],
            )
            ->where('pw.website_id = ?', $website)
            ->where('cp.category_id IN (?)', $editable)
            ->limit(1),
    );
    $productOutsideCategory = (int) $adapter->fetchOne(
        $adapter->select()
            ->distinct()
            ->from(['pw' => $resource->getTableName('catalog/product_website')], ['product_id'])
            ->where('pw.website_id = ?', $website)
            ->where('pw.product_id NOT IN (?)', $editable === [] ? [0] : $adapter->fetchCol(
                $adapter->select()
                    ->from($resource->getTableName('catalog/category_product'), ['product_id'])
                    ->where('category_id IN (?)', $editable),
            ))
            ->limit(1),
    );
    if ($productInSubtree <= 0 || $productOutsideCategory <= 0) {
        throw new RuntimeException('AdminGws catalog tests require sample products in and outside the category subtree.');
    }

    $definitions = $helper->getProductAttributeDefinitions();
    $attributeByCode = [];
    foreach ($definitions as $id => $definition) {
        $attributeByCode[$definition['attribute_code']] = $id;
    }

    return [
        'website' => $website,
        'group' => $group,
        'store' => $store,
        'disallowedWebsite' => $disallowedWebsite,
        'disallowedStore' => $disallowedStore,
        'rootCategory' => $rootCategory,
        'selectedCategory' => $selectedCategory,
        'outsideCategory' => $outsideCategory,
        'descendantCategory' => $descendantCategory,
        'ancestorCategory' => $ancestorCategory,
        'productInSubtree' => $productInSubtree,
        'productOutsideCategory' => $productOutsideCategory,
        'descriptionAttribute' => $attributeByCode['description'],
        'nameAttribute' => $attributeByCode['name'],
        'priceAttribute' => $attributeByCode['price'],
    ];
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsCatalogTestActivateRole(array $data): Enterprise_AdminGws_Model_Role
{
    $adminRole = new Mage_Admin_Model_Roles();
    $adminRole->setData($data);
    $role = Mage::getSingleton('enterprise_admingws/role');
    $role->setAdminRole($adminRole);
    return $role;
}

function adminGwsCatalogTestAllowAll(): void
{
    Mage::getSingleton('enterprise_admingws/role')->setAdminRole(null);
}

/**
 * @param array<string, mixed> $overrides
 */
function adminGwsCatalogTestActivateWebsiteRole(array $scope, array $overrides = []): Enterprise_AdminGws_Model_Role
{
    return adminGwsCatalogTestActivateRole(array_merge([
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
        'gws_websites' => [$scope['website']],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store']],
        'gws_relevant_websites' => [$scope['website']],
    ], $overrides));
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsCatalogTestCreateRole(array $data): Mage_Admin_Model_Roles
{
    adminGwsCatalogTestAllowAll();
    $role = Mage::getModel('admin/roles');
    $role->setData(array_merge([
        'name' => 'AdminGws catalog role ' . bin2hex(random_bytes(4)),
        'parent_id' => 0,
        'role_type' => 'G',
        'sort_order' => 0,
        'user_id' => 0,
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
    ], $data));
    $role->save();
    return $role;
}

/**
 * @return list<int>
 */
function adminGwsCatalogTestCategoryIds(Mage_Catalog_Model_Resource_Category_Collection $collection): array
{
    $collection->load();
    return array_map(intval(...), array_keys($collection->getItems()));
}

/**
 * @return list<int>
 */
function adminGwsCatalogTestProductIds(Mage_Catalog_Model_Resource_Product_Collection $collection): array
{
    $collection->load();
    return array_map(intval(...), array_keys($collection->getItems()));
}

/**
 * @param list<array{0: string, 1: int|string}> $cleanup
 */
function adminGwsCatalogTestCleanup(array &$cleanup): void
{
    adminGwsCatalogTestAllowAll();
    $eavConfig = Mage::getSingleton('eav/config');
    if ($eavConfig instanceof Enterprise_AdminGws_Model_Eav_Config) {
        $eavConfig->setCatalogAttributeFilterBypass(false);
    }
    $adminhtmlSession = Mage::getSingleton('adminhtml/session');
    foreach (['productGridproduct_filter', 'productGridlimit', 'productGridpage', 'productGridsort', 'productGriddir'] as $key) {
        $adminhtmlSession->unsetData($key);
    }
    Mage::getSingleton('admin/session')->setUser(null);
    foreach (['current_role', 'product', 'category'] as $key) {
        Mage::unregister($key);
    }
    foreach (array_reverse($cleanup) as [$type, $id]) {
        try {
            if ($type === 'role') {
                $role = Mage::getModel('admin/roles')->load($id);
                if ($role->getId()) {
                    $role->delete();
                }
                continue;
            }
            $model = match ($type) {
                'product' => Mage::getModel('catalog/product')->load($id),
                'category' => Mage::getModel('catalog/category')->load($id),
                default => null,
            };
            if ($model && $model->getId()) {
                $model->delete();
            }
        } catch (Throwable) {
            // Keep cleanup non-fatal.
        }
    }
}

beforeEach(function () {
    Mage::app()->loadAreaPart(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage_Core_Model_App_Area::PART_EVENTS);
    Mage::app()->setCurrentStore(Mage_Core_Model_App::ADMIN_STORE_ID);
    adminGwsCatalogTestAllowAll();
    $this->gwsScope = adminGwsCatalogTestScope();
});

it('persists catalog access modes and expands selected categories with descendants and parents', function () {
    $scope = $this->gwsScope;
    $cleanup = [];

    try {
        $role = adminGwsCatalogTestCreateRole([
            'name' => 'AdminGws catalog persist ' . bin2hex(random_bytes(4)),
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            'gws_websites' => [$scope['website']],
            'gws_store_groups' => [$scope['group']],
            'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN,
            'gws_category_mode' => Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED,
            'gws_categories' => [$scope['selectedCategory']],
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => [$scope['descriptionAttribute']],
        ]);
        $cleanup[] = ['role', (int) $role->getId()];

        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $row = $read->fetchRow(
            $read->select()
                ->from($resource->getTableName('admin/role'), [
                    'gws_product_mode',
                    'gws_category_mode',
                    'gws_attribute_mode',
                ])
                ->where('role_id = ?', (int) $role->getId()),
        );
        expect($row['gws_product_mode'])->toBe('own')
            ->and($row['gws_category_mode'])->toBe('selected')
            ->and($row['gws_attribute_mode'])->toBe('selected');

        $categoryRelations = $read->fetchCol(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_category'), ['category_id'])
                ->where('role_id = ?', (int) $role->getId()),
        );
        $attributeRelations = $read->fetchCol(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_attribute'), ['attribute_id'])
                ->where('role_id = ?', (int) $role->getId()),
        );
        expect(array_map(intval(...), $categoryRelations))->toBe([$scope['selectedCategory']])
            ->and(array_map(intval(...), $attributeRelations))->toBe([$scope['descriptionAttribute']]);

        $loaded = Mage::getModel('admin/roles')->load((int) $role->getId());
        $runtime = Mage::getSingleton('enterprise_admingws/role');
        $runtime->setAdminRole($loaded);
        expect($runtime->getProductMode())->toBe('own')
            ->and($runtime->getCategoryMode())->toBe('selected')
            ->and($runtime->getAttributeMode())->toBe('selected')
            ->and($runtime->getSelectedCategoryIds())->toBe([$scope['selectedCategory']])
            ->and($runtime->getEditableCategoryIds())->toContain(
                $scope['selectedCategory'],
                $scope['descendantCategory'],
            )->not->toContain($scope['outsideCategory'], $scope['ancestorCategory'])
            ->and($runtime->getAllowedCategoryIds())->toContain(
                $scope['ancestorCategory'],
                $scope['selectedCategory'],
                $scope['descendantCategory'],
            )->not->toContain($scope['outsideCategory'])
            ->and($runtime->hasCategoryAccess($scope['ancestorCategory']))->toBeTrue()
            ->and($runtime->hasCategoryAccess($scope['outsideCategory']))->toBeFalse()
            ->and($runtime->hasExclusiveCategoryAccess((string) Mage::helper('enterprise_admingws')->getCategoryPaths()[$scope['selectedCategory']]))
            ->toBeTrue()
            ->and($runtime->hasExclusiveCategoryAccess((string) Mage::helper('enterprise_admingws')->getCategoryPaths()[$scope['ancestorCategory']]))
            ->toBeFalse()
            ->and($runtime->isProductAttributeAllowed('description'))->toBeTrue()
            ->and($runtime->isProductAttributeAllowed('name'))->toBeFalse()
            ->and($runtime->isProductAttributeAllowed(Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE))->toBeTrue()
            ->and($runtime->getRestrictedProductAttributeCodes())->toContain('name')
            ->not->toContain('description', Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE);

        $definition = Mage::getResourceModel('eav/entity_attribute_collection')
            ->addFieldToFilter('attribute_code', Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE)
            ->getFirstItem();
        expect($definition->getId())->toBeGreaterThan(0);
        $catalogAttribute = Mage::getModel('catalog/resource_eav_attribute')->load((int) $definition->getId());
        expect($catalogAttribute->getIsSearchable())->toBeTruthy()
            ->and($catalogAttribute->getIsFilterable())->toBeTruthy()
            ->and($catalogAttribute->getIsVisible())->toBeTruthy();

        // Switching to unrestricted catalog modes clears all relation rows.
        adminGwsCatalogTestAllowAll();
        $loaded = Mage::getModel('admin/roles')->load((int) $role->getId());
        $loaded->setData('gws_product_mode', 'all')
            ->setData('gws_products', [])
            ->setData('gws_category_mode', 'all')
            ->setData('gws_categories', [])
            ->setData('gws_attribute_mode', 'all')
            ->setData('gws_attributes', []);
        $loaded->save();
        $categoryRelations = $read->fetchCol(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_category'), ['category_id'])
                ->where('role_id = ?', (int) $role->getId()),
        );
        $attributeRelations = $read->fetchCol(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_attribute'), ['attribute_id'])
                ->where('role_id = ?', (int) $role->getId()),
        );
        expect($categoryRelations)->toBe([])->and($attributeRelations)->toBe([]);
    } finally {
        adminGwsCatalogTestCleanup($cleanup);
    }
});

it('rejects catalog permission escalation when saving roles', function () {
    $scope = $this->gwsScope;
    $validator = new Enterprise_AdminGws_Model_Role_Validator();
    $paths = Mage::helper('enterprise_admingws')->getCategoryPaths();

    // Actor with selected category, selected attribute and selected product.
    $actor = adminGwsCatalogTestActivateWebsiteRole($scope, [
        'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
        'gws_products' => [$scope['productInSubtree']],
        'gws_category_mode' => Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED,
        'gws_categories' => [$scope['selectedCategory']],
        'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
        'gws_attributes' => [$scope['descriptionAttribute']],
    ]);

    expect(fn() => $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'all',
        [],
        'all',
        [],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'All Product access');

    expect(fn() => $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [$scope['productOutsideCategory']],
        'selected',
        [$scope['selectedCategory']],
        'selected',
        [$scope['descriptionAttribute']],
    ))->toThrow(Mage_Core_Exception::class, 'Product ID');

    expect(fn() => $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [$scope['productInSubtree']],
        'selected',
        [$scope['outsideCategory']],
        'selected',
        [$scope['descriptionAttribute']],
    ))->toThrow(Mage_Core_Exception::class, 'Category ID');

    expect(fn() => $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [$scope['productInSubtree']],
        'selected',
        [$scope['selectedCategory']],
        'selected',
        [$scope['nameAttribute']],
    ))->toThrow(Mage_Core_Exception::class, 'Product attribute ID');

    expect(fn() => $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [$scope['productInSubtree']],
        'all',
        [],
        'selected',
        [$scope['descriptionAttribute']],
    ))->toThrow(Mage_Core_Exception::class, 'All Categories');

    expect(fn() => $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [$scope['productInSubtree']],
        'selected',
        [$scope['selectedCategory']],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'All Attributes');

    // Subset selection is accepted.
    $result = $validator->validate(
        $actor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [$scope['productInSubtree']],
        'selected',
        [$scope['selectedCategory'], $scope['descendantCategory']],
        'selected',
        [$scope['descriptionAttribute']],
    );
    expect($result['product_mode'])->toBe('selected')
        ->and($result['products'])->toBe([$scope['productInSubtree']])
        ->and($result['categories'])->toBe([$scope['selectedCategory'], $scope['descendantCategory']])
        ->and($result['attributes'])->toBe([$scope['descriptionAttribute']]);

    // Own/role modes must not broaden a selected or own product scope.
    $selectedActor = adminGwsCatalogTestActivateWebsiteRole($scope, [
        'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
        'gws_products' => [$scope['productInSubtree']],
    ]);
    expect(fn() => $validator->validate(
        $selectedActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'own',
        [],
        'all',
        [],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'product access mode');
    expect(fn() => $validator->validate(
        $selectedActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'role',
        [],
        'all',
        [],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'product access mode');
    $ownActor = adminGwsCatalogTestActivateWebsiteRole($scope, [
        'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN,
    ]);
    expect(fn() => $validator->validate(
        $ownActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'role',
        [],
        'all',
        [],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'product access mode');
    $ownResult = $validator->validate(
        $ownActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'own',
        [],
        'all',
        [],
        'all',
        [],
    );
    expect($ownResult['product_mode'])->toBe('own');

    // Invalid IDs are rejected.
    $allActor = adminGwsCatalogTestActivateRole(['gws_is_all' => 1]);
    expect(fn() => $validator->validate(
        $allActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'selected',
        [9999999],
        'all',
        [],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'Wrong product ID');
    expect(fn() => $validator->validate(
        $allActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'all',
        [],
        'selected',
        [9999999],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'Wrong category ID');
    expect(fn() => $validator->validate(
        $allActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'all',
        [],
        'all',
        [],
        'selected',
        [9999999],
    ))->toThrow(Mage_Core_Exception::class, 'Wrong product attribute ID');

    // A category outside the actor's allowed root scope is rejected even when actor has no selected categories.
    $websiteActor = adminGwsCatalogTestActivateWebsiteRole($scope);
    $outsideRootCategory = 0;
    foreach ($paths as $categoryId => $path) {
        if (!str_starts_with($path, $paths[$scope['rootCategory']] . '/')
            && $categoryId !== $scope['rootCategory']
            && $categoryId > 2
        ) {
            $outsideRootCategory = $categoryId;
            break;
        }
    }
    expect($outsideRootCategory)->toBeGreaterThan(0);
    expect(fn() => $validator->validate(
        $websiteActor,
        'website',
        false,
        [$scope['website']],
        [],
        [],
        'all',
        [],
        'selected',
        [$outsideRootCategory],
        'all',
        [],
    ))->toThrow(Mage_Core_Exception::class, 'Category ID');
});

it('filters category and product collections and protects selected category editing', function () {
    $scope = $this->gwsScope;
    $cleanup = [];

    try {
        $role = adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_category_mode' => Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED,
            'gws_categories' => [$scope['selectedCategory']],
        ]);

        $categoryIds = adminGwsCatalogTestCategoryIds(Mage::getResourceModel('catalog/category_collection'));
        expect($categoryIds)->toContain(
            $scope['ancestorCategory'],
            $scope['selectedCategory'],
            $scope['descendantCategory'],
        )->not->toContain($scope['outsideCategory']);

        $productIds = adminGwsCatalogTestProductIds(Mage::getResourceModel('catalog/product_collection'));
        expect($productIds)->toContain($scope['productInSubtree'])
            ->not->toContain($scope['productOutsideCategory']);

        $paths = Mage::helper('enterprise_admingws')->getCategoryPaths();
        // Ancestor is available for navigation but load-only: attributes are locked.
        $ancestor = Mage::getModel('catalog/category')->load($scope['ancestorCategory']);
        expect($ancestor->isReadonly())->toBeTrue()
            ->and($ancestor->isDeleteable())->toBeFalse()
            ->and($ancestor->isLockedAttribute('name'))->toBeTrue();
        $originalAncestorName = (string) $ancestor->getName();
        $ancestor->setName('Blocked ' . bin2hex(random_bytes(4)))->save();
        expect((string) $ancestor->getName())->toBe($originalAncestorName);

        $outside = Mage::getModel('catalog/category')->load($scope['outsideCategory']);
        expect($outside->isReadonly())->toBeTrue()
            ->and($outside->isDeleteable())->toBeFalse();
        $originalOutsideName = (string) $outside->getName();
        $outside->setName('Blocked ' . bin2hex(random_bytes(4)))->save();
        expect((string) $outside->getName())->toBe($originalOutsideName);

        // Models loaded without restrictions must still be rejected by save/delete guards.
        adminGwsCatalogTestAllowAll();
        $ancestorWritable = Mage::getModel('catalog/category')->load($scope['ancestorCategory']);
        $outsideWritable = Mage::getModel('catalog/category')->load($scope['outsideCategory']);
        adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_category_mode' => Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED,
            'gws_categories' => [$scope['selectedCategory']],
        ]);
        expect(fn() => $ancestorWritable->setName('Blocked ' . bin2hex(random_bytes(4)))->save())
            ->toThrow(Mage_Core_Exception::class);
        expect(fn() => $outsideWritable->setName('Blocked ' . bin2hex(random_bytes(4)))->save())
            ->toThrow(Mage_Core_Exception::class);
        expect(fn() => $outsideWritable->delete())->toThrow(Mage_Core_Exception::class);

        $selected = Mage::getModel('catalog/category')->load($scope['selectedCategory']);
        expect($selected->isReadonly())->toBeFalse();
        $originalName = (string) $selected->getName();
        $selected->setName($originalName)->save();
        expect((string) $selected->getName())->toBe($originalName);

        $controllers = Mage::getSingleton('enterprise_admingws/controllers');
        $isCategoryAllowed = new ReflectionMethod($controllers, '_isCategoryAllowed');
        $isCategoryAllowed->setAccessible(true);
        expect($isCategoryAllowed->invoke($controllers, $ancestor))->toBeTrue()
            ->and($isCategoryAllowed->invoke($controllers, $selected))->toBeTrue()
            ->and($isCategoryAllowed->invoke($controllers, $outside))->toBeFalse()
            ->and(Mage::getSingleton('enterprise_admingws/role')->getFirstAllowedCategoryId())
            ->toBe($scope['selectedCategory']);

        // New categories under selected parents become editable automatically.
        $newCategory = Mage::getModel('catalog/category');
        $newCategory->setStoreId(0)
            ->setName('AdminGws catalog child ' . bin2hex(random_bytes(4)))
            ->setIsActive(1)
            ->setPath($paths[$scope['selectedCategory']] . '/')
            ->setParentId($scope['selectedCategory'])
            ->setAttributeSetId((int) $newCategory->getDefaultAttributeSetId());
        $newCategory->save();
        $cleanup[] = ['category', (int) $newCategory->getId()];
        expect($role->getEditableCategoryIds())->toContain((int) $newCategory->getId());
    } finally {
        adminGwsCatalogTestCleanup($cleanup);
    }
});

it('enforces product attribute permissions through role-aware EAV config and product saves', function () {
    $scope = $this->gwsScope;
    $cleanup = [];
    $originalUser = Mage::getSingleton('admin/session')->getUser();

    try {
        adminGwsCatalogTestAllowAll();
        $product = Mage::getModel('catalog/product');
        $product->setStoreId(0)
            ->setSku('admingws-catalog-attr-' . bin2hex(random_bytes(4)))
            ->setName('AdminGws catalog Attribute Product')
            ->setDescription('Original description')
            ->setPrice(10)
            ->setWeight(1)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
            ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
            ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
            ->setAttributeSetId((int) $product->getDefaultAttributeSetId())
            ->setWebsiteIds([$scope['website']])
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1])
            ->save();
        $cleanup[] = ['product', (int) $product->getId()];

        // Load the full product data before activating the restricted role.
        $loadedFull = Mage::getModel('catalog/product')->load((int) $product->getId());
        expect((float) $loadedFull->getPrice())->toBe(10.0);

        $allowed = array_flip([$scope['nameAttribute'], $scope['descriptionAttribute']]);
        adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => array_keys($allowed),
        ]);

        $config = Mage::getSingleton('eav/config');
        $codes = $config->getEntityAttributeCodes('catalog_product');
        expect($codes)->toContain('name', 'description', Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE)
            ->not->toContain('price', 'sku');
        expect($config->getAttribute('catalog_product', 'price')->getId())->toBeFalsy()
            ->and($config->getAttribute('catalog_product', 'description')->getId())->toBe($scope['descriptionAttribute'])
            ->and($config->getAttribute('catalog_product', Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE)->getId())
            ->toBeGreaterThan(0);
        $attributeCodes = array_map(
            static fn(Mage_Eav_Model_Entity_Attribute_Abstract $attribute): string => (string) $attribute->getAttributeCode(),
            $config->getAttributes('catalog_product'),
        );
        expect($attributeCodes)->toContain('description', Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE)
            ->not->toContain('name', 'price', 'sku', '');

        $loadedRestricted = Mage::getModel('catalog/product')->load((int) $product->getId());
        expect($loadedRestricted->getDescription())->toBe('Original description')
            ->and($loadedRestricted->getPrice())->toBeNull();
        $editableAttributeCodes = array_map(
            static fn(Mage_Eav_Model_Entity_Attribute_Abstract $attribute): string => (string) $attribute->getAttributeCode(),
            $loadedRestricted->getTypeInstance(true)->getEditableAttributes($loadedRestricted),
        );
        expect($editableAttributeCodes)->toContain('description', Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE)
            ->not->toContain('name', 'price', 'sku');

        // Restricted attribute collection only lists allowed attributes.
        $attributeCollection = Mage::getResourceModel('catalog/product_attribute_collection');
        $attributeCollection->load();
        $attributeIds = array_map(intval(...), array_keys($attributeCollection->getItems()));
        expect($attributeIds)->toContain($scope['nameAttribute'], $scope['descriptionAttribute'])
            ->not->toContain($scope['priceAttribute']);

        // Saving drops restricted attribute changes and keeps allowed changes.
        $loadedFull->setDescription('Allowed update')
            ->setPrice(99)
            ->save();
        $resource = Mage::getSingleton('core/resource');
        $write = $resource->getConnection('core_write');
        $row = $write->fetchRow(
            $write->select()
                ->from($resource->getTableName('catalog/product'), ['entity_id'])
                ->where('entity_id = ?', (int) $product->getId()),
        );
        expect($row['entity_id'])->toBe((int) $product->getId());
        // Read persisted values directly from EAV tables: restricted attributes are hidden from
        // the role-aware resource model, so getAttributeRawValue() cannot resolve "price" here.
        $storedPrice = $write->fetchOne(
            $write->select()
                ->from($resource->getTableName('catalog_product_entity_decimal'), ['value'])
                ->where('entity_id = ?', (int) $product->getId())
                ->where('attribute_id = ?', $scope['priceAttribute'])
                ->where('store_id = 0'),
        );
        $storedDescription = $write->fetchOne(
            $write->select()
                ->from($resource->getTableName('catalog_product_entity_text'), ['value'])
                ->where('entity_id = ?', (int) $product->getId())
                ->where('attribute_id = ?', $scope['descriptionAttribute'])
                ->where('store_id = 0'),
        );
        expect((float) $storedPrice)->toBe(10.0)
            ->and((string) $storedDescription)->toBe('Allowed update');

        // Role-aware EAV cache must not leak into another role in the same process.
        adminGwsCatalogTestAllowAll();
        $allCodes = $config->getEntityAttributeCodes('catalog_product');
        expect($allCodes)->toContain('name', 'description', 'price', 'sku');
        $reloaded = Mage::getModel('catalog/product')->load((int) $product->getId());
        expect((float) $reloaded->getPrice())->toBe(10.0);
    } finally {
        Mage::getSingleton('admin/session')->setUser($originalUser);
        adminGwsCatalogTestCleanup($cleanup);
    }
});

it('auto-assigns product owner and enforces own, role and selected product modes', function () {
    $scope = $this->gwsScope;
    $cleanup = [];
    $originalUser = Mage::getSingleton('admin/session')->getUser();

    try {
        $session = Mage::getSingleton('admin/session');
        $session->setUser(Mage::getModel('admin/user')->setUserId(1));
        adminGwsCatalogTestAllowAll();

        $product = Mage::getModel('catalog/product');
        $product->setStoreId(0)
            ->setSku('admingws-catalog-owner-' . bin2hex(random_bytes(4)))
            ->setName('AdminGws catalog Owner Product')
            ->setDescription('Owner product')
            ->setPrice(20)
            ->setWeight(1)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
            ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
            ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
            ->setAttributeSetId((int) $product->getDefaultAttributeSetId())
            ->setWebsiteIds([$scope['website']])
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1])
            ->save();
        $cleanup[] = ['product', (int) $product->getId()];
        $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
        $resource = $product->getResource();
        expect((int) $resource->getAttributeRawValue((int) $product->getId(), $ownerCode, 0))->toBe(1);

        // Create another product owned by a different admin user.
        $otherProduct = Mage::getModel('catalog/product');
        $otherProduct->setStoreId(0)
            ->setSku('admingws-catalog-other-owner-' . bin2hex(random_bytes(4)))
            ->setName('AdminGws catalog Other Owner Product')
            ->setDescription('Other owner product')
            ->setPrice(25)
            ->setWeight(1)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
            ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
            ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
            ->setAttributeSetId((int) $otherProduct->getDefaultAttributeSetId())
            ->setWebsiteIds([$scope['website']])
            ->setData($ownerCode, 41)
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1])
            ->save();
        $cleanup[] = ['product', (int) $otherProduct->getId()];
        expect((int) $otherProduct->getResource()->getAttributeRawValue((int) $otherProduct->getId(), $ownerCode, 0))
            ->toBe(41);

        $role = adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN,
        ]);
        $collectionIds = adminGwsCatalogTestProductIds(Mage::getResourceModel('catalog/product_collection'));
        expect($collectionIds)->toContain((int) $product->getId())
            ->not->toContain((int) $otherProduct->getId());
        expect(Mage::getModel('catalog/product')->load((int) $product->getId())->getId())->toBe((int) $product->getId());
        expect(fn() => Mage::getModel('catalog/product')->load((int) $otherProduct->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);

        $loadedOther = Mage::getModel('catalog/product');
        $loadedOther->getResource()->load($loadedOther, (int) $otherProduct->getId());
        $loadedOther->setName('Cannot save other owner');
        expect(fn() => $loadedOther->save())->toThrow(Mage_Core_Exception::class);

        // Same-role mode also includes current user's products.
        $role = adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE,
        ]);
        $roleCollectionIds = adminGwsCatalogTestProductIds(Mage::getResourceModel('catalog/product_collection'));
        expect($roleCollectionIds)->toContain((int) $product->getId())
            ->not->toContain((int) $otherProduct->getId());

        // Selected products mode restricts list, load and save to selected products.
        $role = adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
            'gws_products' => [$scope['productInSubtree']],
        ]);
        $selectedIds = adminGwsCatalogTestProductIds(Mage::getResourceModel('catalog/product_collection'));
        expect($selectedIds)->toContain($scope['productInSubtree'])
            ->not->toContain($scope['productOutsideCategory']);
        expect(fn() => Mage::getModel('catalog/product')->load($scope['productOutsideCategory']))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);

        // Product owner grid column, filter/export value and owner attribute selection.
        $role = adminGwsCatalogTestActivateWebsiteRole($scope);
        $grid = Mage::app()->getLayout()->createBlock('adminhtml/catalog_product_grid');
        Mage::app()->getRequest()->setControllerName('product')->setActionName('index')->setRouteName('adminhtml');
        Mage::app()->getRequest()->clearParams();
        Mage::app()->getRequest()->setParams(['limit' => 1, 'page' => 1]);
        $prepareColumns = new ReflectionMethod($grid, '_prepareColumns');
        $prepareColumns->setAccessible(true);
        $prepareColumns->invoke($grid);
        Mage::dispatchEvent('adminhtml_block_widget_grid_prepare_columns_after', ['grid' => $grid, 'grid_block_id' => $grid->getId()]);
        Mage::dispatchEvent('adminhtml_block_widget_grid_prepare_collection_after', ['grid' => $grid, 'collection' => null]);
        $ownerColumn = $grid->getColumn($ownerCode);
        expect($ownerColumn)->not->toBeFalse()
            ->and($ownerColumn->getFilter())->not->toBeFalse();
        $exportRow = new Maho\DataObject([$ownerCode => 1]);
        $helper = Mage::helper('enterprise_admingws');
        assert($helper instanceof Enterprise_AdminGws_Helper_Data);
        expect((string) $ownerColumn->getRowFieldExport($exportRow))
            ->toContain((string) ($helper->getAdminUserNames()[1] ?? ''));
        $collection = Mage::getModel('catalog/product')->getCollection();
        (new Enterprise_AdminGws_Model_Collections(['role' => $role]))->limitProducts($collection);
        $collection->addFieldToFilter('entity_id', ['in' => [(int) $product->getId(), (int) $otherProduct->getId()]]);
        $collection->load();
        $rows = [];
        foreach ($collection as $item) {
            $rows[] = [
                'id' => (int) $item->getId(),
                'owner' => (int) $item->getData($ownerCode),
            ];
        }
        expect($rows)->toContain(['id' => (int) $product->getId(), 'owner' => 1])
            ->and($rows)->toContain(['id' => (int) $otherProduct->getId(), 'owner' => 41]);
    } finally {
        Mage::getSingleton('admin/session')->setUser($originalUser);
        adminGwsCatalogTestCleanup($cleanup);
    }
});

it('saves and renders catalog restriction fields in role editor', function () {
    $scope = $this->gwsScope;
    $cleanup = [];

    try {
        $role = adminGwsCatalogTestCreateRole([
            'name' => 'AdminGws catalog ui ' . bin2hex(random_bytes(4)),
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            'gws_websites' => [$scope['website']],
            'gws_store_groups' => [$scope['group']],
            'gws_product_mode' => Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED,
            'gws_products' => [$scope['productInSubtree']],
            'gws_category_mode' => Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED,
            'gws_categories' => [$scope['selectedCategory']],
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => [$scope['descriptionAttribute']],
        ]);
        $cleanup[] = ['role', (int) $role->getId()];
        $loadedRole = Mage::getModel('admin/roles')->load((int) $role->getId());
        Mage::register('current_role', $loadedRole);

        $block = Mage::app()->getLayout()->createBlock('enterprise_admingws/adminhtml_permissions_tab_rolesedit_gws');
        $assignableCategories = $block->getAssignableCategories();
        $selectedCategoryName = (string) Mage::getModel('catalog/category')->load($scope['selectedCategory'])->getName();
        expect($block)->toBeInstanceOf(Enterprise_AdminGws_Block_Adminhtml_Permissions_Tab_Rolesedit_Gws::class)
            ->and($block->getProductMode())->toBe('selected')
            ->and($block->getCategoryMode())->toBe('selected')
            ->and($block->getAttributeMode())->toBe('selected')
            ->and($block->getRoleProductIds())->toBe([$scope['productInSubtree']])
            ->and($block->getRoleCategoryIds())->toBe([$scope['selectedCategory']])
            ->and($block->getRoleAttributeIds())->toBe([$scope['descriptionAttribute']])
            ->and($assignableCategories)->toHaveKey($scope['selectedCategory'])
            ->and($assignableCategories[$scope['selectedCategory']])->toContain($selectedCategoryName)
            ->and($selectedCategoryName)->not->toBe('')
            ->and($block->getAssignableAttributes())->toHaveKey($scope['descriptionAttribute']);

        $template = file_get_contents(
            Mage::getBaseDir('design') . '/adminhtml/default/default/template/enterprise/admingws/permissions/rolesedit/gws.phtml',
        );
        expect($template)->toContain('name="gws_product_mode"')
            ->and($template)->toContain('name="gws_category_mode"')
            ->and($template)->toContain('name="gws_categories[]"')
            ->and($template)->toContain('name="gws_attribute_mode"')
            ->and($template)->toContain('name="gws_attributes[]"');
    } finally {
        adminGwsCatalogTestCleanup($cleanup);
    }
});


it('preserves hidden product categories when a selected-category role saves a product', function () {
    $scope = $this->gwsScope;
    $cleanup = [];

    try {
        adminGwsCatalogTestAllowAll();
        $product = Mage::getModel('catalog/product');
        $product->setStoreId(0)
            ->setSku('admingws-catalog-cat-save-' . bin2hex(random_bytes(4)))
            ->setName('AdminGws catalog Category Save Product')
            ->setDescription('Category save product')
            ->setPrice(30)
            ->setWeight(1)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
            ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
            ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
            ->setAttributeSetId((int) $product->getDefaultAttributeSetId())
            ->setWebsiteIds([$scope['website']])
            ->setCategoryIds([$scope['selectedCategory'], $scope['outsideCategory']])
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1])
            ->save();
        $cleanup[] = ['product', (int) $product->getId()];

        $role = adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_category_mode' => Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED,
            'gws_categories' => [$scope['selectedCategory']],
        ]);
        $restricted = Mage::getModel('catalog/product')->load((int) $product->getId());
        expect((int) $restricted->getId())->toBe((int) $product->getId())
            ->and($restricted->isLockedAttribute('category_ids'))->toBeFalse();

        // Posting a hidden category must be ignored while original hidden categories are kept,
        // and the allowed descendant category may be assigned.
        $restricted->setCategoryIds([$scope['descendantCategory'], $scope['outsideCategory']]);
        $restricted->save();

        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $savedIds = array_map(
            intval(...),
            $read->fetchCol(
                $read->select()
                    ->from($resource->getTableName('catalog/category_product'), ['category_id'])
                    ->where('product_id = ?', (int) $product->getId())
                    ->order('category_id ASC'),
            ),
        );
        expect($savedIds)->toContain($scope['outsideCategory'], $scope['descendantCategory'])
            ->not->toContain($scope['selectedCategory']);
    } finally {
        adminGwsCatalogTestCleanup($cleanup);
    }
});

it('prepares product grid with owner filtering, export and restricted attribute columns', function () {
    $scope = $this->gwsScope;
    $cleanup = [];
    $originalUser = Mage::getSingleton('admin/session')->getUser();

    try {
        $session = Mage::getSingleton('admin/session');
        $session->setUser(Mage::getModel('admin/user')->setUserId(1));
        adminGwsCatalogTestAllowAll();

        $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
        $products = [];
        foreach ([[1, 'grid-own'], [41, 'grid-other']] as [$ownerId, $label]) {
            $product = Mage::getModel('catalog/product');
            $product->setStoreId(0)
                ->setSku('admingws-catalog-' . $label . '-' . bin2hex(random_bytes(4)))
                ->setName('AdminGws catalog Grid ' . $label)
                ->setDescription('Grid product')
                ->setPrice(35)
                ->setWeight(1)
                ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
                ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
                ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
                ->setAttributeSetId((int) $product->getDefaultAttributeSetId())
                ->setWebsiteIds([$scope['website']])
                ->setData($ownerCode, $ownerId)
                ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1])
                ->save();
            $cleanup[] = ['product', (int) $product->getId()];
            $products[] = $product;
        }

        adminGwsCatalogTestActivateWebsiteRole($scope, [
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => [$scope['descriptionAttribute']],
        ]);
        $config = Mage::getSingleton('eav/config');
        expect($config->getAttribute('catalog_product', 'name')->getId())->toBeFalsy();

        $grid = Mage::app()->getLayout()->createBlock('adminhtml/catalog_product_grid');
        $request = Mage::app()->getRequest();
        $request->setControllerName('product')->setActionName('index')->setRouteName('adminhtml');
        $request->clearParams();
        $request->setParams([
            'limit' => 50,
            'page' => 1,
            'product_filter' => [$ownerCode => '1'],
        ]);

        $prepareColumns = new ReflectionMethod($grid, '_prepareColumns');
        $prepareColumns->setAccessible(true);
        $prepareColumns->invoke($grid);
        Mage::dispatchEvent('adminhtml_block_widget_grid_prepare_columns_after', [
            'grid' => $grid,
            'grid_block_id' => $grid->getId(),
        ]);
        expect($grid->getColumn($ownerCode))->not->toBeFalse()
            ->and($grid->getColumn('name'))->toBeFalse()
            ->and($grid->getColumn('price'))->toBeFalse()
            ->and($grid->getColumn('status'))->toBeFalse()
            ->and($grid->getColumn('visibility'))->toBeFalse()
            ->and($grid->getColumn('sku'))->toBeFalse();

        $prepareCollection = new ReflectionMethod($grid, '_prepareCollection');
        $prepareCollection->setAccessible(true);
        $prepareCollection->invoke($grid);
        Mage::dispatchEvent('adminhtml_block_widget_grid_prepare_collection_after', [
            'grid' => $grid,
            'collection' => $grid->getCollection(),
        ]);

        $collectionIds = array_map(
            static fn(Maho\DataObject $item): int => (int) $item->getId(),
            array_values($grid->getCollection()->getItems()),
        );
        expect($collectionIds)->toContain((int) $products[0]->getId())
            ->not->toContain((int) $products[1]->getId());

        $ownerColumn = $grid->getColumn($ownerCode);
        $helper = Mage::helper('enterprise_admingws');
        assert($helper instanceof Enterprise_AdminGws_Helper_Data);
        $exportRow = new Maho\DataObject([$ownerCode => 1]);
        expect((string) $ownerColumn->getRowFieldExport($exportRow))
            ->toContain((string) ($helper->getAdminUserNames()[1] ?? ''));

        // Grid preparation restores the restricted EAV view afterwards.
        expect($config->getAttribute('catalog_product', 'name')->getId())->toBeFalsy();
    } finally {
        Mage::getSingleton('admin/session')->setUser($originalUser);
        adminGwsCatalogTestCleanup($cleanup);
    }
});
