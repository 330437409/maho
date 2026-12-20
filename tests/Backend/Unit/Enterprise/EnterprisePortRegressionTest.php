<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

it('returns null for empty reward actions instead of throwing', function () {
    $reward = new Enterprise_Reward_Model_Reward();

    expect($reward->getActionInstance(null))->toBeNull()
        ->and($reward->getActionInstance(''))->toBeNull()
        ->and($reward->getActionInstance(999999))->toBeNull();
});

it('resolves dynamic block metadata when a block getType() returns an object', function () {
    $block = new class extends Mage_Core_Block_Abstract {
        public function getType(): Maho\DataObject
        {
            return new Maho\DataObject();
        }
    };
    $block->setNameInLayout('enterprise.regression.test.block');
    $block->setData('type', 'core/text');

    $metadata = new Enterprise_PageCache_Model_Dynamic_Block_Metadata();

    expect($metadata->get($block)['type'])->toBe('core/text');
});

it('allows the RMA email template variable method and layout handle', function () {
    $config = Mage::getConfig();

    expect($config->getNode('global/template/variable_methods/enterprise_rma_getcreatedatformated'))
        ->not->toBeFalse()
        ->and((string) $config->getNode('global/template/variable_methods/enterprise_rma_getcreatedatformated/method'))
        ->toBe('getCreatedAtFormated')
        ->and($config->getNode('global/template/email_layout_handles/enterprise_rma_email_rma_items'))
        ->not->toBeFalse();
});

it('updates every history row when consuming available reward points', function () {
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    $table = $resource->getTableName('enterprise_reward/reward_history');
    $rewardTable = $resource->getTableName('enterprise_reward/reward');
    $customerTable = $resource->getTableName('customer/entity');
    $write->beginTransaction();
    try {
        $customerId = (int) $write->fetchOne(
            $write->select()->from($customerTable, ['entity_id'])->limit(1),
        );
        if ($customerId <= 0) {
            $this->markTestSkipped('No customer available for reward history fixture');
        }
        $write->insert($rewardTable, [
            'customer_id' => $customerId,
            'website_id' => 1,
            'points_balance' => 0,
            'website_currency_code' => 'USD',
        ]);
        $rewardId = (int) $write->lastInsertId($rewardTable);
        for ($i = 0; $i < 2; $i++) {
            $write->insert($table, [
                'reward_id' => $rewardId,
                'website_id' => 1,
                'action' => 0,
                'points_balance' => 0,
                'points_delta' => 100,
                'points_used' => 0,
                'points_voided' => 0,
                'currency_amount' => 0,
                'currency_delta' => 0,
                'base_currency_code' => 'USD',
                'additional_data' => '[]',
                'created_at' => gmdate('Y-m-d H:i:s'),
                'is_expired' => 0,
                'notification_sent' => 0,
            ]);
        }

        $history = new Enterprise_Reward_Model_Reward_History();
        $history->setData(['reward_id' => $rewardId, 'website_id' => 1]);
        Mage::getResourceModel('enterprise_reward/reward_history')->useAvailablePoints($history, 150);

        $used = $write->fetchCol(
            $write->select()
                ->from($table, ['points_used'])
                ->where('reward_id = ?', $rewardId)
                ->order('history_id'),
        );
        expect(array_map(intval(...), array_values($used)))->toBe([100, 50]);
    } finally {
        $write->rollBack();
    }
});

it('skips incomplete attribute rows when loading EAV configuration from cache', function () {
    $storeId = 999999;
    $cacheId = Mage_Eav_Model_Config::ENTITIES_CACHE_ID . '_' . $storeId;
    $cacheData = [
        '_entityTypes' => [
            1 => [
                'entity_type_id' => 1,
                'entity_type_code' => 'catalog_product',
                'entity_model' => 'catalog/product',
            ],
        ],
        '_entityTypeAttributes' => [
            1 => [
                ['attribute_id' => 101, 'attribute_code' => 'name'],
                ['attribute_id' => 102],
                ['attribute_id' => 103, 'attribute_code' => ''],
            ],
        ],
        '_attributeSetInfo' => [],
    ];
    Mage::app()->saveCache(serialize($cacheData), $cacheId, ['eav']);
    try {
        $config = new Mage_Eav_Model_Config();
        $method = new ReflectionMethod($config, '_loadFromCache');
        $method->setAccessible(true);
        $loaded = $method->invoke($config, $storeId);
        $attributes = Closure::bind(
            function () use ($storeId, $config) {
                return $this->_entityTypeAttributes[$storeId][1];
            },
            $config,
            Mage_Eav_Model_Config::class,
        )();
        $byCode = Closure::bind(
            function () use ($storeId, $config) {
                return $this->_entityTypeAttributeIdByCode[$storeId][1];
            },
            $config,
            Mage_Eav_Model_Config::class,
        )();

        expect($loaded)->toBeTrue()
            ->and(array_keys($attributes))->toBe([101])
            ->and($byCode)->toBe(['name' => 101]);
    } finally {
        Mage::app()->removeCache($cacheId);
    }
});

it('resolves resources for gift registry entity, item and person collections', function (string $collectionClass, string $resourceAlias) {
    $collection = new $collectionClass();

    expect($collection->getResourceModelName())->toBe($resourceAlias)
        ->and((string) $collection->getSelect())->toContain('main_table');
})->with([
    'entity collection' => [
        Enterprise_GiftRegistry_Model_Resource_Entity_Collection::class,
        'enterprise_giftregistry/entity',
    ],
    'item collection' => [
        Enterprise_GiftRegistry_Model_Resource_Item_Collection::class,
        'enterprise_giftregistry/item',
    ],
    'person collection' => [
        Enterprise_GiftRegistry_Model_Resource_Person_Collection::class,
        'enterprise_giftregistry/person',
    ],
]);

it('returns empty collections for null gift registry filters', function (string $collectionClass) {
    foreach ([null, ''] as $emptyId) {
        $collection = new $collectionClass();
        $collection->addRegistryFilter($emptyId);
        expect((string) $collection->getSelect())->toContain('1 = 0');
    }
})->with([
    'item collection' => [Enterprise_GiftRegistry_Model_Resource_Item_Collection::class],
    'person collection' => [Enterprise_GiftRegistry_Model_Resource_Person_Collection::class],
]);

it('caches and reads gift registry country options as arrays', function () {
    $block = new class extends Enterprise_GiftRegistry_Block_Form_Element {
        public function countryOptionsForTest(): array
        {
            return $this->_getCountryOptions();
        }
    };
    $cacheId = 'DIRECTORY_COUNTRY_SELECT_STORE_' . Mage::app()->getStore()->getCode();
    $previous = Mage::app()->loadCache($cacheId);
    $options = [
        ['value' => 'QA', 'label' => 'QA Country'],
    ];
    Mage::app()->saveCache($options, $cacheId, ['config']);
    try {
        expect($block->countryOptionsForTest())->toBe($options);
    } finally {
        if ($previous !== false && $previous !== null) {
            Mage::app()->saveCache($previous, $cacheId, ['config']);
        } else {
            Mage::app()->removeCache($cacheId);
        }
    }
});

it('falls back to the current store when a wishlist item collection has no wishlist', function () {
    $collection = new Mage_Wishlist_Model_Resource_Item_Collection();

    expect($collection->getStoreId())->toBe((int) Mage::app()->getStore()->getId());
});

it('does not copy item gift wrapping data onto the quote', function () {
    $observer = new class extends Enterprise_GiftWrapping_Model_Observer {
        public function saveItemInfoForTest(mixed $entity, array $data): void
        {
            $this->_saveItemInfo($entity, $data);
        }
    };
    $entity = new class extends Maho\DataObject {
        public function getQuote(): never
        {
            throw new RuntimeException('Quote should not be modified while saving item wrapping info');
        }

        public function save(): static
        {
            return $this;
        }
    };

    expect(fn() => $observer->saveItemInfoForTest($entity, []))->not->toThrow(RuntimeException::class);
});

it('keeps an existing form child when preparing a form container layout again', function () {
    $layout = new Mage_Core_Model_Layout();
    $container = new class extends Mage_Adminhtml_Block_Widget_Form_Container {
        public function __construct()
        {
            $this->_blockGroup = 'enterprise_support';
            $this->_controller = 'adminhtml_sysreport';
            $this->_mode = 'view';
            parent::__construct();
        }

        public function prepareLayoutForTest(): void
        {
            $this->_prepareLayout();
        }
    };
    $container->setLayout($layout);

    $marker = new Mage_Core_Block_Text();
    $marker->setText('marker');
    $container->setChild('form', $marker);
    $container->prepareLayoutForTest();

    expect($container->getChild('form'))->toBe($marker);
});

it('serializes page cache dashboard shadow tabs as JSON', function () {
    $tabs = new Enterprise_PageCache_Block_Adminhtml_Dashboard_Tabs();
    $tabs->addTab('one', new Maho\DataObject([
        'label' => 'One',
        'shadow_tabs' => ['page_cache_tabs_two'],
    ]));

    $decoded = json_decode($tabs->getAllShadowTabsJson(), true, 512, JSON_THROW_ON_ERROR);

    expect($decoded)->toBe(['page_cache_tabs_one' => ['page_cache_tabs_two']]);
});

it('does not hide banners behind a default chooser filter', function () {
    $chooser = new Enterprise_Banner_Block_Adminhtml_Widget_Chooser([]);
    $defaultFilter = Closure::bind(
        function () {
            return $this->_defaultFilter;
        },
        $chooser,
        Mage_Adminhtml_Block_Widget_Grid::class,
    )();

    expect($defaultFilter)->toBe([]);
});

it('normalizes invitation emails and skips blank entries', function () {
    $controller = new class (
        new Mage_Core_Controller_Request_Http('/invitation/index/send'),
        new Mage_Core_Controller_Response_Http(),
    ) extends Enterprise_Invitation_IndexController {
        public function normalizeForTest(mixed $emails): array
        {
            return $this->_normalizeEmails($emails);
        }
    };

    expect($controller->normalizeForTest(['  a@example.com ', '', '   ', null, 'b@example.com']))
        ->toBe(['a@example.com', 'b@example.com'])
        ->and($controller->normalizeForTest(' c@example.com '))->toBe(['c@example.com']);
});

it('invalidates the page cache when CMS hierarchy data changes', function () {
    $spy = new class extends Enterprise_PageCache_Service_Invalidator {
        /** @var list<string> */
        public array $reasons = [];

        public function invalidateAll(string $reason = 'full'): void
        {
            $this->reasons[] = $reason;
        }
    };
    $previous = Mage::registry('_service/page_cache/invalidator');
    Mage::unregister('_service/page_cache/invalidator');
    Mage::register('_service/page_cache/invalidator', $spy);
    try {
        $controller = new class (
            new Mage_Core_Controller_Request_Http('http://localhost/admin/cms_hierarchy/index'),
            new Mage_Core_Controller_Response_Http(),
        ) extends Enterprise_Cms_Adminhtml_Cms_HierarchyController {
            public function invalidateForTest(): void
            {
                $this->_invalidatePageCache();
            }
        };
        $controller->invalidateForTest();

        expect($spy->reasons)->toBe(['cms_hierarchy']);
    } finally {
        Mage::unregister('_service/page_cache/invalidator');
        if ($previous !== null) {
            Mage::register('_service/page_cache/invalidator', $previous);
        }
    }
});
