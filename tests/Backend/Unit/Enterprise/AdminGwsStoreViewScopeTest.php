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
 *     siblingStore: int,
 *     disallowedWebsite: int,
 *     disallowedStore: int
 * }
 */
function adminGwsStoreViewTestScope(): array
{
    $map = Mage::helper('enterprise_admingws')->getStoreScopeMap();
    $byGroup = [];
    foreach ($map as $storeId => $info) {
        if ($storeId > 0 && $info['website_id'] > 0 && $info['group_id'] > 0) {
            $byGroup[$info['group_id']][] = $storeId;
        }
    }

    $groupWithSiblings = null;
    foreach ($byGroup as $groupId => $storeIds) {
        if (count($storeIds) >= 2) {
            $groupWithSiblings = $groupId;
            break;
        }
    }
    if ($groupWithSiblings === null) {
        throw new RuntimeException('AdminGws store view scope tests require a store group with at least two store views.');
    }

    $storesInGroup = $byGroup[$groupWithSiblings];
    sort($storesInGroup);
    $store = $storesInGroup[0];
    $siblingStore = $storesInGroup[1];
    $website = $map[$store]['website_id'];
    $group = $groupWithSiblings;

    $disallowedWebsite = 0;
    $disallowedStore = 0;
    foreach ($map as $storeId => $info) {
        if ($storeId > 0 && $info['website_id'] > 0 && $info['website_id'] !== $website) {
            $disallowedWebsite = $info['website_id'];
            $disallowedStore = $storeId;
            break;
        }
    }
    if ($disallowedWebsite === 0 || $disallowedStore === 0) {
        throw new RuntimeException('AdminGws store view scope tests require at least two websites.');
    }

    return [
        'website' => $website,
        'group' => $group,
        'store' => $store,
        'siblingStore' => $siblingStore,
        'disallowedWebsite' => $disallowedWebsite,
        'disallowedStore' => $disallowedStore,
    ];
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsStoreViewTestActivateRole(array $data): Enterprise_AdminGws_Model_Role
{
    $adminRole = new Mage_Admin_Model_Roles();
    $adminRole->setData($data);
    $role = Mage::getSingleton('enterprise_admingws/role');
    $role->setAdminRole($adminRole);
    return $role;
}

function adminGwsStoreViewTestAllowAll(): void
{
    Mage::getSingleton('enterprise_admingws/role')->setAdminRole(null);
}

/**
 * @param array{website: int, group: int, store: int, siblingStore: int, disallowedWebsite: int, disallowedStore: int} $scope
 * @param array<string, mixed> $overrides
 */
function adminGwsStoreViewTestActivateStoreViewRole(array $scope, array $overrides = []): Enterprise_AdminGws_Model_Role
{
    return adminGwsStoreViewTestActivateRole(array_merge([
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
        'gws_websites' => [],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store']],
        'gws_store_views' => [$scope['store']],
        'gws_relevant_websites' => [$scope['website']],
    ], $overrides));
}

/**
 * @param array<string, mixed> $overrides
 */
function adminGwsStoreViewTestActivateWebsiteRole(array $scope, array $overrides = []): Enterprise_AdminGws_Model_Role
{
    return adminGwsStoreViewTestActivateRole(array_merge([
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
        'gws_websites' => [$scope['website']],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['siblingStore']],
        'gws_relevant_websites' => [$scope['website']],
    ], $overrides));
}

/**
 * @param array<string, mixed> $overrides
 */
function adminGwsStoreViewTestActivateStoreGroupRole(array $scope, array $overrides = []): Enterprise_AdminGws_Model_Role
{
    return adminGwsStoreViewTestActivateRole(array_merge([
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_STORE_GROUP,
        'gws_websites' => [],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['siblingStore']],
        'gws_relevant_websites' => [$scope['website']],
    ], $overrides));
}

/**
 * @param array{website: int, group: int, store: int, siblingStore: int, disallowedWebsite: int, disallowedStore: int} $scope
 */
function adminGwsStoreViewTestActivateAllRole(array $scope): Enterprise_AdminGws_Model_Role
{
    return adminGwsStoreViewTestActivateRole([
        'gws_is_all' => 1,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
        'gws_websites' => [$scope['website'], $scope['disallowedWebsite']],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['siblingStore'], $scope['disallowedStore']],
        'gws_store_views' => [],
        'gws_relevant_websites' => [$scope['website'], $scope['disallowedWebsite']],
    ]);
}

function adminGwsStoreViewTestController(string $controllerName, string $actionName, array $params = []): Mage_Core_Controller_Varien_Action
{
    $request = Mage::app()->getRequest();
    $response = new Mage_Core_Controller_Response_Http();
    $request->setModuleName('adminhtml');
    $request->setRouteName('adminhtml');
    $request->setControllerName($controllerName);
    $request->setActionName($actionName);
    $request->clearParams();
    $request->setParams($params);
    return new class ($request, $response) extends Mage_Core_Controller_Varien_Action {
        public function __construct(
            Mage_Core_Controller_Request_Http $request,
            Mage_Core_Controller_Response_Http $response,
        ) {
            parent::__construct($request, $response);
        }
    };
}

/**
 * @param list<array{0: string, 1: int|string}> $cleanup
 */
function adminGwsStoreViewTestCleanup(array &$cleanup): void
{
    adminGwsStoreViewTestAllowAll();
    foreach (['cms_page', 'cms_block', 'blog_post', 'blog_category', 'current_giftcard', 'current_role'] as $key) {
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
            if ($type === 'hierarchy_node') {
                $resource = Mage::getSingleton('core/resource');
                if ($resource instanceof Mage_Core_Model_Resource) {
                    $adapter = $resource->getConnection('core_write');
                    $adapter->delete($resource->getTableName('enterprise_cms/hierarchy_node'), ['node_id = ?' => (int) $id]);
                }
                continue;
            }
            $model = match ($type) {
                'giftcard' => Mage::getModel('giftcard/giftcard')->load($id),
                'page' => Mage::getModel('cms/page')->load($id),
                'block' => Mage::getModel('cms/block')->load($id),
                'post' => Mage::getModel('blog/post')->load($id),
                'category' => Mage::getModel('blog/category')->load($id),
                default => null,
            };
            if ($model && $model->getId()) {
                $model->delete();
            }
        } catch (Throwable) {
            // Keep cleanup non-fatal so the original assertion failure surfaces.
        }
    }
}

/**
 * @param array{website: int, group: int, store: int, siblingStore: int, disallowedWebsite: int, disallowedStore: int} $scope
 * @param array<string, mixed> $data
 */
function adminGwsStoreViewTestCreateRole(array $scope, array $data): Mage_Admin_Model_Roles
{
    adminGwsStoreViewTestAllowAll();
    $role = Mage::getModel('admin/roles');
    $role->setData(array_merge([
        'name' => 'Store view role ' . bin2hex(random_bytes(4)),
        'parent_id' => 0,
        'role_type' => 'G',
        'sort_order' => 0,
        'user_id' => 0,
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW,
        'gws_websites' => '',
        'gws_store_groups' => '',
        'gws_store_views' => [$scope['store']],
    ], $data));
    $role->save();
    return $role;
}

beforeEach(function () {
    Mage::app()->loadAreaPart(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage_Core_Model_App_Area::PART_EVENTS);
    Mage::app()->setCurrentStore(Mage_Core_Model_App::ADMIN_STORE_ID);
    adminGwsStoreViewTestAllowAll();
    $this->gwsScope = adminGwsStoreViewTestScope();
    $this->gwsSuffix = bin2hex(random_bytes(4));
});

it('wires CMS, blog, gift card and store switcher callbacks', function () {
    $observer = new Enterprise_AdminGws_Model_Observer();

    expect($observer->_pickCallback('collection_load_before', new Maho_Blog_Model_Resource_Post_Collection()))
        ->toBe('addStoreFilter')
        ->and($observer->_pickCallback('collection_load_before', new Maho_Blog_Model_Resource_Category_Collection()))
        ->toBe('addStoreFilter')
        ->and($observer->_pickCallback('collection_load_before', new Mage_Cms_Model_Resource_Page_Collection()))
        ->toBe('addStoreFilter')
        ->and($observer->_pickCallback('collection_load_before', new Mage_Cms_Model_Resource_Block_Collection()))
        ->toBe('addStoreFilter')
        ->and($observer->_pickCallback('model_load_after', new Mage_Cms_Model_Page()))
        ->toBe('cmsPageLoadAfter')
        ->and($observer->_pickCallback('model_load_after', new Mage_Cms_Model_Block()))
        ->toBe('cmsBlockLoadAfter')
        ->and($observer->_pickCallback('model_save_before', new Mage_Cms_Model_Page()))
        ->toBe('cmsPageSaveBefore')
        ->and($observer->_pickCallback('model_delete_before', new Mage_Cms_Model_Block()))
        ->toBe('cmsBlockDeleteBefore')
        ->and($observer->_pickCallback('model_load_after', new Maho_Blog_Model_Post()))
        ->toBe('blogPostLoadAfter')
        ->and($observer->_pickCallback('model_save_before', new Maho_Blog_Model_Post()))
        ->toBe('blogPostSaveBefore')
        ->and($observer->_pickCallback('model_delete_before', new Maho_Blog_Model_Post()))
        ->toBe('blogPostDeleteBefore')
        ->and($observer->_pickCallback('model_load_after', new Maho_Blog_Model_Category()))
        ->toBe('blogCategoryLoadAfter')
        ->and($observer->_pickCallback('model_save_before', new Maho_Blog_Model_Category()))
        ->toBe('blogCategorySaveBefore')
        ->and($observer->_pickCallback('model_delete_before', new Maho_Blog_Model_Category()))
        ->toBe('blogCategoryDeleteBefore')
        ->and($observer->_pickCallback('block_html_before', new Maho_Blog_Block_Adminhtml_Post_Edit()))
        ->toBe('removeBlogPostButtons')
        ->and($observer->_pickCallback('block_html_before', new Maho_Blog_Block_Adminhtml_Category_Edit()))
        ->toBe('removeBlogCategoryButtons')
        ->and($observer->_pickCallback('block_html_before', new Mage_Adminhtml_Block_Store_Switcher()))
        ->toBe('restrictStoreSwitcher');

    $config = Mage::getConfig();
    expect((string) $config->getNode('adminhtml/enterprise/admingws/controller_predispatch/adminhtml__blog_post__'))
        ->toBe('validateBlogPost')
        ->and((string) $config->getNode('adminhtml/enterprise/admingws/controller_predispatch/adminhtml__blog_category__'))
        ->toBe('validateBlogCategory')
        ->and((string) $config->getNode('adminhtml/enterprise/admingws/controller_predispatch/adminhtml__giftcard_print__'))
        ->toBe('validateGiftCardPrint')
        ->and((string) $config->getNode('adminhtml/enterprise/admingws/model_load_after/blog__post'))
        ->toBe('blogPostLoadAfter')
        ->and((string) $config->getNode('adminhtml/enterprise/admingws/model_load_after/cms__block'))
        ->toBe('cmsBlockLoadAfter');
});

it('persists store view scope roles and derives runtime scope data', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        $role = adminGwsStoreViewTestCreateRole($scope, ['name' => 'Store view ' . $suffix]);
        $roleId = (int) $role->getId();
        $cleanup[] = ['role', $roleId];
        expect($roleId)->toBeGreaterThan(0);

        $resource = Mage::getSingleton('core/resource');
        $adapter = $resource->getConnection('core_read');
        $row = $adapter->fetchRow(
            $adapter->select()
                ->from($resource->getTableName('admin/role'), ['gws_scope_mode', 'gws_is_all', 'gws_websites', 'gws_store_groups'])
                ->where('role_id = ?', $roleId),
        );
        expect($row['gws_scope_mode'])->toBe('store_view')
            ->and((int) $row['gws_is_all'])->toBe(0)
            ->and((string) $row['gws_websites'])->toBe('')
            ->and((string) $row['gws_store_groups'])->toBe((string) $scope['group']);

        $relationRows = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('enterprise_admingws/role_storeview'), ['store_id'])
                ->where('role_id = ?', $roleId),
        );
        expect(array_map(intval(...), $relationRows))->toBe([$scope['store']]);

        $loaded = Mage::getModel('admin/roles')->load($roleId);
        expect($loaded->getData('gws_scope_mode'))->toBe('store_view')
            ->and($loaded->getData('gws_store_views'))->toBe([$scope['store']])
            ->and(array_map(intval(...), (array) $loaded->getData('gws_stores')))->toBe([$scope['store']])
            ->and(array_map(intval(...), (array) $loaded->getData('gws_store_groups')))->toBe([$scope['group']])
            ->and(array_map(intval(...), (array) $loaded->getData('gws_relevant_websites')))->toBe([$scope['website']])
            ->and($loaded->getData('gws_websites'))->toBe([]);

        $runtime = Mage::getSingleton('enterprise_admingws/role');
        $runtime->setAdminRole($loaded);
        expect($runtime->getScopeMode())->toBe('store_view')
            ->and($runtime->getIsStoreViewLevel())->toBeTrue()
            ->and($runtime->getIsWebsiteLevel())->toBeFalse()
            ->and($runtime->getIsAll())->toBeFalse()
            ->and($runtime->getStoreIds())->toBe([$scope['store']])
            ->and($runtime->getStoreViewIds())->toBe([$scope['store']])
            ->and($runtime->getStoreGroupIds())->toBe([$scope['group']])
            ->and($runtime->getRelevantWebsiteIds())->toBe([$scope['website']])
            ->and($runtime->getManageableGiftcardWebsiteIds())->toBe([$scope['website']])
            ->and($runtime->hasManageableGiftcardWebsites())->toBeTrue()
            ->and($runtime->canManageGiftcardWebsites([$scope['website']]))->toBeTrue()
            ->and($runtime->canManageGiftcardWebsites([$scope['website'], $scope['disallowedWebsite']]))->toBeFalse()
            ->and($runtime->canViewGiftcardWebsites([$scope['website']]))->toBeTrue()
            ->and($runtime->canViewGiftcardWebsites([$scope['disallowedWebsite']]))->toBeFalse();

        // Switching the selected store view replaces the relation rows.
        adminGwsStoreViewTestAllowAll();
        $loaded->setData('gws_store_views', [$scope['siblingStore']]);
        $loaded->save();
        $relationRows = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('enterprise_admingws/role_storeview'), ['store_id'])
                ->where('role_id = ?', $roleId),
        );
        expect(array_map(intval(...), $relationRows))->toBe([$scope['siblingStore']]);

        // Switching away from store view scope removes all relation rows.
        $loaded = Mage::getModel('admin/roles')->load($roleId);
        $loaded->setData('gws_scope_mode', 'website')
            ->setData('gws_websites', [$scope['website']])
            ->setData('gws_store_groups', [])
            ->setData('gws_store_views', []);
        $loaded->save();
        $relationRows = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('enterprise_admingws/role_storeview'), ['store_id'])
                ->where('role_id = ?', $roleId),
        );
        expect($relationRows)->toBe([]);
        $reloaded = Mage::getModel('admin/roles')->load($roleId);
        expect($reloaded->getData('gws_scope_mode'))->toBe('website')
            ->and($reloaded->getData('gws_store_views'))->toBe([]);
    } finally {
        adminGwsStoreViewTestCleanup($cleanup);
    }
});

it('rejects role scope privilege escalation and invalid scope combinations', function () {
    $scope = $this->gwsScope;
    $validator = new Enterprise_AdminGws_Model_Role_Validator();

    $allRole = adminGwsStoreViewTestActivateAllRole($scope);
    $all = $validator->validate($allRole, 'all', true, [], [], []);
    expect($all['scope_mode'])->toBe('all')
        ->and($all['is_all'])->toBe(1)
        ->and($validator->validate($allRole, 'website', false, [$scope['disallowedWebsite']], [], [])['websites'])
        ->toBe([$scope['disallowedWebsite']])
        ->and($validator->validate($allRole, 'store_view', false, [], [], [$scope['disallowedStore']])['store_views'])
        ->toBe([$scope['disallowedStore']]);

    $websiteActor = adminGwsStoreViewTestActivateWebsiteRole($scope);
    $websiteResult = $validator->validate($websiteActor, 'website', false, [$scope['website']], [], []);
    expect($websiteResult['scope_mode'])->toBe('website')
        ->and($websiteResult['store_groups'])->toBe([$scope['group']]);
    expect(fn() => $validator->validate($websiteActor, 'all', true, [], [], []))
        ->toThrow(Mage_Core_Exception::class, 'All Scopes');
    expect(fn() => $validator->validate($websiteActor, 'website', false, [$scope['disallowedWebsite']], [], []))
        ->toThrow(Mage_Core_Exception::class, 'not allowed');
    expect(fn() => $validator->validate($websiteActor, 'store_group', false, [], [$scope['group'] + 100], []))
        ->toThrow(Mage_Core_Exception::class);
    expect(fn() => $validator->validate($websiteActor, 'store_view', false, [], [], [$scope['disallowedStore']]))
        ->toThrow(Mage_Core_Exception::class, 'not allowed');
    expect($validator->validate($websiteActor, 'store_group', false, [], [$scope['group']], [])['scope_mode'])
        ->toBe('store_group')
        ->and($validator->validate($websiteActor, 'store_view', false, [], [], [$scope['store']])['scope_mode'])
        ->toBe('store_view');

    $groupActor = adminGwsStoreViewTestActivateStoreGroupRole($scope);
    expect(fn() => $validator->validate($groupActor, 'all', true, [], [], []))
        ->toThrow(Mage_Core_Exception::class);
    expect(fn() => $validator->validate($groupActor, 'website', false, [$scope['website']], [], []))
        ->toThrow(Mage_Core_Exception::class, 'Website scope');
    expect(fn() => $validator->validate($groupActor, 'store_view', false, [], [], [$scope['disallowedStore']]))
        ->toThrow(Mage_Core_Exception::class);
    expect($validator->validate($groupActor, 'store_group', false, [], [$scope['group']], [])['store_groups'])
        ->toBe([$scope['group']])
        ->and($validator->validate($groupActor, 'store_view', false, [], [], [$scope['store']])['store_views'])
        ->toBe([$scope['store']]);

    $storeViewActor = adminGwsStoreViewTestActivateStoreViewRole($scope);
    expect(fn() => $validator->validate($storeViewActor, 'all', true, [], [], []))
        ->toThrow(Mage_Core_Exception::class);
    expect(fn() => $validator->validate($storeViewActor, 'website', false, [$scope['website']], [], []))
        ->toThrow(Mage_Core_Exception::class);
    expect(fn() => $validator->validate($storeViewActor, 'store_group', false, [], [$scope['group']], []))
        ->toThrow(Mage_Core_Exception::class);
    // The sibling store view belongs to the derived store group but is not explicitly granted.
    expect(fn() => $validator->validate($storeViewActor, 'store_view', false, [], [], [$scope['siblingStore']]))
        ->toThrow(Mage_Core_Exception::class, 'not allowed');
    expect(fn() => $validator->validate($storeViewActor, 'store_view', false, [], [], []))
        ->toThrow(Mage_Core_Exception::class, 'at least one store view');
    $result = $validator->validate($storeViewActor, 'store_view', false, [], [], [$scope['store']]);
    expect($result['scope_mode'])->toBe('store_view')
        ->and($result['store_views'])->toBe([$scope['store']])
        ->and($result['store_groups'])->toBe([$scope['group']]);

    // Bad IDs.
    $allRole = adminGwsStoreViewTestActivateAllRole($scope);
    expect(fn() => $validator->validate($allRole, 'website', false, [999999], [], []))
        ->toThrow(Mage_Core_Exception::class, 'Wrong website ID');
    expect(fn() => $validator->validate($allRole, 'store_group', false, [], [999999], []))
        ->toThrow(Mage_Core_Exception::class, 'Wrong store ID');
    expect(fn() => $validator->validate($allRole, 'store_view', false, [], [], [999999]))
        ->toThrow(Mage_Core_Exception::class, 'Wrong store view ID');

    // Model persistence also enforces the validator.
    $allCleanup = [];
    try {
        adminGwsStoreViewTestAllowAll();
        $target = adminGwsStoreViewTestCreateRole($scope, ['name' => 'Store view escalate ' . $this->gwsSuffix]);
        $allCleanup[] = ['role', (int) $target->getId()];

        adminGwsStoreViewTestActivateStoreViewRole($scope);
        $target->setData('gws_scope_mode', 'all')->setData('gws_is_all', 1);
        expect(fn() => $target->save())->toThrow(Mage_Core_Exception::class, 'All Scopes');

        adminGwsStoreViewTestActivateWebsiteRole($scope);
        $target = Mage::getModel('admin/roles')->load((int) $target->getId());
        $target->setData('gws_scope_mode', 'store_view')
            ->setData('gws_is_all', 0)
            ->setData('gws_websites', '')
            ->setData('gws_store_groups', '')
            ->setData('gws_store_views', [$scope['disallowedStore']]);
        expect(fn() => $target->save())->toThrow(Mage_Core_Exception::class, 'not allowed');
    } finally {
        adminGwsStoreViewTestCleanup($allCleanup);
    }
});

it('limits stores, websites, groups, dropdowns and store switcher to selected store views', function () {
    $scope = $this->gwsScope;
    $role = adminGwsStoreViewTestActivateStoreViewRole($scope);
    expect($role->getIsStoreViewLevel())->toBeTrue();

    $storeCollection = Mage::getResourceModel('core/store_collection');
    $storeCollection->load();
    $storeIds = array_map(intval(...), array_keys($storeCollection->getItems()));
    expect($storeIds)->toContain($scope['store'])
        ->not->toContain($scope['siblingStore'], $scope['disallowedStore']);

    $websiteCollection = Mage::getResourceModel('core/website_collection');
    $websiteCollection->load();
    $websiteIds = array_map(intval(...), array_keys($websiteCollection->getItems()));
    expect($websiteIds)->toContain($scope['website'])
        ->not->toContain($scope['disallowedWebsite']);

    $groupCollection = Mage::getResourceModel('core/store_group_collection');
    $groupCollection->load();
    $groupIds = array_map(intval(...), array_keys($groupCollection->getItems()));
    expect($groupIds)->toContain($scope['group']);

    Mage::app()->reinitStores();
    $appStores = Mage::app()->getStores(true);
    expect($appStores)->toHaveKey($scope['store'])
        ->not->toHaveKey($scope['siblingStore'])
        ->not->toHaveKey($scope['disallowedStore']);
    $appWebsites = Mage::app()->getWebsites(true);
    expect($appWebsites)->toHaveKey($scope['website'])
        ->not->toHaveKey($scope['disallowedWebsite']);

    $systemStore = Mage::getSingleton('adminhtml/system_store');
    $systemStore->setIsAdminScopeAllowed(false)->reload();
    $flatValues = [];
    $collectValues = function (array $options) use (&$collectValues, &$flatValues): void {
        foreach ($options as $option) {
            if (is_array($option['value'] ?? null)) {
                $collectValues($option['value']);
            } elseif (isset($option['value']) && is_scalar($option['value'])) {
                $flatValues[] = (string) $option['value'];
            }
        }
    };
    $collectValues($systemStore->getStoreValuesForForm(false, true));
    expect($flatValues)->toContain((string) $scope['store'])
        ->not->toContain((string) $scope['siblingStore'])
        ->not->toContain((string) $scope['disallowedStore'])
        ->not->toContain('0');

    $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => $role]);
    $switcher = new Mage_Adminhtml_Block_Store_Switcher();
    expect($switcher->hasDefaultOption())->toBeTrue();
    $switcher->setStoreIds([$scope['store'], $scope['disallowedStore']]);
    $blocks->restrictStoreSwitcher(new Maho\Event\Observer(
        ['event' => new Maho\Event(['block' => $switcher])],
    ));
    expect($switcher->hasDefaultOption())->toBeFalse()
        ->and($switcher->getStoreIds())->toBe([$scope['store']]);

    // Legacy roles without gws_scope_mode infer their scope from stored data.
    adminGwsStoreViewTestAllowAll();
    $legacyWebsite = adminGwsStoreViewTestActivateRole([
        'gws_is_all' => 0,
        'gws_websites' => [$scope['website']],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['siblingStore']],
        'gws_relevant_websites' => [$scope['website']],
    ]);
    expect($legacyWebsite->getScopeMode())->toBe('website')
        ->and($legacyWebsite->getIsWebsiteLevel())->toBeTrue()
        ->and($legacyWebsite->getIsStoreViewLevel())->toBeFalse();
    $legacyGroup = adminGwsStoreViewTestActivateStoreGroupRole($scope, ['gws_scope_mode' => null]);
    expect($legacyGroup->getScopeMode())->toBe('store_group')
        ->and($legacyGroup->getIsWebsiteLevel())->toBeFalse();

    $minimalStoreView = adminGwsStoreViewTestActivateRole([
        'gws_is_all' => 0,
        'gws_scope_mode' => 'store_view',
        'gws_store_views' => [$scope['store']],
        'gws_websites' => [$scope['website']],
    ]);
    expect($minimalStoreView->getScopeMode())->toBe('store_view')
        ->and($minimalStoreView->getIsWebsiteLevel())->toBeFalse()
        ->and($minimalStoreView->getStoreIds())->toBe([$scope['store']])
        ->and($minimalStoreView->getStoreGroupIds())->toBe([$scope['group']])
        ->and($minimalStoreView->getRelevantWebsiteIds())->toBe([$scope['website']]);
});

it('allows store view roles to manage gift cards on their relevant website only', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        adminGwsStoreViewTestAllowAll();
        $allowedCard = Mage::getModel('giftcard/giftcard')
            ->setWebsiteIds([$scope['website']])
            ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
            ->setBalance(15)
            ->setExpiresAt(null);
        $allowedCard->save();
        $cleanup[] = ['giftcard', (int) $allowedCard->getId()];

        $disallowedCard = Mage::getModel('giftcard/giftcard')
            ->setWebsiteIds([$scope['disallowedWebsite']])
            ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
            ->setBalance(20)
            ->setExpiresAt(null);
        $disallowedCard->save();
        $cleanup[] = ['giftcard', (int) $disallowedCard->getId()];

        $mixedCard = Mage::getModel('giftcard/giftcard')
            ->setWebsiteIds([$scope['website'], $scope['disallowedWebsite']])
            ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
            ->setBalance(25)
            ->setExpiresAt(null);
        $mixedCard->save();
        $cleanup[] = ['giftcard', (int) $mixedCard->getId()];

        $role = adminGwsStoreViewTestActivateStoreViewRole($scope);

        $collectionCardIds = [];
        foreach (Mage::getResourceModel('giftcard/giftcard_collection') as $card) {
            $collectionCardIds[] = (int) $card->getId();
        }
        expect($collectionCardIds)->toContain((int) $allowedCard->getId())
            ->not->toContain((int) $disallowedCard->getId(), (int) $mixedCard->getId());

        // Store view roles can create gift cards on their website.
        $newCard = Mage::getModel('giftcard/giftcard')
            ->setWebsiteIds([$scope['website']])
            ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
            ->setBalance(10)
            ->setExpiresAt(null);
        $newCard->save();
        $cleanup[] = ['giftcard', (int) $newCard->getId()];
        expect($newCard->getId())->toBeGreaterThan(0);

        expect(function () use ($scope, $suffix): void {
            Mage::getModel('giftcard/giftcard')
                ->setWebsiteIds([$scope['disallowedWebsite']])
                ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
                ->setBalance(10)
                ->setExpiresAt(null)
                ->save();
        })->toThrow(Mage_Core_Exception::class);

        $loadedAllowed = Mage::getModel('giftcard/giftcard')->load((int) $allowedCard->getId());
        $loadedAllowed->setData('recipient_email', 'storeview-' . $suffix . '@example.com')->save();
        expect($loadedAllowed->getData('recipient_email'))->toBe('storeview-' . $suffix . '@example.com');

        expect(fn() => Mage::getModel('giftcard/giftcard')->load((int) $disallowedCard->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);
        expect(fn() => Mage::getModel('giftcard/giftcard')->load((int) $mixedCard->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);
        expect(fn() => $loadedAllowed->setData('recipient_email', 'mixed@example.com')
            ->setWebsiteIds([$scope['website'], $scope['disallowedWebsite']])
            ->save())->toThrow(Mage_Core_Exception::class);

        $disallowedLoadedForDelete = Mage::getModel('giftcard/giftcard');
        // Read the record without triggering the load-after hook for deletion checks.
        $resource = Mage::getSingleton('core/resource');
        $adapter = $resource->getConnection('core_read');
        expect((int) $adapter->fetchOne(
            'SELECT COUNT(*) FROM ' . $resource->getTableName('giftcard') . ' WHERE giftcard_id = ?',
            [(int) $disallowedCard->getId()],
        ))->toBe(1);
        $disallowedLoadedForDelete->setData('giftcard_id', (int) $disallowedCard->getId())
            ->setData('website_ids', [$scope['disallowedWebsite']]);
        expect(fn() => $disallowedLoadedForDelete->delete())->toThrow(Mage_Core_Exception::class);

        $loadedNewCard = Mage::getModel('giftcard/giftcard')->load((int) $newCard->getId());
        $loadedNewCard->delete();
        expect((int) $adapter->fetchOne(
            'SELECT COUNT(*) FROM ' . $resource->getTableName('giftcard') . ' WHERE giftcard_id = ?',
            [(int) $newCard->getId()],
        ))->toBe(0);

        $controllers = new Enterprise_AdminGws_Model_Controllers();
        $request = Mage::app()->getRequest();

        $controller = adminGwsStoreViewTestController('giftcard', 'new');
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('new');

        $controller = adminGwsStoreViewTestController('giftcard', 'edit', ['id' => (int) $allowedCard->getId()]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('edit');

        $controller = adminGwsStoreViewTestController('giftcard', 'checkbalance', ['code' => (string) $allowedCard->getCode()]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('checkbalance');

        $controller = adminGwsStoreViewTestController('giftcard', 'checkbalance', ['code' => (string) $disallowedCard->getCode()]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('giftcard', 'new', ['store' => $scope['disallowedStore']]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('giftcard_print', 'pdf', ['id' => (int) $disallowedCard->getId()]);
        $controllers->validateGiftCardPrint($controller);
        expect($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('giftcard_print', 'pdf', ['id' => (int) $allowedCard->getId()]);
        $controllers->validateGiftCardPrint($controller);
        expect($request->getActionName())->toBe('pdf');

        $controller = adminGwsStoreViewTestController('giftcard', 'massDelete', ['giftcard' => [(int) $allowedCard->getId()]]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('massDelete');

        $controller = adminGwsStoreViewTestController('giftcard', 'massDelete', ['giftcard' => [(int) $allowedCard->getId(), (int) $disallowedCard->getId()]]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('giftcard', 'delete', ['id' => (int) $disallowedCard->getId()]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('giftcard', 'delete', ['id' => (int) $allowedCard->getId()]);
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('delete');

        $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => $role]);
        $container = new class extends Mage_Adminhtml_Block_Widget_Container {
            public function hasButton(string $id): bool
            {
                foreach ($this->_buttons as $buttons) {
                    if (isset($buttons[$id])) {
                        return true;
                    }
                }
                return false;
            }
        };
        $container->addButton('add', ['label' => 'Add']);
        $blocks->removeGiftCardAccountAddButton(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container])],
        ));
        expect($container->hasButton('add'))->toBeTrue();

        $container->addButton('save', ['label' => 'Save']);
        $container->addButton('delete', ['label' => 'Delete']);
        Mage::register('current_giftcard', $allowedCard);
        $blocks->removeGiftCardAccountControlButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container])],
        ));
        expect($container->hasButton('save'))->toBeTrue()
            ->and($container->hasButton('delete'))->toBeTrue();

        $container2 = new class extends Mage_Adminhtml_Block_Widget_Container {
            public function hasButton(string $id): bool
            {
                foreach ($this->_buttons as $buttons) {
                    if (isset($buttons[$id])) {
                        return true;
                    }
                }
                return false;
            }
        };
        $container2->addButton('save', ['label' => 'Save']);
        $container2->addButton('delete', ['label' => 'Delete']);
        Mage::unregister('current_giftcard');
        Mage::register('current_giftcard', $mixedCard);
        $blocks->removeGiftCardAccountControlButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container2])],
        ));
        expect($container2->hasButton('save'))->toBeFalse()
            ->and($container2->hasButton('delete'))->toBeFalse();

        // Store group roles stay read-only for gift cards.
        $groupRole = adminGwsStoreViewTestActivateStoreGroupRole($scope);
        expect($groupRole->hasManageableGiftcardWebsites())->toBeFalse()
            ->and($groupRole->canManageGiftcardWebsites([$scope['website']]))->toBeFalse()
            ->and($groupRole->canViewGiftcardWebsites([$scope['website']]))->toBeTrue();
        $controller = adminGwsStoreViewTestController('giftcard', 'new');
        $controllers->validateGiftCard($controller);
        expect($request->getActionName())->toBe('denied');
        $loadedForGroup = Mage::getModel('giftcard/giftcard')->load((int) $allowedCard->getId());
        expect($loadedForGroup->getId())->toBe((int) $allowedCard->getId());
        expect(fn() => $loadedForGroup->setData('recipient_email', 'group@example.com')->save())
            ->toThrow(Mage_Core_Exception::class);
    } finally {
        adminGwsStoreViewTestCleanup($cleanup);
    }
});

it('scopes CMS pages, blocks and hierarchy nodes to allowed store views', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        adminGwsStoreViewTestAllowAll();
        $makePage = function (string $prefix, array $stores) use ($suffix): Mage_Cms_Model_Page {
            $page = Mage::getModel('cms/page')->setData([
                'identifier' => 'storeview-' . $prefix . '-' . $suffix,
                'title' => 'Store view ' . $prefix . ' ' . $suffix,
                'content' => '<p>' . $prefix . '</p>',
                'is_active' => 1,
                'stores' => $stores,
                'root_template' => 'one_column',
            ]);
            $page->save();
            return $page;
        };
        $makeBlock = function (string $prefix, array $stores) use ($suffix): Mage_Cms_Model_Block {
            $block = Mage::getModel('cms/block')->setData([
                'identifier' => 'storeview-' . $prefix . '-' . $suffix,
                'title' => 'Store view ' . $prefix . ' ' . $suffix,
                'content' => '<p>' . $prefix . '</p>',
                'is_active' => 1,
                'stores' => $stores,
            ]);
            $block->save();
            return $block;
        };

        $allowedPage = $makePage('allowed', [$scope['store']]);
        $cleanup[] = ['page', (int) $allowedPage->getId()];
        $disallowedPage = $makePage('disallowed', [$scope['disallowedStore']]);
        $cleanup[] = ['page', (int) $disallowedPage->getId()];
        $allPage = $makePage('all', [0]);
        $cleanup[] = ['page', (int) $allPage->getId()];
        $mixedPage = $makePage('mixed', [$scope['store'], $scope['disallowedStore']]);
        $cleanup[] = ['page', (int) $mixedPage->getId()];

        $allowedBlock = $makeBlock('allowed', [$scope['store']]);
        $cleanup[] = ['block', (int) $allowedBlock->getId()];
        $disallowedBlock = $makeBlock('disallowed', [$scope['disallowedStore']]);
        $cleanup[] = ['block', (int) $disallowedBlock->getId()];
        $allBlock = $makeBlock('all', [0]);
        $cleanup[] = ['block', (int) $allBlock->getId()];

        $role = adminGwsStoreViewTestActivateStoreViewRole($scope);

        $pageCollection = Mage::getResourceModel('cms/page_collection');
        $pageCollection->load();
        $pageIds = array_map(intval(...), array_keys($pageCollection->getItems()));
        expect($pageIds)->toContain((int) $allowedPage->getId(), (int) $allPage->getId(), (int) $mixedPage->getId())
            ->not->toContain((int) $disallowedPage->getId());

        $blockCollection = Mage::getResourceModel('cms/block_collection');
        $blockCollection->load();
        $blockIds = array_map(intval(...), array_keys($blockCollection->getItems()));
        expect($blockIds)->toContain((int) $allowedBlock->getId(), (int) $allBlock->getId())
            ->not->toContain((int) $disallowedBlock->getId());

        expect(Mage::getModel('cms/page')->load((int) $allowedPage->getId())->getId())->toBe((int) $allowedPage->getId());
        expect(Mage::getModel('cms/block')->load((int) $allowedBlock->getId())->getId())->toBe((int) $allowedBlock->getId());
        expect(Mage::getModel('cms/page')->load((int) $allPage->getId())->getId())->toBe((int) $allPage->getId());
        expect(fn() => Mage::getModel('cms/page')->load((int) $disallowedPage->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);
        expect(fn() => Mage::getModel('cms/block')->load((int) $disallowedBlock->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);

        $loadedAllowed = Mage::getModel('cms/page')->load((int) $allowedPage->getId());
        $loadedAllowed->setTitle('Store view allowed updated ' . $suffix)
            ->setStores([$scope['store'], $scope['disallowedStore']])
            ->save();
        expect($loadedAllowed->getTitle())->toBe('Store view allowed updated ' . $suffix)
            ->and(array_map(intval(...), $loadedAllowed->getResource()->lookupStoreIds((int) $loadedAllowed->getId())))
            ->toBe([$scope['store']]);

        $loadedAllStore = Mage::getModel('cms/page')->load((int) $allPage->getId());
        expect(fn() => $loadedAllStore->setTitle('Nope')->save())->toThrow(Mage_Core_Exception::class);
        expect(fn() => Mage::getModel('cms/page')->load((int) $disallowedPage->getId()))->toThrow(Throwable::class);

        expect(function () use ($suffix, $scope): void {
            Mage::getModel('cms/block')->setData([
                'identifier' => 'storeview-denied-' . $suffix,
                'title' => 'Denied',
                'content' => '<p>No</p>',
                'is_active' => 1,
                'stores' => [$scope['disallowedStore']],
            ])->save();
        })->toThrow(Mage_Core_Exception::class);

        // A mixed page can be viewed but not saved or deleted by a single store view role.
        $loadedMixed = Mage::getModel('cms/page')->load((int) $mixedPage->getId());
        expect($loadedMixed->getId())->toBe((int) $mixedPage->getId());
        expect(fn() => $loadedMixed->setTitle('Cannot save')->save())->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedMixed->delete())->toThrow(Mage_Core_Exception::class);

        // Buttons are kept only for pages the role owns exclusively.
        $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => $role]);
        $container = new class extends Mage_Adminhtml_Block_Widget_Container {
            public function hasButton(string $id): bool
            {
                foreach ($this->_buttons as $buttons) {
                    if (isset($buttons[$id])) {
                        return true;
                    }
                }
                return false;
            }
        };
        foreach (['save', 'saveandcontinue', 'delete'] as $buttonId) {
            $container->addButton($buttonId, ['label' => $buttonId]);
        }
        Mage::register('cms_page', $loadedAllowed);
        $blocks->removeCmsPageButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container])],
        ));
        expect($container->hasButton('save'))->toBeTrue()
            ->and($container->hasButton('delete'))->toBeTrue();

        $restrictedContainer = new class extends Mage_Adminhtml_Block_Widget_Container {
            public function hasButton(string $id): bool
            {
                foreach ($this->_buttons as $buttons) {
                    if (isset($buttons[$id])) {
                        return true;
                    }
                }
                return false;
            }
        };
        foreach (['save', 'saveandcontinue', 'delete'] as $buttonId) {
            $restrictedContainer->addButton($buttonId, ['label' => $buttonId]);
        }
        Mage::unregister('cms_page');
        Mage::register('cms_page', $loadedAllStore);
        $blocks->removeCmsPageButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $restrictedContainer])],
        ));
        expect($restrictedContainer->hasButton('save'))->toBeFalse()
            ->and($restrictedContainer->hasButton('delete'))->toBeFalse();

        // CMS hierarchy node collection filtering uses an EXISTS condition compatible with SQLite.
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        $nodeTable = Mage::getSingleton('core/resource')->getTableName('enterprise_cms/hierarchy_node');
        $adapter->insert($nodeTable, [
            'parent_node_id' => null,
            'page_id' => (int) $allowedPage->getId(),
            'identifier' => 'storeview-allowed-' . $suffix,
            'label' => 'Allowed',
            'level' => 1,
            'sort_order' => 0,
            'scope' => 'default',
            'scope_id' => 0,
        ]);
        $allowedNodeId = (int) $adapter->lastInsertId($nodeTable, 'node_id');
        $cleanup[] = ['hierarchy_node', $allowedNodeId];
        $adapter->insert($nodeTable, [
            'parent_node_id' => null,
            'page_id' => (int) $disallowedPage->getId(),
            'identifier' => 'storeview-disallowed-' . $suffix,
            'label' => 'Disallowed',
            'level' => 1,
            'sort_order' => 0,
            'scope' => 'default',
            'scope_id' => 0,
        ]);
        $disallowedNodeId = (int) $adapter->lastInsertId($nodeTable, 'node_id');
        $cleanup[] = ['hierarchy_node', $disallowedNodeId];
        $adapter->insert($nodeTable, [
            'parent_node_id' => null,
            'page_id' => null,
            'identifier' => 'storeview-container-' . $suffix,
            'label' => 'Container',
            'level' => 1,
            'sort_order' => 0,
            'scope' => 'default',
            'scope_id' => 0,
        ]);
        $containerNodeId = (int) $adapter->lastInsertId($nodeTable, 'node_id');
        $cleanup[] = ['hierarchy_node', $containerNodeId];

        $nodeCollection = Mage::getResourceModel('enterprise_cms/hierarchy_node_collection');
        $nodeCollection->load();
        $nodeIds = array_map(intval(...), array_keys($nodeCollection->getItems()));
        expect($nodeIds)->toContain($allowedNodeId, $containerNodeId)
            ->not->toContain($disallowedNodeId);

        $controllers = new Enterprise_AdminGws_Model_Controllers();
        $request = Mage::app()->getRequest();
        $controller = adminGwsStoreViewTestController('cms_page', 'edit', ['page_id' => (int) $allowedPage->getId()]);
        expect($controllers->validateCmsPage($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('edit');
        $controller = adminGwsStoreViewTestController('cms_page', 'edit', ['page_id' => (int) $disallowedPage->getId()]);
        expect($controllers->validateCmsPage($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');
        $controller = adminGwsStoreViewTestController('cms_page', 'edit', ['page_id' => (int) $allPage->getId()]);
        expect($controllers->validateCmsPage($controller))->toBeTrue();
        $controller = adminGwsStoreViewTestController('cms_page', 'save', ['page_id' => (int) $allPage->getId()]);
        expect($controllers->validateCmsPage($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');
        $controller = adminGwsStoreViewTestController('cms_page', 'save', ['page_id' => (int) $allowedPage->getId()]);
        expect($controllers->validateCmsPage($controller))->toBeTrue();
        $controller = adminGwsStoreViewTestController('cms_page', 'delete', ['page_id' => (int) $disallowedPage->getId()]);
        expect($controllers->validateCmsPage($controller))->toBeFalse();
        $controller = adminGwsStoreViewTestController('cms_block', 'delete', ['block_id' => (int) $allBlock->getId()]);
        expect($controllers->validateCmsBlock($controller))->toBeFalse();
        $controller = adminGwsStoreViewTestController('cms_block', 'edit', ['block_id' => (int) $allowedBlock->getId()]);
        expect($controllers->validateCmsBlock($controller))->toBeTrue();

        // Delete checks: allowed is deletable, all-store/mixed are not.
        expect(fn() => $loadedAllStore->delete())->toThrow(Mage_Core_Exception::class);
        $loadedAllowed->delete();
        expect((int) $adapter->fetchOne(
            $adapter->select()
                ->from(Mage::getSingleton('core/resource')->getTableName('cms/page'), ['COUNT(*)'])
                ->where('page_id = ?', (int) $allowedPage->getId()),
        ))->toBe(0);
    } finally {
        adminGwsStoreViewTestCleanup($cleanup);
    }
});

it('scopes blog posts and categories including stores, deletion and controllers', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        adminGwsStoreViewTestAllowAll();
        $makePost = function (string $prefix, array $stores) use ($suffix): Maho_Blog_Model_Post {
            $post = Mage::getModel('blog/post')->setData([
                'title' => 'Store view ' . $prefix . ' ' . $suffix,
                'url_key' => 'storeview-' . $prefix . '-' . $suffix,
                'content' => '<p>' . $prefix . '</p>',
                'is_active' => 1,
                'publish_date' => '2026-01-01',
                'stores' => $stores,
            ]);
            $post->save();
            return $post;
        };
        $makeCategory = function (string $prefix, array $stores, int $parentId = 0) use ($suffix): Maho_Blog_Model_Category {
            $category = Mage::getModel('blog/category')->setData([
                'name' => 'Store view ' . $prefix . ' ' . $suffix,
                'url_key' => 'storeview-' . $prefix . '-' . $suffix,
                'parent_id' => $parentId,
                'is_active' => 1,
                'stores' => $stores,
            ]);
            $category->save();
            return $category;
        };

        $allowedPost = $makePost('allowed', [$scope['store']]);
        $cleanup[] = ['post', (int) $allowedPost->getId()];
        $disallowedPost = $makePost('disallowed', [$scope['disallowedStore']]);
        $cleanup[] = ['post', (int) $disallowedPost->getId()];
        $allPost = $makePost('all', [0]);
        $cleanup[] = ['post', (int) $allPost->getId()];
        $mixedPost = $makePost('mixed', [$scope['store'], $scope['disallowedStore']]);
        $cleanup[] = ['post', (int) $mixedPost->getId()];

        $allowedCategory = $makeCategory('allowed', [$scope['store']]);
        $cleanup[] = ['category', (int) $allowedCategory->getId()];
        $disallowedCategory = $makeCategory('disallowed', [$scope['disallowedStore']]);
        $cleanup[] = ['category', (int) $disallowedCategory->getId()];
        $allCategory = $makeCategory('all', [0]);
        $cleanup[] = ['category', (int) $allCategory->getId()];

        $parentCategory = $makeCategory('parent', [$scope['store']]);
        $cleanup[] = ['category', (int) $parentCategory->getId()];
        $childCategory = $makeCategory('child', [$scope['disallowedStore']], (int) $parentCategory->getId());
        $cleanup[] = ['category', (int) $childCategory->getId()];

        $role = adminGwsStoreViewTestActivateStoreViewRole($scope);

        $postCollection = Mage::getResourceModel('blog/post_collection');
        $postCollection->load();
        $postIds = array_map(intval(...), array_keys($postCollection->getItems()));
        expect($postIds)->toContain((int) $allowedPost->getId(), (int) $allPost->getId(), (int) $mixedPost->getId())
            ->not->toContain((int) $disallowedPost->getId());

        $categoryCollection = Mage::getResourceModel('blog/category_collection');
        $categoryCollection->load();
        $categoryIds = array_map(intval(...), array_keys($categoryCollection->getItems()));
        expect($categoryIds)->toContain((int) $allowedCategory->getId(), (int) $allCategory->getId())
            ->not->toContain((int) $disallowedCategory->getId());

        // Load access: visible/read-only all-store content loads, foreign content is denied.
        expect(Mage::getModel('blog/post')->load((int) $allowedPost->getId())->getId())
            ->toBe((int) $allowedPost->getId());
        expect(Mage::getModel('blog/post')->load((int) $allPost->getId())->getId())
            ->toBe((int) $allPost->getId());
        expect(fn() => Mage::getModel('blog/post')->load((int) $disallowedPost->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);
        expect(Mage::getModel('blog/category')->load((int) $allowedCategory->getId())->getId())
            ->toBe((int) $allowedCategory->getId());
        expect(fn() => Mage::getModel('blog/category')->load((int) $disallowedCategory->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);

        $loadedAllowed = Mage::getModel('blog/post')->load((int) $allowedPost->getId());
        $loadedAllowed->setTitle('Store view allowed updated ' . $suffix)
            ->setStores([$scope['store'], $scope['disallowedStore']])
            ->save();
        expect((int) $loadedAllowed->getId())->toBe((int) $allowedPost->getId());
        expect(array_map(intval(...), $loadedAllowed->getStores()))->toBe([$scope['store']]);

        $loadedAllPost = Mage::getModel('blog/post')->load((int) $allPost->getId());
        expect(fn() => $loadedAllPost->setTitle('Cannot save')->save())->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedAllPost->delete())->toThrow(Mage_Core_Exception::class);

        $loadedMixed = Mage::getModel('blog/post')->load((int) $mixedPost->getId());
        expect(fn() => $loadedMixed->setTitle('Cannot save')->save())->toThrow(Mage_Core_Exception::class);

        $loadedCategory = Mage::getModel('blog/category')->load((int) $allowedCategory->getId());
        $loadedCategory->setName('Store view allowed category updated ' . $suffix)->save();
        expect($loadedCategory->getName())->toBe('Store view allowed category updated ' . $suffix);
        $loadedAllCategory = Mage::getModel('blog/category')->load((int) $allCategory->getId());
        expect(fn() => $loadedAllCategory->setName('Cannot save')->save())->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedAllCategory->delete())->toThrow(Mage_Core_Exception::class);

        expect(function () use ($suffix, $scope): void {
            Mage::getModel('blog/post')->setData([
                'title' => 'Denied ' . $suffix,
                'url_key' => 'storeview-denied-' . $suffix,
                'content' => '<p>No</p>',
                'is_active' => 1,
                'publish_date' => '2026-01-01',
                'stores' => [$scope['disallowedStore']],
            ])->save();
        })->toThrow(Mage_Core_Exception::class);

        $newAllowedPost = $makePost('newallowed', [$scope['store']]);
        $cleanup[] = ['post', (int) $newAllowedPost->getId()];
        expect($newAllowedPost->getId())->toBeGreaterThan(0);

        // Deleting a category whose descendant belongs to another store is rejected.
        $loadedParentCategory = Mage::getModel('blog/category')->load((int) $parentCategory->getId());
        expect(fn() => $loadedParentCategory->delete())->toThrow(Mage_Core_Exception::class);

        // View allows all-store content but the edit buttons are removed.
        $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => $role]);
        $makeContainer = fn() => new class extends Mage_Adminhtml_Block_Widget_Container {
            public function hasButton(string $id): bool
            {
                foreach ($this->_buttons as $buttons) {
                    if (isset($buttons[$id])) {
                        return true;
                    }
                }
                return false;
            }
        };
        $container = $makeContainer();
        foreach (['save', 'saveandcontinue', 'delete'] as $buttonId) {
            $container->addButton($buttonId, ['label' => $buttonId]);
        }
        Mage::register('blog_post', $loadedAllowed);
        $blocks->removeBlogPostButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container])],
        ));
        expect($container->hasButton('save'))->toBeTrue()
            ->and($container->hasButton('delete'))->toBeTrue();

        $restrictedContainer = $makeContainer();
        foreach (['save', 'saveandcontinue', 'delete'] as $buttonId) {
            $restrictedContainer->addButton($buttonId, ['label' => $buttonId]);
        }
        Mage::unregister('blog_post');
        Mage::register('blog_post', $loadedAllPost);
        $blocks->removeBlogPostButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $restrictedContainer])],
        ));
        expect($restrictedContainer->hasButton('save'))->toBeFalse()
            ->and($restrictedContainer->hasButton('delete'))->toBeFalse();

        // Controller validators.
        $controllers = new Enterprise_AdminGws_Model_Controllers();
        $request = Mage::app()->getRequest();

        $controller = adminGwsStoreViewTestController('blog_post', 'edit', ['id' => (int) $allowedPost->getId()]);
        expect($controllers->validateBlogPost($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('edit');

        $controller = adminGwsStoreViewTestController('blog_post', 'edit', ['id' => (int) $disallowedPost->getId()]);
        expect($controllers->validateBlogPost($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('blog_post', 'edit', ['id' => (int) $allPost->getId()]);
        expect($controllers->validateBlogPost($controller))->toBeTrue();

        $controller = adminGwsStoreViewTestController('blog_post', 'save', ['id' => (int) $allPost->getId()]);
        expect($controllers->validateBlogPost($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $controller = adminGwsStoreViewTestController('blog_post', 'save', ['id' => (int) $allowedPost->getId()]);
        expect($controllers->validateBlogPost($controller))->toBeTrue();

        $controller = adminGwsStoreViewTestController('blog_post', 'massDelete', ['post' => [(int) $allowedPost->getId(), (int) $disallowedPost->getId()]]);
        expect($controllers->validateBlogPost($controller))->toBeFalse();

        $controller = adminGwsStoreViewTestController('blog_post', 'massDelete', ['post' => [(int) $allowedPost->getId()]]);
        expect($controllers->validateBlogPost($controller))->toBeTrue();

        $controller = adminGwsStoreViewTestController('blog_category', 'edit', ['id' => (int) $disallowedCategory->getId()]);
        expect($controllers->validateBlogCategory($controller))->toBeFalse();
        $controller = adminGwsStoreViewTestController('blog_category', 'posts', ['id' => (int) $allowedCategory->getId()]);
        expect($controllers->validateBlogCategory($controller))->toBeTrue();
        $controller = adminGwsStoreViewTestController('blog_category', 'postsgrid', ['id' => (int) $disallowedCategory->getId()]);
        expect($controllers->validateBlogCategory($controller))->toBeFalse();
        $controller = adminGwsStoreViewTestController('blog_category', 'massDelete', ['category' => [(int) $allowedCategory->getId(), (int) $disallowedCategory->getId()]]);
        expect($controllers->validateBlogCategory($controller))->toBeFalse();

        // Global request scope validation.
        $controller = adminGwsStoreViewTestController('blog_post', 'new', ['store' => $scope['store']]);
        expect($controllers->validateRequestScope($controller))->toBeTrue();
        $controller = adminGwsStoreViewTestController('blog_post', 'new', ['store' => $scope['disallowedStore']]);
        expect($controllers->validateRequestScope($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');
        $controller = adminGwsStoreViewTestController('some_grid', 'index', ['website' => $scope['disallowedWebsite']]);
        expect($controllers->validateRequestScope($controller))->toBeFalse();
        $controller = adminGwsStoreViewTestController('blog_post', 'new', ['store_id' => $scope['siblingStore']]);
        expect($controllers->validateRequestScope($controller))->toBeFalse();
        $controller = adminGwsStoreViewTestController('blog_post', 'new', ['store' => [$scope['store'], $scope['disallowedStore']]]);
        expect($controllers->validateRequestScope($controller))->toBeFalse();

        // Content version resolution must still read entity stores for restricted roles.
        $helper = Mage::helper('enterprise_admingws');
        expect($helper->getContentVersionEntityStoreIds('blog_post', (int) $disallowedPost->getId()))
            ->toBe([$scope['disallowedStore']])
            ->and($helper->getContentVersionEntityStoreIds('unknown_entity', 1))->toBeNull()
            ->and($helper->getContentVersionEntityStoreIds('blog_post', 0))->toBeNull();
    } finally {
        adminGwsStoreViewTestCleanup($cleanup);
    }
});

it('renders store view scope in role UI blocks and role grid renderer', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        $role = adminGwsStoreViewTestCreateRole($scope, ['name' => 'Store view ui ' . $suffix]);
        $roleId = (int) $role->getId();
        $cleanup[] = ['role', $roleId];
        $loadedRole = Mage::getModel('admin/roles')->load($roleId);

        $block = Mage::app()->getLayout()->createBlock('enterprise_admingws/adminhtml_permissions_tab_rolesedit_gws');
        Mage::register('current_role', $loadedRole);

        adminGwsStoreViewTestActivateAllRole($scope);
        expect($block->getRoleScopeMode())->toBe('store_view')
            ->and(array_keys($block->getAvailableScopeModes()))->toBe(['all', 'website', 'store_group', 'store_view'])
            ->and($block->getRoleStoreViewIds())->toBe([$scope['store']])
            ->and($block->getRoleWebsiteIds())->toBe([])
            ->and($block->getRoleStoreGroupIds())->toBe([$scope['group']])
            ->and($block->canAssignGwsAll())->toBeTrue();

        adminGwsStoreViewTestActivateWebsiteRole($scope);
        expect(array_keys($block->getAvailableScopeModes()))->toBe(['website', 'store_group', 'store_view'])
            ->and($block->canAssignGwsAll())->toBeFalse();

        adminGwsStoreViewTestActivateStoreGroupRole($scope);
        expect(array_keys($block->getAvailableScopeModes()))->toBe(['store_group', 'store_view']);

        adminGwsStoreViewTestActivateStoreViewRole($scope);
        expect(array_keys($block->getAvailableScopeModes()))->toBe(['store_view']);

        $renderer = Mage::app()->getLayout()->createBlock('enterprise_admingws/adminhtml_permissions_grid_renderer_gws');
        adminGwsStoreViewTestAllowAll();
        $row = new Maho\DataObject([
            'role_id' => $roleId,
            'gws_is_all' => 0,
            'gws_scope_mode' => 'store_view',
            'gws_websites' => '',
            'gws_store_groups' => '',
        ]);
        $html = $renderer->render($row);
        expect($html)->toContain((string) Mage::app()->getStore($scope['store'])->getName())
            ->and($html)->not->toContain((string) Mage::app()->getStore($scope['siblingStore'])->getName());

        $allRow = new Maho\DataObject(['role_id' => 0, 'gws_is_all' => 1]);
        expect($renderer->render($allRow))->toBe('All');
    } finally {
        adminGwsStoreViewTestCleanup($cleanup);
    }
});
