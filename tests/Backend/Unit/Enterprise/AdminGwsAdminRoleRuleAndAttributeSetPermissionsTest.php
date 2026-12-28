<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

/**
 * @return array{website: int, group: int, store: int, disallowedWebsite: int, disallowedStore: int}
 */
function adminGwsAdminRoleTestScope(): array
{
    $helper = Mage::helper('enterprise_admingws');
    assert($helper instanceof Enterprise_AdminGws_Helper_Data);
    $map = $helper->getStoreScopeMap();
    $website = 0;
    $group = 0;
    $store = 0;
    $disallowedWebsite = 0;
    $disallowedStore = 0;
    foreach ($map as $storeId => $info) {
        if ($storeId > 0 && $info['website_id'] > 0 && $website === 0) {
            $website = (int) $info['website_id'];
            $group = (int) $info['group_id'];
            $store = (int) $storeId;
        }
        if ($storeId > 0 && $website > 0 && $info['website_id'] !== $website && $disallowedWebsite === 0) {
            $disallowedWebsite = (int) $info['website_id'];
            $disallowedStore = (int) $storeId;
        }
    }
    if ($website === 0 || $disallowedWebsite === 0) {
        throw new RuntimeException('AdminGws admin role tests require at least two websites.');
    }
    return [
        'website' => $website,
        'group' => $group,
        'store' => $store,
        'disallowedWebsite' => $disallowedWebsite,
        'disallowedStore' => $disallowedStore,
    ];
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsAdminRoleTestActivateRole(array $data): Enterprise_AdminGws_Model_Role
{
    $adminRole = new Mage_Admin_Model_Roles();
    $adminRole->setData($data);
    $role = Mage::getSingleton('enterprise_admingws/role');
    $role->setAdminRole($adminRole);
    return $role;
}

function adminGwsAdminRoleTestAllowAll(): void
{
    Mage::getSingleton('enterprise_admingws/role')->setAdminRole(null);
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsAdminRoleTestCreateRole(array $data): Mage_Admin_Model_Roles
{
    adminGwsAdminRoleTestAllowAll();
    $role = Mage::getModel('admin/roles');
    $role->setData(array_merge([
        'name' => 'AdminGws role ' . bin2hex(random_bytes(4)),
        'parent_id' => 0,
        'role_type' => 'G',
        'sort_order' => 0,
        'user_id' => 0,
        'gws_is_all' => 1,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
    ], $data));
    $role->save();
    return $role;
}

function adminGwsAdminRoleTestCreateAdminUser(Mage_Admin_Model_Roles $role, string $suffix): Mage_Admin_Model_User
{
    adminGwsAdminRoleTestAllowAll();
    $user = Mage::getModel('admin/user');
    $user->setData([
        'username' => 'admingws_role_' . $suffix,
        'firstname' => 'AdminGws',
        'lastname' => $suffix,
        'email' => 'admingws_role_' . $suffix . '@example.com',
        'password' => 'AdminGwsTestPass!1',
        'is_active' => 1,
    ]);
    $user->save();
    $user->setRoleIds([(int) $role->getId()])
        ->setRoleUserId((int) $user->getId())
        ->saveRelations();
    return $user;
}

function adminGwsAdminRoleTestCreateCatalogAttribute(string $code, bool $usedForPromoRules = false): Mage_Catalog_Model_Resource_Eav_Attribute
{
    $setup = new Mage_Catalog_Model_Resource_Setup('catalog_setup');
    $attributeId = (int) $setup->getAttributeId('catalog_product', $code);
    if (!$attributeId) {
        $setup->addAttribute('catalog_product', $code, [
            'type' => 'varchar',
            'label' => $code,
            'input' => 'text',
            'global' => Mage_Catalog_Model_Resource_Eav_Attribute::SCOPE_GLOBAL,
            'visible' => true,
            'required' => false,
            'user_defined' => true,
            'searchable' => false,
            'filterable' => false,
            'comparable' => false,
            'visible_on_front' => false,
            'used_in_product_listing' => false,
            'used_for_promo_rules' => $usedForPromoRules ? 1 : 0,
            'unique' => false,
        ]);
        $attributeId = (int) $setup->getAttributeId('catalog_product', $code);
    }
    Mage::getSingleton('eav/config')->clear();
    $attribute = Mage::getModel('catalog/resource_eav_attribute')->load($attributeId);
    return $attribute;
}

/**
 * Create a minimal product attribute set containing only the supplied attribute IDs.
 *
 * @param list<int> $attributeIds
 */
function adminGwsAdminRoleTestCreateProductAttributeSet(string $name, array $attributeIds): int
{
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    $typeId = (int) $write->fetchOne(
        $write->select()
            ->from($resource->getTableName('eav/entity_type'), ['entity_type_id'])
            ->where('entity_type_code = ?', 'catalog_product'),
    );
    $write->insert($resource->getTableName('eav/attribute_set'), [
        'entity_type_id' => $typeId,
        'attribute_set_name' => $name,
        'sort_order' => 999,
    ]);
    $setId = (int) $write->lastInsertId($resource->getTableName('eav/attribute_set'), 'attribute_set_id');
    $write->insert($resource->getTableName('eav/attribute_group'), [
        'attribute_set_id' => $setId,
        'attribute_group_name' => 'General',
        'sort_order' => 1,
        'default_id' => 1,
    ]);
    $groupId = (int) $write->lastInsertId($resource->getTableName('eav/attribute_group'), 'attribute_group_id');
    foreach ($attributeIds as $sort => $attributeId) {
        $write->insert($resource->getTableName('eav/entity_attribute'), [
            'entity_type_id' => $typeId,
            'attribute_set_id' => $setId,
            'attribute_group_id' => $groupId,
            'attribute_id' => (int) $attributeId,
            'sort_order' => $sort + 1,
        ]);
    }
    Mage::getSingleton('eav/config')->clear();
    return $setId;
}

function adminGwsAdminRoleTestDeleteProductAttributeSet(int $setId): void
{
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    $write->delete($resource->getTableName('eav/entity_attribute'), ['attribute_set_id = ?' => $setId]);
    $write->delete($resource->getTableName('eav/attribute_group'), ['attribute_set_id = ?' => $setId]);
    $write->delete($resource->getTableName('eav/attribute_set'), ['attribute_set_id = ?' => $setId]);
    Mage::getSingleton('eav/config')->clear();
}

function adminGwsAdminRoleTestCreateRule(string $alias, array $attributes, int $websiteId, array $extra = []): Mage_Rule_Model_Abstract
{
    $rule = Mage::getModel($alias);
    $conditions = [];
    foreach (array_values($attributes) as $index => $attributeCode) {
        $conditions[] = [
            'type' => $alias === 'catalogrule/rule'
                ? 'catalogrule/rule_condition_product'
                : 'salesrule/rule_condition_product',
            'attribute' => $attributeCode,
            'operator' => '==',
            'value' => 'admingws_role',
        ];
    }
    $rule->setData(array_merge([
        'name' => 'AdminGws rule ' . bin2hex(random_bytes(4)),
        'description' => 'AdminGws rule',
        'website_ids' => [$websiteId],
        'customer_group_ids' => [0],
        'is_active' => 1,
        'simple_action' => 'by_percent',
        'discount_amount' => 5,
        'from_date' => null,
        'to_date' => null,
    ], $extra));
    $rule->getConditions()->loadArray([
        'type' => $alias === 'catalogrule/rule'
            ? 'catalogrule/rule_condition_combine'
            : 'salesrule/rule_condition_combine',
        'aggregator' => 'all',
        'value' => '1',
        'conditions' => $conditions,
    ]);
    $rule->save();
    return $rule;
}

function adminGwsAdminRoleTestController(string $controllerName, string $actionName, array $params = [], array $post = []): Mage_Core_Controller_Varien_Action
{
    $request = Mage::app()->getRequest();
    $response = new Mage_Core_Controller_Response_Http();
    $request->setModuleName('adminhtml');
    $request->setRouteName('adminhtml');
    $request->setControllerName($controllerName);
    $request->setActionName($actionName);
    $request->clearParams();
    $request->setParams($params);
    $request->setPost($post);
    return new class ($request, $response) extends Mage_Core_Controller_Varien_Action {
        public function __construct(
            Mage_Core_Controller_Request_Http $request,
            Mage_Core_Controller_Response_Http $response,
        ) {
            parent::__construct($request, $response);
        }
    };
}

beforeEach(function () {
    Mage::app()->loadAreaPart(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage_Core_Model_App_Area::PART_EVENTS);
    Mage::app()->setCurrentStore(Mage_Core_Model_App::ADMIN_STORE_ID);
    adminGwsAdminRoleTestAllowAll();
    Mage::getSingleton('eav/config')->clear();
    $this->gwsScope = adminGwsAdminRoleTestScope();
});

afterEach(function () {
    adminGwsAdminRoleTestAllowAll();
    Mage::getSingleton('eav/config')->clear();
    Mage::getSingleton('adminhtml/session')->getMessages(true);
    foreach (['current_role', 'current_promo_catalog_rule', 'current_promo_quote_rule'] as $key) {
        Mage::unregister($key);
    }
});

it('persists admin role access and validates role access escalation', function () {
    $scope = $this->gwsScope;
    $suffix = bin2hex(random_bytes(4));
    $cleanup = [];

    try {
        $roleA = adminGwsAdminRoleTestCreateRole(['name' => 'AdminGws allowed A ' . $suffix]);
        $roleB = adminGwsAdminRoleTestCreateRole(['name' => 'AdminGws allowed B ' . $suffix]);
        $roleC = adminGwsAdminRoleTestCreateRole(['name' => 'AdminGws denied C ' . $suffix]);
        $cleanup[] = ['role', (int) $roleA->getId()];
        $cleanup[] = ['role', (int) $roleB->getId()];
        $cleanup[] = ['role', (int) $roleC->getId()];

        $role = adminGwsAdminRoleTestCreateRole([
            'name' => 'AdminGws role access ' . $suffix,
            'gws_role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED,
            'gws_allowed_roles' => [(int) $roleA->getId(), (int) $roleB->getId()],
        ]);
        $cleanup[] = ['role', (int) $role->getId()];

        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $row = $read->fetchRow(
            $read->select()
                ->from($resource->getTableName('admin/role'), ['gws_role_mode'])
                ->where('role_id = ?', (int) $role->getId()),
        );
        expect($row['gws_role_mode'])->toBe('selected');

        $allowedRows = $read->fetchCol(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_allowed_role'), ['allowed_role_id'])
                ->where('role_id = ?', (int) $role->getId())
                ->order('allowed_role_id ASC'),
        );
        expect(array_map(intval(...), $allowedRows))
            ->toBe([(int) $roleA->getId(), (int) $roleB->getId()]);

        $loaded = Mage::getModel('admin/roles')->load((int) $role->getId());
        $runtime = Mage::getSingleton('enterprise_admingws/role');
        $runtime->setAdminRole($loaded);
        expect($runtime->getRoleMode())->toBe('selected')
            ->and($runtime->getRoleAccessMode())->toBe('selected')
            ->and($runtime->hasAdminRoleRestrictions())->toBeTrue()
            ->and($runtime->getAllowedRoleIds())->toBe([(int) $roleA->getId(), (int) $roleB->getId()])
            ->and($runtime->getAllowedAdminRoleIds())->toBe([(int) $roleA->getId(), (int) $roleB->getId()])
            ->and($runtime->canManageAdminRole((int) $roleA->getId()))->toBeTrue()
            ->and($runtime->canManageAdminRole((int) $roleC->getId()))->toBeFalse()
            ->and($runtime->canAssignAdminRole((int) $roleB->getId()))->toBeTrue()
            ->and($runtime->canAssignAdminRole((int) $roleC->getId()))->toBeFalse();

        // Selected roles are assigned to users and can be checked through the role membership helpers.
        $userA = adminGwsAdminRoleTestCreateAdminUser($roleA, 'a_' . $suffix);
        $userB = adminGwsAdminRoleTestCreateAdminUser($roleB, 'b_' . $suffix);
        $userC = adminGwsAdminRoleTestCreateAdminUser($roleC, 'c_' . $suffix);
        $cleanup[] = ['user', (int) $userA->getId()];
        $cleanup[] = ['user', (int) $userB->getId()];
        $cleanup[] = ['user', (int) $userC->getId()];
        $runtime->setAdminRole($loaded);
        expect($runtime->canManageAdminUser((int) $userA->getId()))->toBeTrue()
            ->and($runtime->canManageAdminUser((int) $userB->getId()))->toBeTrue()
            ->and($runtime->canManageAdminUser((int) $userC->getId()))->toBeFalse()
            ->and($runtime->getAllowedAdminUserIds())->toContain((int) $userA->getId(), (int) $userB->getId())
            ->not->toContain((int) $userC->getId());

        // Validator rejects invalid roles and escalation.
        $validator = new Enterprise_AdminGws_Model_Role_Validator();
        $actor = adminGwsAdminRoleTestActivateRole([
            'gws_is_all' => 1,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            'gws_role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED,
            'gws_allowed_roles' => [(int) $roleA->getId()],
        ]);
        expect(fn() => $validator->validate(
            $actor,
            'all',
            true,
            [],
            [],
            [],
            'all',
            [],
            'all',
            [],
            'all',
            [],
            ['role_access' => ['mode' => 'all', 'ids' => []]],
        ))->toThrow(Mage_Core_Exception::class, 'all admin roles');
        expect(fn() => $validator->validate(
            $actor,
            'all',
            true,
            [],
            [],
            [],
            'all',
            [],
            'all',
            [],
            'all',
            [],
            ['role_access' => ['mode' => 'selected', 'ids' => [(int) $roleC->getId()]]],
        ))->toThrow(Mage_Core_Exception::class, 'not allowed');
        expect(fn() => $validator->validate(
            $actor,
            'all',
            true,
            [],
            [],
            [],
            'all',
            [],
            'all',
            [],
            'all',
            [],
            ['role_access' => ['mode' => 'selected', 'ids' => [999999]]],
        ))->toThrow(Mage_Core_Exception::class, 'Wrong admin role ID');
        expect(fn() => $validator->validate(
            $actor,
            'all',
            true,
            [],
            [],
            [],
            'all',
            [],
            'all',
            [],
            'all',
            [],
            ['role_access' => ['mode' => 'selected', 'ids' => []]],
        ))->toThrow(Mage_Core_Exception::class, 'at least one admin role');
        $validated = $validator->validate(
            $actor,
            'all',
            true,
            [],
            [],
            [],
            'all',
            [],
            'all',
            [],
            'all',
            [],
            ['role_access' => ['mode' => 'selected', 'ids' => [(int) $roleA->getId()]]],
        );
        expect($validated['role_mode'])->toBe('selected')
            ->and($validated['allowed_roles'])->toBe([(int) $roleA->getId()]);

        // Scope-limited actors cannot grant an all-scope role.
        $scopeRole = adminGwsAdminRoleTestCreateRole([
            'name' => 'AdminGws scoped role ' . $suffix,
            'gws_is_all' => 0,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            'gws_websites' => [$scope['website']],
            'gws_store_groups' => [$scope['group']],
        ]);
        $cleanup[] = ['role', (int) $scopeRole->getId()];
        $allTarget = adminGwsAdminRoleTestCreateRole(['name' => 'AdminGws all target ' . $suffix]);
        $cleanup[] = ['role', (int) $allTarget->getId()];
        $websiteActor = adminGwsAdminRoleTestActivateRole([
            'gws_is_all' => 0,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            'gws_websites' => [$scope['website']],
            'gws_store_groups' => [$scope['group']],
            'gws_role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_ALL,
        ]);
        expect(fn() => $validator->validate(
            $websiteActor,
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
            ['role_access' => ['mode' => 'selected', 'ids' => [(int) $allTarget->getId()]]],
        ))->toThrow(Mage_Core_Exception::class, 'not allowed');
        $validatedScope = $validator->validate(
            $websiteActor,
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
            ['role_access' => ['mode' => 'selected', 'ids' => [(int) $scopeRole->getId()]]],
        );
        expect($validatedScope['allowed_roles'])->toBe([(int) $scopeRole->getId()]);

        // UI block and template expose the fields.
        adminGwsAdminRoleTestAllowAll();
        Mage::register('current_role', $loaded);
        $block = Mage::app()->getLayout()->createBlock('enterprise_admingws/adminhtml_permissions_tab_rolesedit_gws');
        expect($block->getRoleMode())->toBe('selected')
            ->and($block->getRoleAllowedRoleIds())->toBe([(int) $roleA->getId(), (int) $roleB->getId()])
            ->and($block->getAssignableAdminRoles())->toHaveKey((int) $roleA->getId())
            ->and($block->getAssignableAdminRoles())->toHaveKey((int) $roleB->getId());
        $template = file_get_contents(
            Mage::getBaseDir('design') . '/adminhtml/default/default/template/enterprise/admingws/permissions/rolesedit/gws.phtml',
        );
        expect($template)->toContain('name="gws_role_mode"')
            ->and($template)->toContain('name="gws_allowed_roles[]"');

        // Role form request populates role access fields.
        $request = new Mage_Core_Controller_Request_Http();
        $request->setPost([
            'gws_scope_mode' => 'all',
            'gws_is_all' => '1',
            'gws_role_mode' => 'selected',
            'gws_allowed_roles' => [(int) $roleB->getId()],
        ]);
        $formRole = Mage::getModel('admin/roles');
        Mage::getSingleton('enterprise_admingws/observer')->prepareRoleSave(new Maho\Event\Observer([
            'event' => new Maho\Event(['object' => $formRole, 'request' => $request]),
        ]));
        expect($formRole->getData('gws_role_mode'))->toBe('selected')
            ->and($formRole->getData('gws_allowed_roles'))->toBe([(int) $roleB->getId()]);

        // Switching to all clears relation rows.
        adminGwsAdminRoleTestAllowAll();
        $loaded = Mage::getModel('admin/roles')->load((int) $role->getId());
        $loaded->setData('gws_role_mode', 'all')
            ->setData('gws_allowed_roles', [])
            ->save();
        $allowedRows = $read->fetchCol(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_allowed_role'), ['allowed_role_id'])
                ->where('role_id = ?', (int) $role->getId()),
        );
        expect($allowedRows)->toBe([]);
    } finally {
        adminGwsAdminRoleTestAllowAll();
        foreach (array_reverse($cleanup) as [$type, $id]) {
            try {
                if ($type === 'user') {
                    $user = Mage::getModel('admin/user')->load($id);
                } else {
                    $user = Mage::getModel('admin/roles')->load($id);
                }
                if ($user && $user->getId()) {
                    $user->delete();
                }
            } catch (Throwable) {
            }
        }
    }
});

it('filters admin users and roles and enforces role access on user and role management', function () {
    $suffix = bin2hex(random_bytes(4));
    $cleanup = [];

    try {
        $roleA = adminGwsAdminRoleTestCreateRole(['name' => 'AdminGws user role A ' . $suffix]);
        $roleB = adminGwsAdminRoleTestCreateRole(['name' => 'AdminGws user role B ' . $suffix]);
        $cleanup[] = ['role', (int) $roleA->getId()];
        $cleanup[] = ['role', (int) $roleB->getId()];
        $userA = adminGwsAdminRoleTestCreateAdminUser($roleA, 'ua_' . $suffix);
        $userB = adminGwsAdminRoleTestCreateAdminUser($roleB, 'ub_' . $suffix);
        $cleanup[] = ['user', (int) $userA->getId()];
        $cleanup[] = ['user', (int) $userB->getId()];

        $actor = adminGwsAdminRoleTestActivateRole([
            'gws_is_all' => 1,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            'gws_role_mode' => Enterprise_AdminGws_Model_Role::ROLE_MODE_SELECTED,
            'gws_allowed_roles' => [(int) $roleA->getId()],
        ]);

        $userCollection = Mage::getResourceModel('admin/user_collection');
        $userCollection->load();
        $userIds = array_map(intval(...), array_keys($userCollection->getItems()));
        expect($userIds)->toContain((int) $userA->getId())
            ->not->toContain((int) $userB->getId());

        $roleCollection = Mage::getResourceModel('admin/roles_collection');
        $roleCollection->load();
        $roleIds = array_map(intval(...), array_keys($roleCollection->getItems()));
        expect($roleIds)->toContain((int) $roleA->getId())
            ->not->toContain((int) $roleB->getId());

        $roleUsers = Mage::getResourceModel('admin/roles_user_collection');
        $roleUsers->load();
        $roleUserIds = array_map(intval(...), array_keys($roleUsers->getItems()));
        expect($roleUserIds)->toContain((int) $userA->getId())
            ->not->toContain((int) $userB->getId());

        $controllers = Mage::getSingleton('enterprise_admingws/controllers');
        $request = Mage::app()->getRequest();

        // User edit/save/delete control.
        $controller = adminGwsAdminRoleTestController('permissions_user', 'edit', ['user_id' => (int) $userA->getId()]);
        expect($controllers->validateAdminUserAction($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('edit');
        $controller = adminGwsAdminRoleTestController('permissions_user', 'edit', ['user_id' => (int) $userB->getId()]);
        expect($controllers->validateAdminUserAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');
        $controller = adminGwsAdminRoleTestController('permissions_user', 'save', ['roles' => [(int) $roleB->getId()]]);
        expect($controllers->validateAdminUserAction($controller))->toBeFalse();
        $controller = adminGwsAdminRoleTestController('permissions_user', 'save', ['roles' => [(int) $roleA->getId()]]);
        expect($controllers->validateAdminUserAction($controller))->toBeTrue();

        // Role management control and assignment of unallowed users.
        $controller = adminGwsAdminRoleTestController('permissions_role', 'editrole', ['rid' => (int) $roleA->getId()]);
        expect($controllers->validateAdminRoleAction($controller))->toBeTrue();
        $controller = adminGwsAdminRoleTestController('permissions_role', 'editrole', ['rid' => (int) $roleB->getId()]);
        expect($controllers->validateAdminRoleAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');
        $controller = adminGwsAdminRoleTestController('permissions_role', 'saverole', [
            'role_id' => (int) $roleA->getId(),
            'in_role_user' => http_build_query([(int) $userB->getId() => 0]),
        ]);
        expect($controllers->validateAdminRoleAction($controller))->toBeFalse();

        // The always-on ACL dispatcher enforces role access for all-scope roles too.
        $controller = adminGwsAdminRoleTestController('permissions_user', 'edit', ['user_id' => (int) $userB->getId()]);
        expect($controllers->validateAdminAclRequest($controller))->toBeFalse();
        $controller = adminGwsAdminRoleTestController('permissions_user', 'edit', ['user_id' => (int) $userA->getId()]);
        expect($controllers->validateAdminAclRequest($controller))->toBeTrue();

        // Model callbacks enforce role access too.
        $models = new Enterprise_AdminGws_Model_Models(['role' => $actor]);
        $loadedUserB = Mage::getModel('admin/user')->load((int) $userB->getId());
        expect(fn() => $models->adminUserSaveBefore($loadedUserB))->toThrow(Mage_Core_Exception::class);
        expect(fn() => $models->adminUserDeleteBefore($loadedUserB))->toThrow(Mage_Core_Exception::class);
        $loadedUserA = Mage::getModel('admin/user')->load((int) $userA->getId());
        $models->adminUserSaveBefore($loadedUserA);
        $newUser = Mage::getModel('admin/user')->setData('roles', [(int) $roleB->getId()]);
        expect(fn() => $models->adminUserSaveBefore($newUser))->toThrow(Mage_Core_Exception::class);

        // User model save is blocked only for users outside the allowed roles.
        expect(fn() => $loadedUserB->setFirstname('Blocked')->save())->toThrow(Mage_Core_Exception::class);
        adminGwsAdminRoleTestAllowAll();
        expect((string) Mage::getModel('admin/user')->load((int) $userB->getId())->getFirstname())
            ->not->toBe('Blocked');
    } finally {
        adminGwsAdminRoleTestAllowAll();
        foreach (array_reverse($cleanup) as [$type, $id]) {
            try {
                $model = $type === 'user'
                    ? Mage::getModel('admin/user')->load($id)
                    : Mage::getModel('admin/roles')->load($id);
                if ($model && $model->getId()) {
                    $model->delete();
                }
            } catch (Throwable) {
            }
        }
    }
});

it('restricts price rule conditions, editing and deletion by product attribute permissions', function () {
    $scope = $this->gwsScope;
    $suffix = bin2hex(random_bytes(4));
    $cleanup = [];
    $attributes = [];

    try {
        adminGwsAdminRoleTestAllowAll();
        $allowAttr = adminGwsAdminRoleTestCreateCatalogAttribute('admingws_role_rule_allow_' . $suffix, true);
        $denyAttr = adminGwsAdminRoleTestCreateCatalogAttribute('admingws_role_rule_deny_' . $suffix, true);
        $attributes[] = $allowAttr;
        $attributes[] = $denyAttr;

        $rule = adminGwsAdminRoleTestCreateRule('catalogrule/rule', [$denyAttr->getAttributeCode()], $scope['website']);
        $cleanup[] = ['rule', 'catalogrule/rule', (int) $rule->getId()];
        $salesRule = adminGwsAdminRoleTestCreateRule('salesrule/rule', [$denyAttr->getAttributeCode()], $scope['website']);
        $cleanup[] = ['rule', 'salesrule/rule', (int) $salesRule->getId()];
        $allowedRule = adminGwsAdminRoleTestCreateRule('catalogrule/rule', [$allowAttr->getAttributeCode()], $scope['website']);
        $cleanup[] = ['rule', 'catalogrule/rule', (int) $allowedRule->getId()];

        // Restrict product attributes to the allowed promo attribute.
        $roleData = [
            'gws_is_all' => 1,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => [(int) $allowAttr->getId()],
        ];
        adminGwsAdminRoleTestActivateRole($roleData);
        $helper = Mage::helper('enterprise_admingws');
        expect($helper->getRuleRestrictedAttributeCodes($rule))->toContain($denyAttr->getAttributeCode())
            ->and($helper->isRuleAllowedForRole($rule))->toBeFalse()
            ->and($helper->isRuleAllowedForRole($allowedRule))->toBeTrue();

        $loadedRule = Mage::getModel('catalogrule/rule')->load((int) $rule->getId());
        expect($loadedRule->isReadonly())->toBeTrue()
            ->and($loadedRule->isDeleteable())->toBeFalse();
        expect(fn() => $loadedRule->setName('Blocked')->save())->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedRule->delete())->toThrow(Mage_Core_Exception::class);

        $loadedAllowed = Mage::getModel('catalogrule/rule')->load((int) $allowedRule->getId());
        expect($loadedAllowed->isReadonly())->toBeFalse();
        $loadedAllowed->setName('Allowed ' . $suffix)->save();
        expect((string) $loadedAllowed->getName())->toBe('Allowed ' . $suffix);

        expect(fn() => adminGwsAdminRoleTestCreateRule('catalogrule/rule', [$denyAttr->getAttributeCode()], $scope['website']))
            ->toThrow(Mage_Core_Exception::class);
        expect(fn() => adminGwsAdminRoleTestCreateRule('salesrule/rule', [$denyAttr->getAttributeCode()], $scope['website']))
            ->toThrow(Mage_Core_Exception::class);

        $newAllowedRule = adminGwsAdminRoleTestCreateRule('catalogrule/rule', [$allowAttr->getAttributeCode()], $scope['website']);
        $cleanup[] = ['rule', 'catalogrule/rule', (int) $newAllowedRule->getId()];
        expect($newAllowedRule->getId())->toBeGreaterThan(0);

        // Condition attribute options only expose allowed attributes.
        $combine = Mage::getModel('catalogrule/rule_condition_combine');
        $options = $combine->getNewChildSelectOptions();
        $values = [];
        $collect = static function (array $items) use (&$collect, &$values): void {
            foreach ($items as $item) {
                if (isset($item['value']) && is_array($item['value'])) {
                    $collect($item['value']);
                } elseif (isset($item['value']) && is_string($item['value'])) {
                    $values[] = $item['value'];
                }
            }
        };
        $collect($options);
        expect($values)->not->toContain('catalogrule/rule_condition_product|' . $denyAttr->getAttributeCode())
            ->and($values)->toContain('catalogrule/rule_condition_product|' . $allowAttr->getAttributeCode());

        // Controller blocks save/delete of restricted rules and shows a warning on edit.
        $controllers = Mage::getSingleton('enterprise_admingws/controllers');
        $request = Mage::app()->getRequest();
        $controller = adminGwsAdminRoleTestController('promo_catalog', 'save', ['rule_id' => (int) $rule->getId()], [
            'rule' => ['conditions' => ['1--1' => [
                'type' => 'catalogrule/rule_condition_product',
                'attribute' => $allowAttr->getAttributeCode(),
            ]]],
        ]);
        expect($controllers->validateRuleEntityAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $controller = adminGwsAdminRoleTestController('promo_quote', 'delete', ['id' => (int) $salesRule->getId()]);
        expect($controllers->validateRuleEntityAction($controller))->toBeFalse();

        $controller = adminGwsAdminRoleTestController('promo_catalog', 'edit', ['id' => (int) $rule->getId()]);
        expect($controllers->validateRuleEntityAction($controller))->toBeTrue();
        $messages = Mage::getSingleton('adminhtml/session')->getMessages(true);
        expect((string) $messages->getLastAddedMessage()?->getText())->toContain('Rule cannot be deleted or saved');

        $newDeniedController = adminGwsAdminRoleTestController('promo_catalog', 'save', [], [
            'rule' => ['conditions' => ['1--1' => [
                'type' => 'catalogrule/rule_condition_product',
                'attribute' => $denyAttr->getAttributeCode(),
            ]]],
        ]);
        expect($controllers->validateRuleEntityAction($newDeniedController))->toBeFalse();

        // The always-on ACL dispatcher calls rule validation for all-scope roles.
        $dispatchController = adminGwsAdminRoleTestController('promo_catalog', 'save', ['rule_id' => (int) $rule->getId()]);
        expect($controllers->validateAdminAclRequest($dispatchController))->toBeFalse();

        // Edit buttons are removed for restricted rules.
        $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => Mage::getSingleton('enterprise_admingws/role')]);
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
        foreach (['save', 'saveandcontinue', 'save_apply', 'delete'] as $buttonId) {
            $container->addButton($buttonId, ['label' => $buttonId]);
        }
        Mage::register('current_promo_catalog_rule', $rule);
        $blocks->removeRuleEntityEditButtons(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container])],
        ));
        expect($container->hasButton('save'))->toBeFalse()
            ->and($container->hasButton('delete'))->toBeFalse();
    } finally {
        adminGwsAdminRoleTestAllowAll();
        foreach (array_reverse($cleanup) as $entry) {
            try {
                $model = Mage::getModel($entry[1])->load($entry[2]);
                if ($model->getId()) {
                    $model->delete();
                }
            } catch (Throwable) {
            }
        }
        foreach (array_reverse($attributes) as $attribute) {
            try {
                if ($attribute->getId()) {
                    $attribute->delete();
                }
            } catch (Throwable) {
            }
        }
        Mage::getSingleton('eav/config')->clear();
    }
});

it('restricts product attribute sets, new product creation and product grid add button', function () {
    $scope = $this->gwsScope;
    $suffix = bin2hex(random_bytes(4));
    $cleanup = [];
    $setId = 0;
    $attribute = null;

    try {
        adminGwsAdminRoleTestAllowAll();
        $attrCode = 'admingws_role_attr_' . $suffix;
        $attribute = adminGwsAdminRoleTestCreateCatalogAttribute($attrCode);
        $helper = Mage::helper('enterprise_admingws');
        assert($helper instanceof Enterprise_AdminGws_Helper_Data);
        $selectedCodes = ['name', 'description', 'url_key', 'price', 'weight', 'status', 'visibility', 'tax_class_id'];
        $selectedIds = [];
        foreach ($selectedCodes as $code) {
            $id = $helper->getProductAttributeIdByCode($code);
            if ($id !== null) {
                $selectedIds[] = $id;
            }
        }
        $descriptionId = (int) $helper->getProductAttributeIdByCode('description');
        $nameId = (int) $helper->getProductAttributeIdByCode('name');
        $selectedIds[] = (int) $attribute->getId();
        $selectedIds = array_values(array_unique($selectedIds));
        $setId = adminGwsAdminRoleTestCreateProductAttributeSet('AdminGws Set ' . $suffix, $selectedIds);
        expect($setId)->toBeGreaterThan(0);

        $role = adminGwsAdminRoleTestActivateRole([
            'gws_is_all' => 1,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => $selectedIds,
        ]);
        expect($helper->getRestrictedProductAttributeSetIds())->not->toContain($setId)
            ->and($helper->getAllowedProductAttributeSetIds())->toContain($setId)
            ->and($helper->isProductAttributeSetAllowed($setId))->toBeTrue()
            ->and($helper->hasAllowedProductAttributeSets())->toBeTrue();

        $setCollection = Mage::getResourceModel('eav/entity_attribute_set_collection')
            ->setEntityTypeFilter(Mage::getModel('catalog/product')->getResource()->getTypeId());
        $setIds = array_map(intval(...), array_keys($setCollection->getItems()));
        expect($setIds)->toContain($setId)
            ->not->toContain((int) Mage::getModel('catalog/product')->getDefaultAttributeSetId());

        // The new product settings form uses the filtered attribute set collection.
        $grid = Mage::app()->getLayout()->createBlock('adminhtml/catalog_product_grid');
        $prepareColumns = new ReflectionMethod($grid, '_prepareColumns');
        $prepareColumns->setAccessible(true);
        $prepareColumns->invoke($grid);
        $setColumn = $grid->getColumn('set_name');
        expect($setColumn)->not->toBeFalse();
        expect($setColumn->getOptions())->toHaveKey($setId)
            ->not->toHaveKey((int) Mage::getModel('catalog/product')->getDefaultAttributeSetId());

        // Product creation with a restricted attribute set is rejected; allowed set succeeds.
        $newProduct = Mage::getModel('catalog/product');
        $newProduct->setStoreId(0)
            ->setSku('admingws-role-denied-' . $suffix)
            ->setName('AdminGws Denied')
            ->setDescription('Denied')
            ->setPrice(10)
            ->setWeight(1)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
            ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
            ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
            ->setAttributeSetId((int) Mage::getModel('catalog/product')->getDefaultAttributeSetId())
            ->setWebsiteIds([$scope['website']])
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1]);
        expect(fn() => $newProduct->save())->toThrow(Mage_Core_Exception::class);

        $allowedProduct = Mage::getModel('catalog/product');
        $allowedProduct->setStoreId(0)
            ->setSku('admingws-role-allowed-' . $suffix)
            ->setName('AdminGws Allowed')
            ->setDescription('Allowed')
            ->setPrice(10)
            ->setWeight(1)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
            ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
            ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
            ->setAttributeSetId($setId)
            ->setWebsiteIds([$scope['website']])
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1]);
        $allowedProduct->save();
        $cleanup[] = ['product', (int) $allowedProduct->getId()];

        // Controller blocks creation with a restricted set.
        $controllers = Mage::getSingleton('enterprise_admingws/controllers');
        $request = Mage::app()->getRequest();
        $controller = adminGwsAdminRoleTestController('catalog_product', 'new', ['set' => (int) Mage::getModel('catalog/product')->getDefaultAttributeSetId()]);
        expect($controllers->validateCatalogProductAttributeSetAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');
        $controller = adminGwsAdminRoleTestController('catalog_product', 'new', ['set' => $setId]);
        expect($controllers->validateCatalogProductAttributeSetAction($controller))->toBeTrue();

        // Product grid add button is removed when no attribute set is allowed.
        $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => $role]);
        $container = new class extends Mage_Adminhtml_Block_Catalog_Product {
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
        $container->addButton('add_new', ['label' => 'Add']);
        $blocks->restrictAclBlocks(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $container])],
        ));
        expect($container->hasButton('add_new'))->toBeTrue();

        $emptyRole = adminGwsAdminRoleTestActivateRole([
            'gws_is_all' => 1,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_ALL,
            'gws_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_attributes' => [$nameId],
        ]);
        expect($helper->hasAllowedProductAttributeSets())->toBeFalse();
        $containerForEmpty = new class extends Mage_Adminhtml_Block_Catalog_Product {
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
        $containerForEmpty->addButton('add_new', ['label' => 'Add']);
        $blocksForEmpty = new Enterprise_AdminGws_Model_Blocks(['role' => $emptyRole]);
        $blocksForEmpty->restrictAclBlocks(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $containerForEmpty])],
        ));
        expect($containerForEmpty->hasButton('add_new'))->toBeFalse();
        $controller = adminGwsAdminRoleTestController('catalog_product', 'new');
        expect($controllers->validateCatalogProductAttributeSetAction($controller))->toBeFalse();
    } finally {
        adminGwsAdminRoleTestAllowAll();
        foreach (array_reverse($cleanup) as [$type, $id]) {
            try {
                if ($type === 'product') {
                    $product = Mage::getModel('catalog/product')->load($id);
                    if ($product->getId()) {
                        $product->delete();
                    }
                }
            } catch (Throwable) {
            }
        }
        if ($setId > 0) {
            try {
                adminGwsAdminRoleTestDeleteProductAttributeSet($setId);
            } catch (Throwable) {
            }
        }
        if ($attribute && $attribute->getId()) {
            try {
                $attribute->delete();
            } catch (Throwable) {
            }
        }
        Mage::getSingleton('eav/config')->clear();
    }
});
