<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

/**
 * @return array{allowedWebsite: int, disallowedWebsite: int, allowedGroup: int, allowedStore: int, disallowedStore: int, allowedStores: list<int>}
 */
function adminGwsTestScope(): array
{
    $websites = [];
    foreach (Mage::app()->getWebsites(true) as $websiteId => $website) {
        if ((int) $websiteId > 0) {
            $websites[(int) $websiteId] = $website;
        }
    }
    $websiteIds = array_keys($websites);
    if (count($websiteIds) < 2) {
        throw new RuntimeException('AdminGws integration tests need at least two websites in the sample data.');
    }
    $allowedWebsiteId = $websiteIds[0];
    $disallowedWebsiteId = $websiteIds[1];

    $allowedGroupId = 0;
    foreach (Mage::app()->getGroups(true) as $groupId => $group) {
        if ((int) $group->getWebsiteId() === $allowedWebsiteId) {
            $allowedGroupId = (int) $groupId;
            break;
        }
    }

    $allowedStoreIds = [];
    $disallowedStoreId = 0;
    foreach (Mage::app()->getStores(true) as $storeId => $store) {
        if ((int) $store->getWebsiteId() === $allowedWebsiteId) {
            $allowedStoreIds[] = (int) $storeId;
        } elseif ((int) $store->getWebsiteId() === $disallowedWebsiteId && $disallowedStoreId === 0) {
            $disallowedStoreId = (int) $storeId;
        }
    }

    return [
        'allowedWebsite' => $allowedWebsiteId,
        'disallowedWebsite' => $disallowedWebsiteId,
        'allowedGroup' => $allowedGroupId,
        'allowedStore' => $allowedStoreIds[0],
        'disallowedStore' => $disallowedStoreId,
        'allowedStores' => $allowedStoreIds,
    ];
}

/**
 * @param array<string, mixed> $data
 */
function adminGwsTestActivateRole(array $data): Enterprise_AdminGws_Model_Role
{
    $adminRole = new Mage_Admin_Model_Roles();
    $adminRole->setData($data);
    $role = Mage::getSingleton('enterprise_admingws/role');
    $role->setAdminRole($adminRole);
    return $role;
}

function adminGwsTestAllowAll(): void
{
    $adminRole = new Mage_Admin_Model_Roles();
    $adminRole->setData(['gws_is_all' => 1]);
    Mage::getSingleton('enterprise_admingws/role')->setAdminRole($adminRole);
}

/**
 * @param array{mixed, int}[] $cleanup
 */
function adminGwsTestCleanup(array $cleanup): void
{
    adminGwsTestAllowAll();
    Mage::unregister('cms_page');
    Mage::unregister('cms_block');
    Mage::unregister('blog_post');
    Mage::unregister('current_customer_segment');
    Mage::unregister('current_giftcard');

    foreach ($cleanup as [$type, $id]) {
        try {
            $model = match ($type) {
                'giftcard' => Mage::getModel('giftcard/giftcard')->load($id),
                'segment' => Mage::getModel('customersegmentation/segment')->load($id),
                'page' => Mage::getModel('cms/page')->load($id),
                'version' => Mage::getModel('contentversion/version')->load($id),
                default => null,
            };
            if ($model && $model->getId()) {
                $model->delete();
            }
        } catch (Throwable) {
            // A failed assertion should not hide the original failure behind cleanup noise.
        }
    }
}

function adminGwsTestController(string $controllerName, string $actionName, array $params = []): Mage_Core_Controller_Varien_Action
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

beforeEach(function () {
    Mage::app()->loadAreaPart(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage_Core_Model_App_Area::PART_EVENTS);
    Mage::app()->setCurrentStore(Mage_Core_Model_App::ADMIN_STORE_ID);
    $this->gwsScope = adminGwsTestScope();
    $this->gwsSuffix = bin2hex(random_bytes(4));
});

it('wires Maho module callbacks into AdminGws configuration', function () {
    $observer = new Enterprise_AdminGws_Model_Observer();

    expect($observer->_pickCallback('collection_load_before', new Maho_Giftcard_Model_Resource_Giftcard_Collection()))
        ->toBe('limitGiftCards')
        ->and($observer->_pickCallback('collection_load_before', new Maho_Giftcard_Model_Resource_History_Collection()))
        ->toBe('limitGiftCardHistory')
        ->and($observer->_pickCallback('collection_load_before', new Maho_CustomerSegmentation_Model_Resource_Segment_Collection()))
        ->toBe('limitRuleEntityCollection')
        ->and($observer->_pickCallback('model_save_before', new Maho_Giftcard_Model_Giftcard()))
        ->toBe('giftCardSaveBefore')
        ->and($observer->_pickCallback('model_delete_before', new Maho_Giftcard_Model_Giftcard()))
        ->toBe('giftCardDeleteBefore')
        ->and($observer->_pickCallback('model_load_after', new Maho_Giftcard_Model_Giftcard()))
        ->toBe('giftCardLoadAfter')
        ->and($observer->_pickCallback('model_save_before', new Maho_CustomerSegmentation_Model_Segment()))
        ->toBe('customerSegmentSaveBefore')
        ->and($observer->_pickCallback('model_delete_before', new Maho_CustomerSegmentation_Model_Segment()))
        ->toBe('customerSegmentDeleteBefore')
        ->and($observer->_pickCallback('model_load_after', new Maho_CustomerSegmentation_Model_Segment()))
        ->toBe('customerSegmentLoadAfter')
        ->and($observer->_pickCallback('block_html_before', new Maho_Giftcard_Block_Adminhtml_Giftcard()))
        ->toBe('removeGiftCardAccountAddButton')
        ->and($observer->_pickCallback('block_html_before', new Maho_Giftcard_Block_Adminhtml_Giftcard_Edit()))
        ->toBe('removeGiftCardAccountControlButtons')
        ->and($observer->_pickCallback('block_html_before', new Maho_CustomerSegmentation_Block_Adminhtml_Segment()))
        ->toBe('removeRuleEntityGridButtons')
        ->and($observer->_pickCallback('block_html_before', new Maho_CustomerSegmentation_Block_Adminhtml_Segment_Edit()))
        ->toBe('removeRuleEntityEditButtons')
        ->and($observer->_pickCallback('block_html_before', new Maho_ContentVersion_Block_Adminhtml_Version_Grid()))
        ->toBe('removeContentVersionRestoreAction');

    $config = Mage::getConfig();
    expect((string) $config->getNode('adminhtml/enterprise/admingws/controller_predispatch/adminhtml__giftcard__'))
        ->toBe('validateGiftCard')
        ->and((string) $config->getNode('adminhtml/enterprise/admingws/controller_predispatch/adminhtml__customersegmentation_index__'))
        ->toBe('validateCustomerSegmentationAction')
        ->and((string) $config->getNode('adminhtml/enterprise/admingws/controller_predispatch/adminhtml__contentversion__'))
        ->toBe('validateContentVersionAction');
});

it('scopes Maho gift cards and their history to allowed websites', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        $allowedCard = Mage::getModel('giftcard/giftcard')
            ->setWebsiteIds([$scope['allowedWebsite']])
            ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
            ->setBalance(25)
            ->setExpiresAt(null);
        $allowedCard->save();
        $cleanup[] = ['giftcard', (int) $allowedCard->getId()];

        $disallowedCard = Mage::getModel('giftcard/giftcard')
            ->setWebsiteIds([$scope['disallowedWebsite']])
            ->setStatus(Maho_Giftcard_Model_Giftcard::STATUS_ACTIVE)
            ->setBalance(30)
            ->setExpiresAt(null);
        $disallowedCard->save();
        $cleanup[] = ['giftcard', (int) $disallowedCard->getId()];

        $loadedDisallowedForSave = Mage::getModel('giftcard/giftcard')->load((int) $disallowedCard->getId());
        $loadedDisallowedForDelete = Mage::getModel('giftcard/giftcard')->load((int) $disallowedCard->getId());

        $role = adminGwsTestActivateRole([
            'gws_is_all' => 0,
            'gws_websites' => [$scope['allowedWebsite']],
            'gws_store_groups' => [$scope['allowedGroup']],
            'gws_stores' => $scope['allowedStores'],
            'gws_relevant_websites' => [$scope['allowedWebsite']],
        ]);
        expect($role->getIsAll())->toBeFalse();

        $collectionIds = [];
        foreach (Mage::getResourceModel('giftcard/giftcard_collection') as $card) {
            $collectionIds[] = (int) $card->getId();
        }
        expect($collectionIds)->toContain((int) $allowedCard->getId())
            ->not->toContain((int) $disallowedCard->getId());

        $historyCardIds = [];
        foreach (Mage::getResourceModel('giftcard/history_collection') as $history) {
            $historyCardIds[] = (int) $history->getGiftcardId();
        }
        expect($historyCardIds)->toContain((int) $allowedCard->getId())
            ->not->toContain((int) $disallowedCard->getId());

        expect(fn() => Mage::getModel('giftcard/giftcard')->load((int) $disallowedCard->getId()))
            ->toThrow(Enterprise_AdminGws_Controller_Exception::class);

        $loadedAllowed = Mage::getModel('giftcard/giftcard')->load((int) $allowedCard->getId());
        $loadedAllowed->setData('recipient_email', 'gws-' . $suffix . '@example.com')->save();
        expect($loadedAllowed->getData('recipient_email'))->toBe('gws-' . $suffix . '@example.com');

        expect(fn() => $loadedAllowed->setWebsiteIds([$scope['allowedWebsite'], $scope['disallowedWebsite']])->save())
            ->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedDisallowedForSave->setData('recipient_email', 'blocked@example.com')->save())
            ->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedDisallowedForDelete->delete())
            ->toThrow(Mage_Core_Exception::class);
    } finally {
        adminGwsTestCleanup($cleanup);
    }
});

it('scopes Maho customer segments, sequences and nested website form data', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        $allowedSegment = Mage::getModel('customersegmentation/segment')
            ->setName('GWS allowed ' . $suffix)
            ->setWebsiteIds([$scope['allowedWebsite']])
            ->setIsActive(true);
        $allowedSegment->save();
        $cleanup[] = ['segment', (int) $allowedSegment->getId()];

        $disallowedSegment = Mage::getModel('customersegmentation/segment')
            ->setName('GWS disallowed ' . $suffix)
            ->setWebsiteIds([$scope['disallowedWebsite']])
            ->setIsActive(true);
        $disallowedSegment->save();
        $cleanup[] = ['segment', (int) $disallowedSegment->getId()];

        $role = adminGwsTestActivateRole([
            'gws_is_all' => 0,
            'gws_websites' => [$scope['allowedWebsite']],
            'gws_store_groups' => [$scope['allowedGroup']],
            'gws_stores' => $scope['allowedStores'],
            'gws_relevant_websites' => [$scope['allowedWebsite']],
        ]);
        expect($role->getIsAll())->toBeFalse();

        $collectionIds = [];
        foreach (Mage::getResourceModel('customersegmentation/segment_collection') as $segment) {
            $collectionIds[] = (int) $segment->getId();
        }
        expect($collectionIds)->toContain((int) $allowedSegment->getId())
            ->not->toContain((int) $disallowedSegment->getId());

        $loadedAllowed = Mage::getModel('customersegmentation/segment')->load((int) $allowedSegment->getId());
        $loadedAllowed->setName('GWS allowed renamed ' . $suffix)->save();
        expect($loadedAllowed->getName())->toBe('GWS allowed renamed ' . $suffix);

        expect(fn() => $loadedAllowed->setWebsiteIds([$scope['allowedWebsite'], $scope['disallowedWebsite']])->save())
            ->toThrow(Mage_Core_Exception::class);

        $loadedDisallowed = Mage::getModel('customersegmentation/segment')->load((int) $disallowedSegment->getId());
        expect($loadedDisallowed->isDeleteable())->toBeFalse();
        expect(fn() => $loadedDisallowed->setName('GWS disallowed renamed ' . $suffix)->save())
            ->toThrow(Mage_Core_Exception::class);
        expect(fn() => $loadedDisallowed->delete())->toThrow(Mage_Core_Exception::class);

        expect(function () use ($suffix, $scope): void {
            Mage::getModel('customersegmentation/segment')
                ->setName('GWS new disallowed ' . $suffix)
                ->setWebsiteIds([$scope['disallowedWebsite']])
                ->setIsActive(true)
                ->save();
        })->toThrow(Mage_Core_Exception::class);

        $newAllowed = Mage::getModel('customersegmentation/segment')
            ->setName('GWS new allowed ' . $suffix)
            ->setWebsiteIds([$scope['allowedWebsite']])
            ->setIsActive(true);
        $newAllowed->save();
        $cleanup[] = ['segment', (int) $newAllowed->getId()];

        $controllers = new Enterprise_AdminGws_Model_Controllers();
        $request = Mage::app()->getRequest();

        $controller = adminGwsTestController('customersegmentation_index', 'edit', ['id' => (int) $allowedSegment->getId()]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('edit');

        $controller = adminGwsTestController('customersegmentation_index', 'edit', ['id' => (int) $disallowedSegment->getId()]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $controller = adminGwsTestController('customersegmentation_index', 'save', [
            'id' => (int) $allowedSegment->getId(),
            'segment' => ['website_ids' => [$scope['allowedWebsite']]],
        ]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('save');

        $controller = adminGwsTestController('customersegmentation_index', 'save', [
            'id' => (int) $allowedSegment->getId(),
            'segment' => ['website_ids' => [$scope['allowedWebsite'], $scope['disallowedWebsite']]],
        ]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $controller = adminGwsTestController('customersegmentation_index', 'save', [
            'segment' => ['website_ids' => [$scope['disallowedWebsite']]],
        ]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeFalse();

        $controller = adminGwsTestController('customersegmentation_index', 'save', [
            'segment' => ['website_ids' => [$scope['allowedWebsite']]],
        ]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeTrue();

        $controller = adminGwsTestController('customersegmentation_index', 'delete', ['id' => (int) $disallowedSegment->getId()]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeFalse();

        $controller = adminGwsTestController('customersegmentation_index', 'refresh', ['id' => (int) $disallowedSegment->getId()]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeFalse();

        $controller = adminGwsTestController('customersegmentation_index', 'newSequence', ['segment_id' => (int) $disallowedSegment->getId()]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeFalse();

        $controller = adminGwsTestController('customersegmentation_index', 'newSequence', ['segment_id' => (int) $allowedSegment->getId()]);
        expect($controllers->validateCustomerSegmentationAction($controller))->toBeTrue();
    } finally {
        adminGwsTestCleanup($cleanup);
    }
});

it('scopes Maho content versions to the stores of their target entity', function () {
    $scope = $this->gwsScope;
    $suffix = $this->gwsSuffix;
    $cleanup = [];

    try {
        $allowedPage = Mage::getModel('cms/page')->setData([
            'identifier' => 'gws-allowed-' . $suffix,
            'title' => 'GWS allowed ' . $suffix,
            'content' => '<p>allowed</p>',
            'is_active' => 1,
            'stores' => [$scope['allowedStore']],
            'root_template' => 'one_column',
        ]);
        $allowedPage->save();
        $cleanup[] = ['page', (int) $allowedPage->getId()];

        $disallowedPage = Mage::getModel('cms/page')->setData([
            'identifier' => 'gws-disallowed-' . $suffix,
            'title' => 'GWS disallowed ' . $suffix,
            'content' => '<p>disallowed</p>',
            'is_active' => 1,
            'stores' => [$scope['disallowedStore']],
            'root_template' => 'one_column',
        ]);
        $disallowedPage->save();
        $cleanup[] = ['page', (int) $disallowedPage->getId()];

        $allowedVersion = Mage::getModel('contentversion/version')->setData([
            'entity_type' => 'cms_page',
            'entity_id' => (int) $allowedPage->getId(),
            'version_number' => 1,
            'content_data' => '{}',
            'editor' => 'gws test',
        ]);
        $allowedVersion->save();
        $cleanup[] = ['version', (int) $allowedVersion->getId()];

        $disallowedVersion = Mage::getModel('contentversion/version')->setData([
            'entity_type' => 'cms_page',
            'entity_id' => (int) $disallowedPage->getId(),
            'version_number' => 1,
            'content_data' => '{}',
            'editor' => 'gws test',
        ]);
        $disallowedVersion->save();
        $cleanup[] = ['version', (int) $disallowedVersion->getId()];

        $adminRole = new Mage_Admin_Model_Roles();
        $adminRole->setData([
            'gws_is_all' => 0,
            'gws_websites' => [$scope['allowedWebsite']],
            'gws_store_groups' => [$scope['allowedGroup']],
            'gws_stores' => $scope['allowedStores'],
            'gws_relevant_websites' => [$scope['allowedWebsite']],
        ]);
        $role = Mage::getSingleton('enterprise_admingws/role');
        $role->setAdminRole($adminRole);
        expect($role->getIsAll())->toBeFalse();

        $helper = Mage::helper('enterprise_admingws');
        expect($helper)->toBeInstanceOf(Enterprise_AdminGws_Helper_Data::class)
            ->and($helper->getContentVersionEntityStoreIds('cms_page', (int) $allowedPage->getId()))
            ->toBe([$scope['allowedStore']])
            ->and($helper->getContentVersionEntityStoreIds('cms_page', (int) $disallowedPage->getId()))
            ->toBe([$scope['disallowedStore']]);

        $controllers = new Enterprise_AdminGws_Model_Controllers();
        $request = Mage::app()->getRequest();

        $controller = adminGwsTestController('contentversion', 'restore', ['version_id' => (int) $allowedVersion->getId()]);
        expect($controllers->validateContentVersionAction($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('restore');

        $controller = adminGwsTestController('contentversion', 'restore', ['version_id' => (int) $disallowedVersion->getId()]);
        expect($controllers->validateContentVersionAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $controller = adminGwsTestController('contentversion', 'preview', ['version_id' => (int) $allowedVersion->getId()]);
        expect($controllers->validateContentVersionAction($controller))->toBeTrue()
            ->and($request->getActionName())->toBe('preview');

        $controller = adminGwsTestController('contentversion', 'preview', ['version_id' => (int) $disallowedVersion->getId()]);
        expect($controllers->validateContentVersionAction($controller))->toBeFalse()
            ->and($request->getActionName())->toBe('denied');

        $blocks = new Enterprise_AdminGws_Model_Blocks(['role' => $role]);

        $grid = Mage::app()->getLayout()->createBlock('contentversion/adminhtml_version_grid');
        expect($grid)->toBeInstanceOf(Maho_ContentVersion_Block_Adminhtml_Version_Grid::class);
        $prepare = new ReflectionMethod($grid, '_prepareColumns');
        $prepare->setAccessible(true);
        $prepare->invoke($grid);
        expect($grid->getColumn('action'))->not->toBeFalse();

        Mage::register('cms_page', $allowedPage);
        $blocks->removeContentVersionRestoreAction(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $grid])],
        ));
        expect($grid->getColumn('action'))->not->toBeFalse();

        $disallowedGrid = Mage::app()->getLayout()->createBlock('contentversion/adminhtml_version_grid');
        $prepare->invoke($disallowedGrid);
        Mage::unregister('cms_page');
        Mage::register('cms_page', $disallowedPage);
        $blocks->removeContentVersionRestoreAction(new Maho\Event\Observer(
            ['event' => new Maho\Event(['block' => $disallowedGrid])],
        ));
        expect($disallowedGrid->getColumn('action'))->toBeFalse();
    } finally {
        adminGwsTestCleanup($cleanup);
    }
});

it('blocks new gift cards and opens existing cards read-only for store-level roles', function () {
    $scope = $this->gwsScope;
    $role = adminGwsTestActivateRole([
        'gws_is_all' => 0,
        'gws_websites' => [],
        'gws_store_groups' => [$scope['allowedGroup']],
        'gws_stores' => $scope['allowedStores'],
        'gws_relevant_websites' => [$scope['allowedWebsite']],
    ]);
    expect($role->getIsStoreLevel())->toBeTrue();

    $controllers = new Enterprise_AdminGws_Model_Controllers();
    $request = Mage::app()->getRequest();

    $controller = adminGwsTestController('giftcard', 'new');
    $controllers->validateGiftCard($controller);
    expect($request->getActionName())->toBe('denied');

    $controller = adminGwsTestController('giftcard', 'edit', ['id' => 123]);
    $controllers->validateGiftCard($controller);
    expect($request->getActionName())->toBe('edit');
});
