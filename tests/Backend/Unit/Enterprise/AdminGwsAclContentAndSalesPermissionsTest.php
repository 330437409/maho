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
 *     otherStoreInWebsite: int,
 *     disallowedWebsite: int,
 *     disallowedStore: int,
 *     orderInDisallowedStore: int,
 *     invoiceInDisallowedStore: int,
 *     shipmentInDisallowedStore: int,
 *     creditmemoInDisallowedStore: int
 * }
 */
function adminGwsAccessTestScope(): array
{
    $helper = Mage::helper('enterprise_admingws');
    assert($helper instanceof Enterprise_AdminGws_Helper_Data);
    $storeMap = $helper->getStoreScopeMap();
    $resource = Mage::getSingleton('core/resource');
    $read = $resource->getConnection('core_read');

    $website = 0;
    $group = 0;
    $store = 0;
    $disallowedWebsite = 0;
    $disallowedStore = 0;
    $otherStoreInWebsite = 0;

    foreach ($storeMap as $storeId => $info) {
        if ($storeId <= 0 || $info['website_id'] <= 0) {
            continue;
        }
        $allowedCount = 0;
        foreach ($storeMap as $otherId => $otherInfo) {
            if ($otherId > 0 && $otherInfo['website_id'] === $info['website_id']) {
                $allowedCount++;
            }
        }
        if ($allowedCount < 2) {
            continue;
        }
        $website = (int) $info['website_id'];
        $group = (int) $info['group_id'];
        $store = (int) $storeId;
        foreach ($storeMap as $otherId => $otherInfo) {
            if ($otherId > 0 && $otherId !== $store && $otherInfo['website_id'] === $website) {
                $otherStoreInWebsite = (int) $otherId;
                break;
            }
        }
        break;
    }
    foreach ($storeMap as $storeId => $info) {
        if ($storeId > 0 && $info['website_id'] > 0 && $info['website_id'] !== $website) {
            $disallowedWebsite = (int) $info['website_id'];
            $disallowedStore = (int) $storeId;
            break;
        }
    }
    if ($website === 0 || $disallowedWebsite === 0) {
        throw new RuntimeException('AdminGws access tests require at least two websites.');
    }

    $orderId = 0;
    $invoiceId = 0;
    $shipmentId = 0;
    $creditmemoId = 0;
    foreach ([
        'order' => ['sales/order', 'entity_id'],
        'invoice' => ['sales/invoice', 'entity_id'],
        'shipment' => ['sales/shipment', 'entity_id'],
        'creditmemo' => ['sales/creditmemo', 'entity_id'],
    ] as $key => $pair) {
        [$entity, $idField] = $pair;
        $table = $resource->getTableName($entity);
        $id = (int) $read->fetchOne(
            $read->select()
                ->from($table, [$idField])
                ->where('store_id = ?', $disallowedStore)
                ->limit(1),
        );
        if ($key === 'order') {
            $orderId = $id;
        } elseif ($key === 'invoice') {
            $invoiceId = $id;
        } elseif ($key === 'shipment') {
            $shipmentId = $id;
        } else {
            $creditmemoId = $id;
        }
    }

    return [
        'website' => $website,
        'group' => $group,
        'store' => $store,
        'otherStoreInWebsite' => $otherStoreInWebsite,
        'disallowedWebsite' => $disallowedWebsite,
        'disallowedStore' => $disallowedStore,
        'orderInDisallowedStore' => $orderId,
        'invoiceInDisallowedStore' => $invoiceId,
        'shipmentInDisallowedStore' => $shipmentId,
        'creditmemoInDisallowedStore' => $creditmemoId,
    ];
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsAccessTestActivateRole(array $data): Enterprise_AdminGws_Model_Role
{
    $adminRole = new Mage_Admin_Model_Roles();
    $adminRole->setData($data);
    $role = Mage::getSingleton('enterprise_admingws/role');
    $role->setAdminRole($adminRole);
    return $role;
}

function adminGwsAccessTestAllowAll(): void
{
    Mage::getSingleton('enterprise_admingws/role')->setAdminRole(null);
}

/**
 * @param array<string, mixed> $overrides
 */
function adminGwsAccessTestActivateWebsiteRole(array $scope, array $overrides = []): Enterprise_AdminGws_Model_Role
{
    return adminGwsAccessTestActivateRole(array_merge([
        'gws_is_all' => 0,
        'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
        'gws_websites' => [$scope['website']],
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store']],
        'gws_relevant_websites' => [$scope['website']],
    ], $overrides));
}

/**
 * @param list<string> $resources
 */
function adminGwsAccessTestAclLogin(array $resources): void
{
    $acl = Mage::getModel('admin/acl');
    Mage::getSingleton('admin/config')->loadAclResources($acl);

    $allowed = [];
    foreach ($resources as $resource) {
        $path = 'admin';
        $allowed[$path] = true;
        foreach (explode('/', $resource) as $part) {
            $path .= '/' . $part;
            if (!$acl->hasResource($path)) {
                throw new RuntimeException("Unknown ACL resource $path");
            }
            $allowed[$path] = true;
        }
    }

    $rules = [];
    foreach ($acl->getResources() as $resourceId) {
        $rules[] = [
            'role_type' => 'G',
            'role_id' => 900201,
            'resource_id' => $resourceId,
            'privileges' => '',
            'assert_id' => 0,
            'permission' => isset($allowed[$resourceId]) ? 'allow' : 'deny',
        ];
    }

    $resource = Mage::getResourceModel('admin/acl');
    $resource->loadRoles($acl, [
        ['role_id' => 900201, 'parent_id' => 0, 'role_type' => 'G', 'user_id' => 0],
        ['role_id' => 900202, 'parent_id' => 900201, 'role_type' => 'U', 'user_id' => 900203],
    ]);
    $resource->loadRules($acl, $rules);

    $session = Mage::getSingleton('admin/session');
    $session->setUser(Mage::getModel('admin/user')->setUserId(900203));
    $session->setAcl($acl);
}

function adminGwsAccessTestAclLogout(): void
{
    $session = Mage::getSingleton('admin/session');
    $session->setUser(null);
    $session->setAcl(null);
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsAccessTestCreateRole(array $data): Mage_Admin_Model_Roles
{
    adminGwsAccessTestAllowAll();
    $role = Mage::getModel('admin/roles');
    $role->setData(array_merge([
        'name' => 'AdminGws Access role ' . bin2hex(random_bytes(4)),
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
 * @param array<string, mixed> $extra
 */
function adminGwsAccessTestCreateProduct(array $extra = []): Mage_Catalog_Model_Product
{
    $site = Mage::app()->getWebsite(true);
    $product = Mage::getModel('catalog/product');
    $product->setStoreId(0)
        ->setSku('admingws-access-product-' . bin2hex(random_bytes(4)))
        ->setName('AdminGws Access Product')
        ->setDescription('AdminGws Access Product Description')
        ->setPrice(15)
        ->setWeight(1)
        ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
        ->setVisibility(Mage_Catalog_Model_Product_Visibility::VISIBILITY_BOTH)
        ->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE)
        ->setAttributeSetId((int) $product->getDefaultAttributeSetId())
        ->setWebsiteIds([(int) $site->getId()])
        ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 0, 'is_in_stock' => 1, 'qty' => 1])
        ->addData($extra)
        ->save();
    return $product;
}

function adminGwsAccessTestCreateCmsAttribute(string $code): Mage_Cms_Model_Attribute
{
    $type = Mage::getSingleton('eav/config')->getEntityType(Mage_Cms_Model_Page::ENTITY);
    $attribute = Mage::getModel('cms/attribute')->setData([
        'entity_type_id' => (int) $type->getId(),
        'attribute_code' => $code,
        'frontend_input' => 'text',
        'frontend_label' => $code,
        'backend_type' => 'static',
        'is_user_defined' => 1,
    ]);
    $attribute->save();
    Mage::getSingleton('eav/config')->clear();
    return $attribute;
}

function adminGwsAccessTestCreateBlogAttribute(string $entityTypeCode, string $code): Maho_Blog_Model_Resource_Eav_Attribute
{
    $type = Mage::getSingleton('eav/config')->getEntityType($entityTypeCode);
    $setId = (int) $type->getDefaultAttributeSetId();
    $attribute = Mage::getModel('blog/resource_eav_attribute')->setData([
        'entity_type_id' => (int) $type->getId(),
        'attribute_code' => $code,
        'backend_type' => 'varchar',
        'frontend_input' => 'text',
        'frontend_label' => $code,
        'is_user_defined' => 1,
        'is_global' => 1,
        'attribute_set_id' => $setId,
        'attribute_group_id' => (int) Mage::getResourceModel('eav/entity_attribute_group_collection')
            ->setAttributeSetFilter($setId)
            ->setSortOrder()
            ->getFirstItem()
            ->getId(),
    ]);
    $attribute->save();
    Mage::getSingleton('eav/config')->clear();
    return $attribute;
}

beforeEach(function () {
    Mage::app()->loadAreaPart(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage_Core_Model_App_Area::PART_EVENTS);
    Mage::app()->setCurrentStore(Mage_Core_Model_App::ADMIN_STORE_ID);
    adminGwsAccessTestAclLogout();
    adminGwsAccessTestAllowAll();
    Mage::getSingleton('eav/config')->clear();
    $this->gwsScope = adminGwsAccessTestScope();
});

afterEach(function () {
    adminGwsAccessTestAclLogout();
    adminGwsAccessTestAllowAll();
    Mage::getSingleton('eav/config')->clear();
    Mage::getSingleton('adminhtml/session')->getMessages(true);
});

it('exposes AdminGws ACL resources and enforces operation ACLs on controllers and models', function () {
    $scope = $this->gwsScope;
    adminGwsAccessTestAclLogin([
        'enterprise_admingws/product_owner',
        'enterprise_admingws/save_products',
        'enterprise_admingws/delete_products',
        'enterprise_admingws/create_categories',
        'enterprise_admingws/delete_categories',
        'enterprise_admingws/save_customers',
        'enterprise_admingws/delete_customers',
    ]);
    $helper = Mage::helper('enterprise_admingws');
    expect($helper->isProductOwnerAllowed())->toBeTrue()
        ->and($helper->canSaveProducts())->toBeTrue()
        ->and($helper->canDeleteProducts())->toBeTrue()
        ->and($helper->canCreateCategories())->toBeTrue()
        ->and($helper->canDeleteCategories())->toBeTrue()
        ->and($helper->canSaveCustomers())->toBeTrue()
        ->and($helper->canDeleteCustomers())->toBeTrue();

    adminGwsAccessTestAclLogin([]);
    expect($helper->isProductOwnerAllowed())->toBeFalse()
        ->and($helper->canSaveProducts())->toBeFalse()
        ->and($helper->canDeleteProducts())->toBeFalse()
        ->and($helper->canCreateCategories())->toBeFalse()
        ->and($helper->canDeleteCategories())->toBeFalse()
        ->and($helper->canSaveCustomers())->toBeFalse()
        ->and($helper->canDeleteCustomers())->toBeFalse();

    $productController = new Mage_Adminhtml_Catalog_ProductController(
        (new Mage_Core_Controller_Request_Http())->setRouteName('adminhtml')->setControllerName('catalog_product')->setActionName('save'),
        new Mage_Core_Controller_Response_Http(),
    );
    $controllers = Mage::getSingleton('enterprise_admingws/controllers');
    expect($controllers->validateAdminAclRequest($productController))->toBeFalse();

    $categoryController = new Mage_Adminhtml_Catalog_CategoryController(
        (new Mage_Core_Controller_Request_Http())->setRouteName('adminhtml')->setControllerName('catalog_category')->setActionName('delete'),
        new Mage_Core_Controller_Response_Http(),
    );
    expect($controllers->validateAdminAclRequest($categoryController))->toBeFalse();

    $customerController = new Mage_Adminhtml_CustomerController(
        (new Mage_Core_Controller_Request_Http())->setRouteName('adminhtml')->setControllerName('customer')->setActionName('save'),
        new Mage_Core_Controller_Response_Http(),
    );
    expect($controllers->validateAdminAclRequest($customerController))->toBeFalse();

    adminGwsAccessTestAclLogin(['enterprise_admingws/save_products']);
    expect($controllers->validateAdminAclRequest($productController))->toBeTrue();
    expect($controllers->validateAdminAclRequest($categoryController))->toBeFalse();

    adminGwsAccessTestAclLogin(['enterprise_admingws/delete_categories']);
    expect($controllers->validateAdminAclRequest($categoryController))->toBeTrue();
});

it('allows manual product owner editing only with the product owner ACL and hides the field otherwise', function () {
    $scope = $this->gwsScope;
    $cleanup = [];
    $originalUser = Mage::getSingleton('admin/session')->getUser();

    try {
        adminGwsAccessTestAllowAll();
        $product = adminGwsAccessTestCreateProduct(['admingws_owner' => 41]);
        $cleanup[] = ['product', (int) $product->getId()];
        $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;

        adminGwsAccessTestAclLogin(['enterprise_admingws/product_owner', 'enterprise_admingws/save_products']);
        $session = Mage::getSingleton('admin/session');
        $loaded = Mage::getModel('catalog/product')->load((int) $product->getId());
        $loaded->setData($ownerCode, 1)->save();
        expect((int) $product->getResource()->getAttributeRawValue((int) $product->getId(), $ownerCode, 0))->toBe(1);

        // Product owner field is removed when the ACL is denied.
        adminGwsAccessTestAclLogin(['enterprise_admingws/save_products']);
        $form = new Maho\Data\Form();
        $fieldset = $form->addFieldset('group_fields', ['legend' => 'Test']);
        $fieldset->addField($ownerCode, 'select', ['label' => 'Owner']);
        $fieldset->addField('description', 'textarea', ['label' => 'Description']);
        $observer = new Maho\Event\Observer(['event' => new Maho\Event(['form' => $form])]);
        Mage::getSingleton('enterprise_admingws/blocks')->removeProductOwnerFormField($observer);
        expect($form->getElement($ownerCode))->toBeNull()
            ->and($form->getElement('description'))->not->toBeNull();

        $loaded = Mage::getModel('catalog/product')->load((int) $product->getId());
        $loaded->setData($ownerCode, 41)->save();
        expect((int) $product->getResource()->getAttributeRawValue((int) $product->getId(), $ownerCode, 0))->toBe(1);

        // New product ignores a posted owner when the ACL is denied and gets the current admin user.
        $newProduct = adminGwsAccessTestCreateProduct([$ownerCode => 41]);
        $cleanup[] = ['product', (int) $newProduct->getId()];
        expect((int) $newProduct->getResource()->getAttributeRawValue((int) $newProduct->getId(), $ownerCode, 0))
            ->toBe((int) $session->getUser()->getId());
    } finally {
        adminGwsAccessTestAclLogin([
            'enterprise_admingws/product_owner',
            'enterprise_admingws/save_products',
            'enterprise_admingws/delete_products',
        ]);
        Mage::getSingleton('admin/session')->setUser($originalUser);
        adminGwsAccessTestAclLogout();
        foreach (array_reverse($cleanup) as [$type, $id]) {
            if ($type === 'product') {
                try {
                    $model = Mage::getModel('catalog/product')->load($id);
                    if ($model->getId()) {
                        $model->delete();
                    }
                } catch (Throwable) {
                }
            }
        }
    }
});

it('blocks product, category and customer writes and deletes with operation ACLs', function () {
    $scope = $this->gwsScope;
    $cleanup = [];

    try {
        adminGwsAccessTestAllowAll();
        $product = adminGwsAccessTestCreateProduct();
        $cleanup[] = ['product', (int) $product->getId()];
        $customer = Mage::getModel('customer/customer')->setWebsiteId($scope['website'])
            ->setEmail('admingws-access-' . bin2hex(random_bytes(4)) . '@example.com')
            ->setFirstname('AdminGws Access')
            ->setLastname('Customer')
            ->save();
        $cleanup[] = ['customer', (int) $customer->getId()];

        adminGwsAccessTestAclLogin([]);
        expect(fn() => adminGwsAccessTestCreateProduct())->toThrow(Mage_Core_Exception::class);
        expect(fn() => $product->delete())->toThrow(Mage_Core_Exception::class);

        adminGwsAccessTestAclLogin(['enterprise_admingws/save_products', 'enterprise_admingws/delete_products']);
        $created = adminGwsAccessTestCreateProduct();
        $cleanup[] = ['product', (int) $created->getId()];
        $loaded = Mage::getModel('catalog/product')->load((int) $created->getId());
        expect($loaded->isDeleteable())->toBeTrue();
        $loaded->delete();

        adminGwsAccessTestAclLogin([]);
        $newCategory = Mage::getModel('catalog/category')->setData([
            'name' => 'AdminGws Access Category ' . bin2hex(random_bytes(4)),
            'is_active' => 1,
            'path' => '1/2',
            'parent_id' => (int) ($scope['group'] ? Mage::app()->getGroup($scope['group'])->getRootCategoryId() : 2),
        ]);
        expect(fn() => $newCategory->save())->toThrow(Mage_Core_Exception::class);

        $existingCategory = Mage::getModel('catalog/category')->load((int) Mage::app()->getGroup($scope['group'])->getRootCategoryId());
        expect(fn() => $existingCategory->delete())->toThrow(Mage_Core_Exception::class);

        expect(fn() => $customer->delete())->toThrow(Mage_Core_Exception::class);
        expect(fn() => $customer->setFirstname('Blocked')->save())->toThrow(Mage_Core_Exception::class);

        adminGwsAccessTestAclLogin(['enterprise_admingws/save_customers']);
        $customer->setFirstname('Allowed')->save();
        expect((string) Mage::getModel('customer/customer')->load((int) $customer->getId())->getFirstname())->toBe('Allowed');
    } finally {
        adminGwsAccessTestAclLogin([
            'enterprise_admingws/product_owner',
            'enterprise_admingws/save_products',
            'enterprise_admingws/delete_products',
            'enterprise_admingws/save_customers',
            'enterprise_admingws/delete_customers',
        ]);
        foreach (array_reverse($cleanup) as [$type, $id]) {
            try {
                if ($type === 'product') {
                    $model = Mage::getModel('catalog/product')->load($id);
                } else {
                    $model = Mage::getModel('customer/customer')->load($id);
                }
                if ($model && $model->getId()) {
                    $model->delete();
                }
            } catch (Throwable) {
            }
        }
        adminGwsAccessTestAclLogout();
    }
});

it('persists and validates separate attribute modes, selected attribute IDs and sales access limits', function () {
    $scope = $this->gwsScope;
    $cleanup = [];
    $cmsA = $cmsB = $postA = $catA = null;
    $suffix = bin2hex(random_bytes(4));
    $cmsACode = 'admingws_access_cms_a_' . $suffix;
    $cmsBCode = 'admingws_access_cms_b_' . $suffix;
    $postACode = 'admingws_access_post_a_' . $suffix;
    $catACode = 'admingws_access_cat_a_' . $suffix;

    try {
        $cmsA = adminGwsAccessTestCreateCmsAttribute($cmsACode);
        $cmsB = adminGwsAccessTestCreateCmsAttribute($cmsBCode);
        $postA = adminGwsAccessTestCreateBlogAttribute(Maho_Blog_Model_Post::ENTITY, $postACode);
        $catA = adminGwsAccessTestCreateBlogAttribute(Maho_Blog_Model_Category::ENTITY, $catACode);

        $role = adminGwsAccessTestCreateRole([
            'name' => 'AdminGws Access persist ' . $suffix,
            'gws_scope_mode' => Enterprise_AdminGws_Model_Role::SCOPE_WEBSITE,
            'gws_websites' => [$scope['website']],
            'gws_store_groups' => [$scope['group']],
            'gws_cms_page_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_cms_page_attributes' => [(int) $cmsA->getId()],
            'gws_blog_post_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_blog_post_attributes' => [(int) $postA->getId()],
            'gws_blog_category_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_blog_category_attributes' => [(int) $catA->getId()],
            'gws_limit_orders' => 0,
            'gws_limit_invoices' => 1,
            'gws_limit_shipments' => 0,
            'gws_limit_memos' => 1,
        ]);
        $cleanup[] = ['role', (int) $role->getId()];

        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $row = $read->fetchRow(
            $read->select()
                ->from($resource->getTableName('admin/role'), [
                    'gws_cms_page_attribute_mode',
                    'gws_blog_post_attribute_mode',
                    'gws_blog_category_attribute_mode',
                    'gws_limit_orders',
                    'gws_limit_invoices',
                    'gws_limit_shipments',
                    'gws_limit_memos',
                ])
                ->where('role_id = ?', (int) $role->getId()),
        );
        expect($row['gws_cms_page_attribute_mode'])->toBe('selected')
            ->and($row['gws_blog_post_attribute_mode'])->toBe('selected')
            ->and($row['gws_blog_category_attribute_mode'])->toBe('selected')
            ->and((int) $row['gws_limit_orders'])->toBe(0)
            ->and((int) $row['gws_limit_invoices'])->toBe(1)
            ->and((int) $row['gws_limit_shipments'])->toBe(0)
            ->and((int) $row['gws_limit_memos'])->toBe(1);

        $relationRows = $read->fetchAll(
            $read->select()
                ->from($resource->getTableName('enterprise_admingws/role_attribute'), ['attribute_id', 'entity_type'])
                ->where('role_id = ?', (int) $role->getId())
                ->order('attribute_id ASC'),
        );
        $byType = [];
        foreach ($relationRows as $relation) {
            $byType[$relation['entity_type']][] = (int) $relation['attribute_id'];
        }
        expect($byType['cms_page'])->toBe([(int) $cmsA->getId()])
            ->and($byType['blog_post'])->toBe([(int) $postA->getId()])
            ->and($byType['blog_category'])->toBe([(int) $catA->getId()]);

        $loaded = Mage::getModel('admin/roles')->load((int) $role->getId());
        $runtime = Mage::getSingleton('enterprise_admingws/role');
        $runtime->setAdminRole($loaded);
        expect($runtime->getCmsPageAttributeMode())->toBe('selected')
            ->and($runtime->getSelectedCmsPageAttributeIds())->toBe([(int) $cmsA->getId()])
            ->and($runtime->getBlogPostAttributeMode())->toBe('selected')
            ->and($runtime->getSelectedBlogPostAttributeIds())->toBe([(int) $postA->getId()])
            ->and($runtime->getBlogCategoryAttributeMode())->toBe('selected')
            ->and($runtime->getSelectedBlogCategoryAttributeIds())->toBe([(int) $catA->getId()])
            ->and($runtime->getLimitOrders())->toBeFalse()
            ->and($runtime->getLimitInvoices())->toBeTrue()
            ->and($runtime->getLimitShipments())->toBeFalse()
            ->and($runtime->getLimitMemos())->toBeTrue();

        // Validator rejects escalation and invalid entity attribute IDs.
        $validator = new Enterprise_AdminGws_Model_Role_Validator();
        $actor = adminGwsAccessTestActivateWebsiteRole($scope, [
            'gws_cms_page_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_cms_page_attributes' => [(int) $cmsA->getId()],
            'gws_limit_orders' => 1,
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
            ['attribute_modes' => ['cms_page' => ['mode' => 'selected', 'ids' => [(int) $cmsB->getId()]]]],
        ))->toThrow(Mage_Core_Exception::class, 'CMS page attribute ID');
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
            ['attribute_modes' => ['cms_page' => ['mode' => 'all', 'ids' => []]]],
        ))->toThrow(Mage_Core_Exception::class, 'All CMS page Attributes');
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
            [
                'attribute_modes' => ['cms_page' => ['mode' => 'selected', 'ids' => [(int) $cmsA->getId()]]],
                'limits' => ['orders' => 0],
            ],
        ))->toThrow(Mage_Core_Exception::class, 'disable access limits for Orders');
        $result = $validator->validate(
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
            ['attribute_modes' => ['cms_page' => ['mode' => 'selected', 'ids' => [(int) $cmsA->getId()]]]],
        );
        expect($result['cms_page_attribute_mode'])->toBe('selected')
            ->and($result['cms_page_attributes'])->toBe([(int) $cmsA->getId()]);

        // UI block and template expose the fields.
        Mage::register('current_role', $loaded);
        $block = Mage::app()->getLayout()->createBlock('enterprise_admingws/adminhtml_permissions_tab_rolesedit_gws');
        expect($block->getCmsPageAttributeMode())->toBe('selected')
            ->and($block->getRoleCmsPageAttributeIds())->toBe([(int) $cmsA->getId()])
            ->and($block->getAssignableCmsPageAttributes())->toHaveKey((int) $cmsA->getId())
            ->and($block->getLimitOrders())->toBeFalse()
            ->and($block->getLimitShipments())->toBeFalse();
        $template = file_get_contents(
            Mage::getBaseDir('design') . '/adminhtml/default/default/template/enterprise/admingws/permissions/rolesedit/gws.phtml',
        );
        expect($template)->toContain('name="gws_cms_page_attribute_mode"')
            ->and($template)->toContain('name="gws_cms_page_attributes[]"')
            ->and($template)->toContain('name="gws_blog_post_attribute_mode"')
            ->and($template)->toContain('name="gws_blog_category_attribute_mode"')
            ->and($template)->toContain('name="gws_limit_orders"')
            ->and($template)->toContain('name="gws_limit_memos"');

        // The role form request populates all new fields.
        $request = new Mage_Core_Controller_Request_Http();
        $request->setPost([
            'gws_scope_mode' => 'website',
            'gws_websites' => [$scope['website']],
            'gws_store_groups' => [$scope['group']],
            'gws_cms_page_attribute_mode' => 'selected',
            'gws_cms_page_attributes' => [(int) $cmsA->getId()],
            'gws_blog_post_attribute_mode' => 'all',
            'gws_blog_category_attribute_mode' => 'all',
            'gws_limit_orders' => '0',
            'gws_limit_invoices' => '1',
            'gws_limit_shipments' => '0',
            'gws_limit_memos' => '1',
        ]);
        $formRole = Mage::getModel('admin/roles');
        Mage::getSingleton('enterprise_admingws/observer')->prepareRoleSave(new Maho\Event\Observer([
            'event' => new Maho\Event(['object' => $formRole, 'request' => $request]),
        ]));
        expect($formRole->getData('gws_cms_page_attribute_mode'))->toBe('selected')
            ->and($formRole->getData('gws_cms_page_attributes'))->toBe([(int) $cmsA->getId()])
            ->and($formRole->getData('gws_limit_orders'))->toBe(0)
            ->and($formRole->getData('gws_limit_invoices'))->toBe(1)
            ->and($formRole->getData('gws_limit_shipments'))->toBe(0);
        Mage::unregister('current_role');
    } finally {
        Mage::unregister('current_role');
        adminGwsAccessTestAllowAll();
        foreach (array_reverse($cleanup) as [$type, $id]) {
            try {
                if ($type === 'role') {
                    $r = Mage::getModel('admin/roles')->load($id);
                    if ($r->getId()) {
                        $r->delete();
                    }
                }
            } catch (Throwable) {
            }
        }
        foreach (array_filter([$cmsA, $cmsB, $postA, $catA]) as $attribute) {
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

it('filters CMS page and blog custom attributes and preserves hidden values on save', function () {
    $suffix = bin2hex(random_bytes(4));
    $cmsACode = 'admingws_access_cms_allow_' . $suffix;
    $cmsBCode = 'admingws_access_cms_deny_' . $suffix;
    $postACode = 'admingws_access_post_allow_' . $suffix;
    $postBCode = 'admingws_access_post_deny_' . $suffix;
    $catACode = 'admingws_access_cat_allow_' . $suffix;
    $catBCode = 'admingws_access_cat_deny_' . $suffix;
    $page = null;
    $post = null;
    $category = null;
    $cmsA = $cmsB = $postA = $postB = $catA = $catB = null;
    $cleanupRecords = [];

    try {
        adminGwsAccessTestAllowAll();
        $cmsA = adminGwsAccessTestCreateCmsAttribute($cmsACode);
        $cmsB = adminGwsAccessTestCreateCmsAttribute($cmsBCode);
        $postA = adminGwsAccessTestCreateBlogAttribute(Maho_Blog_Model_Post::ENTITY, $postACode);
        $postB = adminGwsAccessTestCreateBlogAttribute(Maho_Blog_Model_Post::ENTITY, $postBCode);
        $catA = adminGwsAccessTestCreateBlogAttribute(Maho_Blog_Model_Category::ENTITY, $catACode);
        $catB = adminGwsAccessTestCreateBlogAttribute(Maho_Blog_Model_Category::ENTITY, $catBCode);

        $page = Mage::getModel('cms/page')->setData([
            'identifier' => 'admingws-access-page-' . $suffix,
            'title' => 'AdminGws Access Page',
            'content' => '<p>AdminGws Access</p>',
            'stores' => [0],
            'is_active' => 1,
            $cmsACode => 'cms-allowed-original',
            $cmsBCode => 'cms-hidden-original',
        ]);
        $page->save();
        $cleanupRecords[] = ['page', (int) $page->getId()];

        $category = Mage::getModel('blog/category')->setData([
            'name' => 'AdminGws Access Category ' . $suffix,
            'is_active' => 1,
            'stores' => [0],
            $catACode => 'cat-allowed-original',
            $catBCode => 'cat-hidden-original',
        ]);
        $category->save();
        $cleanupRecords[] = ['blog_category', (int) $category->getId()];

        $post = Mage::getModel('blog/post')->setData([
            'title' => 'AdminGws Access Post ' . $suffix,
            'url_key' => 'admingws-access-post-' . $suffix,
            'content' => '<p>AdminGws Access</p>',
            'is_active' => 1,
            'stores' => [0],
            $postACode => 'post-allowed-original',
            $postBCode => 'post-hidden-original',
        ]);
        $post->save();
        $cleanupRecords[] = ['blog_post', (int) $post->getId()];

        adminGwsAccessTestActivateRole([
            'gws_is_all' => 1,
            'gws_cms_page_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_cms_page_attributes' => [(int) $cmsA->getId()],
            'gws_blog_post_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_blog_post_attributes' => [(int) $postA->getId()],
            'gws_blog_category_attribute_mode' => Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED,
            'gws_blog_category_attributes' => [(int) $catA->getId()],
        ]);

        $config = Mage::getSingleton('eav/config');
        $cmsCodes = array_map(
            static fn($attribute) => (string) $attribute->getAttributeCode(),
            $config->getAttributes(Mage_Cms_Model_Page::ENTITY),
        );
        expect($cmsCodes)->toContain($cmsACode)->not->toContain($cmsBCode);
        expect($config->getAttribute(Mage_Cms_Model_Page::ENTITY, $cmsACode)->getId())->toBe((int) $cmsA->getId())
            ->and($config->getAttribute(Mage_Cms_Model_Page::ENTITY, $cmsBCode)->getId())->toBeFalsy();

        $postCodes = $config->getEntityAttributeCodes(Maho_Blog_Model_Post::ENTITY);
        expect($postCodes)->toContain($postACode)->not->toContain($postBCode);
        $catCodes = $config->getEntityAttributeCodes(Maho_Blog_Model_Category::ENTITY);
        expect($catCodes)->toContain($catACode)->not->toContain($catBCode);

        $loadedPage = Mage::getModel('cms/page')->load((int) $page->getId());
        expect(array_keys(Mage::getResourceSingleton('cms/page')->getCustomAttributes()))
            ->toContain($cmsACode)->not->toContain($cmsBCode);
        $loadedPost = Mage::getModel('blog/post')->load((int) $post->getId());
        $loadedCategory = Mage::getModel('blog/category')->load((int) $category->getId());
        expect(array_keys($loadedPost->getAttributes()))->toContain($postACode)->not->toContain($postBCode)
            ->and(array_keys($loadedCategory->getAttributes()))->toContain($catACode)->not->toContain($catBCode)
            ->and($loadedPost->getData($postACode))->toBe('post-allowed-original')
            ->and($loadedPost->getData($postBCode))->toBeNull()
            ->and($loadedCategory->getData($catACode))->toBe('cat-allowed-original')
            ->and($loadedCategory->getData($catBCode))->toBeNull();

        // Save under the restricted role updates allowed fields and preserves hidden values.
        $loadedPage->setData($cmsACode, 'cms-allowed-updated')
            ->setData($cmsBCode, 'cms-hidden-overwrite')
            ->save();
        $loadedPost->setData($postACode, 'post-allowed-updated')
            ->setData($postBCode, 'post-hidden-overwrite')
            ->save();
        $loadedCategory->setData($catACode, 'cat-allowed-updated')
            ->setData($catBCode, 'cat-hidden-overwrite')
            ->save();

        // New records ignore hidden custom attribute values posted by the request.
        $newPage = Mage::getModel('cms/page')->setData([
            'identifier' => 'admingws-access-new-page-' . $suffix,
            'title' => 'AdminGws Access New Page',
            'content' => '<p>New</p>',
            'stores' => [0],
            'is_active' => 1,
            $cmsACode => 'new-allowed',
            $cmsBCode => 'new-hidden',
        ]);
        $newPage->save();
        $cleanupRecords[] = ['page', (int) $newPage->getId()];
        $newPost = Mage::getModel('blog/post')->setData([
            'title' => 'AdminGws Access New Post ' . $suffix,
            'url_key' => 'admingws-access-new-post-' . $suffix,
            'content' => '<p>New</p>',
            'is_active' => 1,
            'stores' => [0],
            $postACode => 'new-allowed',
            $postBCode => 'new-hidden',
        ]);
        $newPost->save();
        $cleanupRecords[] = ['blog_post', (int) $newPost->getId()];

        adminGwsAccessTestAllowAll();
        $config->clear();
        expect((string) Mage::getModel('cms/page')->load((int) $page->getId())->getData($cmsACode))
            ->toBe('cms-allowed-updated')
            ->and((string) Mage::getModel('cms/page')->load((int) $page->getId())->getData($cmsBCode))
            ->toBe('cms-hidden-original')
            ->and((string) Mage::getModel('blog/post')->load((int) $post->getId())->getData($postACode))
            ->toBe('post-allowed-updated')
            ->and((string) Mage::getModel('blog/post')->load((int) $post->getId())->getData($postBCode))
            ->toBe('post-hidden-original')
            ->and((string) Mage::getModel('blog/category')->load((int) $category->getId())->getData($catACode))
            ->toBe('cat-allowed-updated')
            ->and((string) Mage::getModel('blog/category')->load((int) $category->getId())->getData($catBCode))
            ->toBe('cat-hidden-original')
            ->and((string) Mage::getModel('cms/page')->load((int) $newPage->getId())->getData($cmsACode))
            ->toBe('new-allowed')
            ->and(Mage::getModel('cms/page')->load((int) $newPage->getId())->getData($cmsBCode))
            ->toBeNull()
            ->and((string) Mage::getModel('blog/post')->load((int) $newPost->getId())->getData($postACode))
            ->toBe('new-allowed')
            ->and(Mage::getModel('blog/post')->load((int) $newPost->getId())->getData($postBCode))
            ->toBeNull();
    } finally {
        adminGwsAccessTestAllowAll();
        foreach (array_reverse($cleanupRecords) as [$type, $id]) {
            try {
                $model = match ($type) {
                    'page' => Mage::getModel('cms/page')->load($id),
                    'blog_post' => Mage::getModel('blog/post')->load($id),
                    'blog_category' => Mage::getModel('blog/category')->load($id),
                    default => null,
                };
                if ($model && $model->getId()) {
                    $model->delete();
                }
            } catch (Throwable) {
            }
        }
        foreach (array_filter([$cmsA, $cmsB, $postA, $postB, $catA, $catB]) as $attribute) {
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

it('respects independent sales access switches for collections, controllers and model saves', function () {
    $scope = $this->gwsScope;
    $resource = Mage::getSingleton('core/resource');

    $role = adminGwsAccessTestActivateWebsiteRole($scope, [
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['otherStoreInWebsite']],
        'gws_limit_orders' => 1,
        'gws_limit_invoices' => 1,
        'gws_limit_shipments' => 1,
        'gws_limit_memos' => 1,
    ]);

    foreach ([
        'sales/order_grid_collection',
        'sales/order_invoice_grid_collection',
        'sales/order_shipment_grid_collection',
        'sales/order_creditmemo_grid_collection',
    ] as $collectionAlias) {
        $collection = Mage::getResourceModel($collectionAlias);
        $collection->addFieldToFilter('store_id', $scope['disallowedStore']);
        $collection->load();
        expect($collection->count())->toBe(0);
    }

    $controllers = Mage::getSingleton('enterprise_admingws/controllers');
    $request = Mage::app()->getRequest();
    $request->setRouteName('adminhtml')->setControllerName('sales_order')->setActionName('view');
    $request->setParam('order_id', $scope['orderInDisallowedStore']);
    expect($controllers->validateSalesOrderViewAction(new Mage_Adminhtml_Sales_OrderController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeFalse();
    $request->setParam('invoice_id', $scope['invoiceInDisallowedStore']);
    expect($controllers->validateSalesOrderInvoiceViewAction(new Mage_Adminhtml_Sales_Order_InvoiceController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeFalse();
    $request->setParam('shipment_id', $scope['shipmentInDisallowedStore']);
    expect($controllers->validateSalesOrderShipmentViewAction(new Mage_Adminhtml_Sales_Order_ShipmentController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeFalse();
    $request->setParam('creditmemo_id', $scope['creditmemoInDisallowedStore']);
    expect($controllers->validateSalesOrderCreditmemoViewAction(new Mage_Adminhtml_Sales_Order_CreditmemoController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeFalse();

    $order = Mage::getModel('sales/order')->load($scope['orderInDisallowedStore']);
    expect($order->getId())->toBeGreaterThan(0);
    expect(fn() => (new Enterprise_AdminGws_Model_Models(['role' => $role]))->salesOrderBeforeSave($order))
        ->toThrow(Mage_Core_Exception::class);

    adminGwsAccessTestActivateWebsiteRole($scope, [
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['otherStoreInWebsite']],
        'gws_limit_orders' => 0,
        'gws_limit_invoices' => 0,
        'gws_limit_shipments' => 0,
        'gws_limit_memos' => 0,
    ]);

    foreach ([
        'sales/order_grid_collection',
        'sales/order_invoice_grid_collection',
        'sales/order_shipment_grid_collection',
        'sales/order_creditmemo_grid_collection',
    ] as $collectionAlias) {
        $collection = Mage::getResourceModel($collectionAlias);
        $collection->addFieldToFilter('store_id', $scope['disallowedStore']);
        $collection->load();
        expect($collection->count())->toBeGreaterThan(0);
    }

    $request->setParam('order_id', $scope['orderInDisallowedStore']);
    expect($controllers->validateSalesOrderViewAction(new Mage_Adminhtml_Sales_OrderController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeTrue();
    $request->setParam('invoice_id', $scope['invoiceInDisallowedStore']);
    expect($controllers->validateSalesOrderInvoiceViewAction(new Mage_Adminhtml_Sales_Order_InvoiceController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeTrue();
    $request->setParam('shipment_id', $scope['shipmentInDisallowedStore']);
    expect($controllers->validateSalesOrderShipmentViewAction(new Mage_Adminhtml_Sales_Order_ShipmentController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeTrue();
    $request->setParam('creditmemo_id', $scope['creditmemoInDisallowedStore']);
    expect($controllers->validateSalesOrderCreditmemoViewAction(new Mage_Adminhtml_Sales_Order_CreditmemoController(new Mage_Core_Controller_Request_Http(), new Mage_Core_Controller_Response_Http())))->toBeTrue();

    // Saving an order from a disallowed store is allowed when the order limit is off.
    (new Enterprise_AdminGws_Model_Models(['role' => Mage::getSingleton('enterprise_admingws/role')]))
        ->salesOrderBeforeSave($order);

    // Entity save checks follow their own switches as well.
    $invoice = Mage::getModel('sales/order_invoice')->load($scope['invoiceInDisallowedStore']);
    $shipment = Mage::getModel('sales/order_shipment')->load($scope['shipmentInDisallowedStore']);
    $creditmemo = Mage::getModel('sales/order_creditmemo')->load($scope['creditmemoInDisallowedStore']);
    $models = new Enterprise_AdminGws_Model_Models(['role' => Mage::getSingleton('enterprise_admingws/role')]);
    $models->salesOrderEntitySaveBefore($invoice);
    $models->salesOrderEntitySaveBefore($shipment);
    $models->salesOrderEntitySaveBefore($creditmemo);

    adminGwsAccessTestActivateWebsiteRole($scope, [
        'gws_store_groups' => [$scope['group']],
        'gws_stores' => [$scope['store'], $scope['otherStoreInWebsite']],
        'gws_limit_orders' => 1,
        'gws_limit_invoices' => 1,
        'gws_limit_shipments' => 1,
        'gws_limit_memos' => 1,
    ]);
    $models = new Enterprise_AdminGws_Model_Models(['role' => Mage::getSingleton('enterprise_admingws/role')]);
    expect(fn() => $models->salesOrderEntitySaveBefore($invoice))->toThrow(Mage_Core_Exception::class)
        ->and(fn() => $models->salesOrderEntitySaveBefore($shipment))->toThrow(Mage_Core_Exception::class)
        ->and(fn() => $models->salesOrderEntitySaveBefore($creditmemo))->toThrow(Mage_Core_Exception::class);
});
