<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function invCoverageContext(string $path, array $overrides = []): Enterprise_PageCache_Model_Context
{
    return new Enterprise_PageCache_Model_Context(array_merge([
        'website_id' => 1,
        'store_id' => 1,
        'currency' => 'USD',
        'customer_group' => 0,
        'tax_country' => 'US',
        'tax_rate' => 0.0,
        'params' => [],
        'scheme' => 'https',
        'host' => 'example.com',
        'path' => $path,
        'mode' => 'local',
    ], $overrides));
}

function invCoverageIndex(Enterprise_PageCache_Model_Context $context, array $tags, int $version = 1): void
{
    Mage::getModel('page_cache/urlIndex')->add($context, $tags, $version);
}

function invCoverageVersion(Enterprise_PageCache_Model_Context $context): int
{
    return (new Enterprise_PageCache_Model_Version())->getUrl($context->getUrlHash());
}

function invCoverageSetRequestPath(string $path): void
{
    $request = Mage::app()->getRequest();
    Closure::bind(
        function (string $path): void {
            $this->_pathInfo = $path;
            $this->_originalPathInfo = $path;
        },
        $request,
        $request::class,
    )($path);
}

function invCoverageInsertTagFixture(int $productId = 1, ?int $customerId = null): array
{
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    $tagTable = $resource->getTableName('tag/tag');
    $relationTable = $resource->getTableName('tag/relation');

    $write->insert($tagTable, [
        'name' => 'pc-inv-' . bin2hex(random_bytes(4)),
        'status' => Mage_Tag_Model_Tag::STATUS_APPROVED,
        'first_store_id' => 1,
    ]);
    $tagId = (int) $write->lastInsertId($tagTable);

    $write->insert($relationTable, [
        'tag_id' => $tagId,
        'customer_id' => $customerId,
        'product_id' => $productId,
        'store_id' => 1,
        'active' => 1,
    ]);
    $relationId = (int) $write->lastInsertId($relationTable);

    return ['tag_id' => $tagId, 'product_id' => $productId, 'relation_id' => $relationId];
}

function invCoverageCleanTagFixtures(): void
{
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    $tagTable = $resource->getTableName('tag/tag');
    $relationTable = $resource->getTableName('tag/relation');

    $read = $resource->getConnection('core_read');
    $tagIds = $read->fetchCol(
        $read->select()
            ->from($tagTable, ['tag_id'])
            ->where('name LIKE ?', 'pc-inv-%'),
    );
    $tagIds = array_values(array_map(intval(...), is_array($tagIds) ? $tagIds : []));
    if ($tagIds !== []) {
        $write->delete($relationTable, $write->quoteInto('tag_id IN (?)', $tagIds));
        $write->delete($tagTable, $write->quoteInto('tag_id IN (?)', $tagIds));
    }
}

function invCoverageCleanCacheTables(): void
{
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    foreach (['page_cache/invalidation_log', 'page_cache/warmup_queue', 'page_cache/purge_outbox', 'page_cache/static_file'] as $alias) {
        try {
            $write->delete($resource->getTableName($alias), '1=1');
        } catch (\Throwable) {
        }
    }
}

beforeEach(function () {
    Mage::app()->getStore()->setConfig('page_cache/general/enabled', '1');
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'proxy');
    Mage::app()->getStore()->setConfig('page_cache/general/ttl', '3600');
    Mage::app()->getStore()->setConfig('page_cache/static/enabled', '0');
    Mage::app()->getStore()->setConfig('page_cache/warmup/enabled', '0');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/server_side', '1');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/server_types', 'core/text');
    Mage::app()->getCache()->cleanType('page_cache');
    Mage::getModel('page_cache/urlIndex')->clear();
    invCoverageCleanCacheTables();
    invCoverageCleanTagFixtures();

    $response = Mage::app()->getResponse();
    $response->clearHeaders();
    $response->clearBody();
    $response->setHttpResponseCode(200);
    Mage::unregister('page_cache_request_cacheable');
    Mage::unregister('page_cache_tags');
    Mage::unregister('page_cache_tag_products_before');
    Mage::unregister('page_cache_bypass_reason');
    Mage::unregister('page_cache_local_lock_name');
});

afterEach(function () {
    Mage::unregister('page_cache_request_cacheable');
    Mage::unregister('page_cache_tags');
    Mage::unregister('page_cache_tag_products_before');
    Mage::unregister('page_cache_bypass_reason');
    Mage::unregister('page_cache_local_lock_name');
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'revalidating');
    Mage::app()->getStore()->setConfig('page_cache/static/enabled', '0');
    Mage::getSingleton('page_cache/staticCache')->flush();
    Mage::app()->getCache()->cleanType('page_cache');
    Mage::getModel('page_cache/urlIndex')->clear();
    invCoverageCleanCacheTables();
    invCoverageCleanTagFixtures();
});

it('adds a path tag to a saved local page and invalidates it when a url rewrite is saved', function () {
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'local');
    invCoverageSetRequestPath('/old-rewrite-page.html');
    $context = new Enterprise_PageCache_Model_Context();
    Mage::register('page_cache_request_cacheable', true);
    Mage::register('page_cache_tags', ['catalog_product_1' => true]);
    Mage::app()->getResponse()->setBody('<html>old rewrite page</html>');

    (new Enterprise_PageCache_Model_Observer())->sendResponse(
        new Maho\Event\Observer(['front' => Mage::app()->getFrontController()]),
    );

    $entry = (new Enterprise_PageCache_Model_HtmlCache())->load($context);
    expect($entry)->not->toBeNull()
        ->and($entry['tags'])->toContain(Enterprise_PageCache_Helper_Data::getPathTag('/old-rewrite-page.html'));

    $rewrite = Mage::getModel('core/url_rewrite');
    $rewrite->setData('request_path', 'old-rewrite-page.html');
    $rewrite->setOrigData('request_path', 'older-rewrite-page.html');

    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($rewrite);

    expect(invCoverageVersion($context))->toBe(2)
        ->and((new Enterprise_PageCache_Model_HtmlCache())->load($context))->toBeNull();
});

it('invalidates the old and new request and target paths of a url rewrite', function () {
    $old = invCoverageContext('/old-path.html');
    $new = invCoverageContext('/new-path.html');
    $target = invCoverageContext('/target-path.html');
    foreach ([$old, $new, $target] as $context) {
        invCoverageIndex($context, [Enterprise_PageCache_Helper_Data::getPathTag($context->getPath())]);
    }

    $rewrite = Mage::getModel('core/url_rewrite');
    $rewrite->setData('request_path', 'new-path.html');
    $rewrite->setOrigData('request_path', 'old-path.html');
    $rewrite->setData('target_path', 'target-path.html');

    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($rewrite);

    expect(invCoverageVersion($old))->toBe(2)
        ->and(invCoverageVersion($new))->toBe(2)
        ->and(invCoverageVersion($target))->toBe(2);
});

it('invalidates the product page when a review becomes approved or an approved review is removed', function () {
    $context = invCoverageContext('/review-product.html');
    invCoverageIndex($context, ['catalog_product_123']);
    $approved = Mage_Review_Model_Review::STATUS_APPROVED;
    $pending = Mage_Review_Model_Review::STATUS_PENDING;

    $review = Mage::getModel('review/review');
    $review->setData('entity_pk_value', 123)->setData('status_id', $approved);
    $review->setOrigData('entity_pk_value', 123)->setOrigData('status_id', $pending);
    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($review);

    expect(invCoverageVersion($context))->toBe(2);

    $review->setOrigData('status_id', $approved);
    $review->setOrigData('entity_pk_value', 123);
    invCoverageIndex($context, ['catalog_product_123'], 2);
    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($review, 'delete');

    expect(invCoverageVersion($context))->toBe(3);
});

it('does not invalidate a product page while a review stays pending', function () {
    $context = invCoverageContext('/pending-review-product.html');
    invCoverageIndex($context, ['catalog_product_123']);
    $review = Mage::getModel('review/review');
    $review->setData('entity_pk_value', 123)->setData('status_id', Mage_Review_Model_Review::STATUS_PENDING);
    $review->setOrigData('entity_pk_value', 123)->setOrigData('status_id', Mage_Review_Model_Review::STATUS_PENDING);

    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($review);

    expect(invCoverageVersion($context))->toBe(1);
});

it('invalidates catalog navigation when a category is deactivated, created or deleted', function (array $setup, string $event) {
    $navContext = invCoverageContext('/navigation.html');
    invCoverageIndex($navContext, ['catalog_navigation']);
    $categoryContext = invCoverageContext('/category-55.html');
    invCoverageIndex($categoryContext, ['catalog_category_55']);

    $category = Mage::getModel('catalog/category');
    if ($setup['id'] ?? false) {
        $category->setId(55);
    }
    if (isset($setup['orig_active'])) {
        $category->setOrigData('is_active', $setup['orig_active']);
        $category->setData('is_active', $setup['active']);
    }
    if (isset($setup['orig_include'])) {
        $category->setOrigData('include_in_menu', $setup['orig_include']);
        $category->setData('include_in_menu', $setup['include']);
    }

    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($category, $event);

    expect(invCoverageVersion($navContext))->toBe(2);
    if (($setup['id'] ?? false) && $event !== 'delete') {
        expect(invCoverageVersion($categoryContext))->toBe(2);
    }
})->with([
    'deactivated' => [['id' => true, 'orig_active' => 1, 'active' => 0], 'save'],
    'excluded from menu' => [['id' => true, 'orig_include' => 1, 'include' => 0], 'save'],
    'new category' => [['id' => false, 'active' => 1], 'save'],
    'deleted category' => [['id' => true], 'delete'],
]);

it('invalidates affected products when a tag is saved with added or removed relations', function () {
    $fixture = invCoverageInsertTagFixture(1);
    $productContext = invCoverageContext('/tag-save-product.html');
    invCoverageIndex($productContext, ['catalog_product_1']);

    $tag = Mage::getModel('tag/tag')->load($fixture['tag_id']);
    $observer = new Enterprise_PageCache_Model_Observer();
    $observer->captureTagBeforeSave(new Maho\Event\Observer(['object' => $tag]));

    Mage::getSingleton('core/resource')->getConnection('core_write')->delete(
        Mage::getSingleton('core/resource')->getTableName('tag/relation'),
        ['tag_id = ?' => $fixture['tag_id']],
    );

    $observer->invalidateOnSave(new Maho\Event\Observer(['object' => $tag]));

    expect(invCoverageVersion($productContext))->toBe(2)
        ->and(Mage::registry('page_cache_tag_products_before'))->toBeNull();
});

it('invalidates affected products before a tag is deleted and skips a double delete invalidation', function () {
    $fixture = invCoverageInsertTagFixture(1);
    $productContext = invCoverageContext('/tag-delete-product.html');
    invCoverageIndex($productContext, ['catalog_product_1']);
    $tag = Mage::getModel('tag/tag')->load($fixture['tag_id']);
    $version = new Enterprise_PageCache_Model_Version();
    $globalBefore = $version->getGlobal();

    $observer = new Enterprise_PageCache_Model_Observer();
    $observer->invalidateOnTagDeleteBefore(new Maho\Event\Observer(['object' => $tag]));
    $observer->invalidateOnDelete(new Maho\Event\Observer(['object' => $tag]));

    expect(invCoverageVersion($productContext))->toBe(2)
        ->and($version->getGlobal())->toBe($globalBefore);
});

it('invalidates product pages when a tag relation is saved or deactivated', function () {
    $customerId = (int) Mage::getSingleton('core/resource')->getConnection('core_read')->fetchOne(
        Mage::getSingleton('core/resource')->getConnection('core_read')
            ->select()
            ->from(Mage::getSingleton('core/resource')->getTableName('customer/entity'), ['entity_id'])
            ->limit(1),
    );
    if ($customerId <= 0) {
        $customerId = null;
    }
    $fixture = invCoverageInsertTagFixture(1, $customerId);
    $productContext = invCoverageContext('/tag-relation-product.html');
    invCoverageIndex($productContext, ['catalog_product_1']);
    $relation = Mage::getModel('tag/tag_relation')->load($fixture['relation_id']);

    (new Enterprise_PageCache_Service_Invalidator())->invalidateEntity($relation);
    expect(invCoverageVersion($productContext))->toBe(2);

    if ($customerId !== null) {
        invCoverageIndex($productContext, ['catalog_product_1'], 2);
        (new Enterprise_PageCache_Service_Invalidator())->invalidateCustomerTagRelations($fixture['tag_id'], $customerId);
        expect(invCoverageVersion($productContext))->toBe(3);
    }
});

it('invalidates every page when design or widget instances are saved', function (string $modelAlias) {
    $version = new Enterprise_PageCache_Model_Version();
    $before = $version->getGlobal();
    $model = Mage::getModel($modelAlias);

    (new Enterprise_PageCache_Model_Observer())->invalidateOnSave(
        new Maho\Event\Observer(['object' => $model]),
    );

    expect($version->getGlobal())->toBeGreaterThan($before);
})->with(['core/design', 'widget/widget_instance']);

it('adds the catalog navigation tag when a topmenu block is collected', function () {
    Mage::register('page_cache_request_cacheable', true);
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'local');
    $block = Mage::app()->getLayout()->createBlock('page/html_topmenu', 'catalog.topnav');
    $transport = new Maho\DataObject(['html' => '<nav>menu</nav>']);

    (new Enterprise_PageCache_Model_Observer())->collectBlockTags(
        new Maho\Event\Observer(['block' => $block, 'transport' => $transport]),
    );

    expect(Mage::registry('page_cache_tags'))->toHaveKey('catalog_navigation');
});

it('invalidates category and navigation tags after a category move', function () {
    $navContext = invCoverageContext('/move-navigation.html');
    $categoryContext = invCoverageContext('/move-category-55.html');
    invCoverageIndex($navContext, ['catalog_navigation']);
    invCoverageIndex($categoryContext, ['catalog_category_55']);
    $category = Mage::getModel('catalog/category');
    $category->setId(55);

    (new Enterprise_PageCache_Model_Observer())->invalidateOnCategoryMove(
        new Maho\Event\Observer(['category' => $category]),
    );

    expect(invCoverageVersion($navContext))->toBe(2)
        ->and(invCoverageVersion($categoryContext))->toBe(2);
});
