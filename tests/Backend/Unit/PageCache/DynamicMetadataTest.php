<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function dynamicMetaTestContext(array $overrides = []): Enterprise_PageCache_Model_Context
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
        'path' => '/dynamic-meta.html',
        'mode' => 'local',
    ], $overrides));
}

function dynamicMetaTestBlock(string $name = 'footer.links', array $data = []): Mage_Core_Block_Abstract
{
    return Mage::app()->getLayout()->createBlock('core/text', $name, array_merge([
        'text' => 'block',
    ], $data));
}

function dynamicMetaTestMetadata(array $overrides = []): array
{
    return array_merge([
        'type' => 'core/text',
        'reuse' => true,
        'ttl' => 300,
        'key' => 'shared:global',
        'tags' => ['cms_block_1'],
    ], $overrides);
}

function dynamicMetaTestResponseHeader(Mage_Core_Controller_Response_Http $response, string $name): ?string
{
    foreach ($response->getHeaders() as $header) {
        if (strcasecmp((string) $header['name'], $name) === 0) {
            return (string) $header['value'];
        }
    }
    return null;
}

beforeEach(function () {
    Mage::app()->getStore()->setConfig('page_cache/general/enabled', '1');
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'local');
    Mage::app()->getStore()->setConfig('page_cache/general/ttl', '3600');
    Mage::app()->getStore()->setConfig('page_cache/general/html_max_size', '2097152');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/injection', 'ajax');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/ttl', '0');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/server_side', '1');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/server_types', 'core/text');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/rate_limit', '0');
    Mage::app()->getCache()->cleanType('page_cache');

    $response = Mage::app()->getResponse();
    $response->clearHeaders();
    $response->clearBody();
    $response->setHttpResponseCode(200);

    $request = Mage::app()->getRequest();
    foreach (array_merge(
        [Mage_Core_Controller_Front_Action::SESSION_NAMESPACE],
        Mage_Core_Controller_Front_Action::SESSION_LEGACY_NAMESPACES,
    ) as $sessionName) {
        $request->getSymfonyRequest()->cookies->remove($sessionName);
        $request->getSymfonyRequest()->cookies->remove($sessionName . '_cid');
        $request->getSymfonyRequest()->cookies->remove($sessionName);
    }
    $request->getSymfonyRequest()->headers->remove('X-Maho-Page-Cache');
    $request->getSymfonyRequest()->headers->remove('X-Maho-Page-Cache-Blocks');
    $request->getSymfonyRequest()->query->remove('_page_cache_dynamic');

    foreach ([
        'page_cache_request_cacheable',
        'page_cache_dynamic_request',
        'page_cache_dynamic_blocks',
        'page_cache_dynamic_output',
        'page_cache_dynamic_seen',
        'page_cache_dynamic_cacheable',
        'page_cache_dynamic_tags',
        'page_cache_dynamic_hit',
        'page_cache_rendering_server_blocks',
        'page_cache_server_blocks',
        'page_cache_tags',
        'page_cache_bypass_reason',
    ] as $key) {
        Mage::unregister($key);
    }
});

afterEach(function () {
    $request = Mage::app()->getRequest();
    foreach (array_merge(
        [Mage_Core_Controller_Front_Action::SESSION_NAMESPACE],
        Mage_Core_Controller_Front_Action::SESSION_LEGACY_NAMESPACES,
    ) as $sessionName) {
        $request->getSymfonyRequest()->cookies->remove($sessionName);
        $request->getSymfonyRequest()->cookies->remove($sessionName . '_cid');
    }
    $request->getSymfonyRequest()->headers->remove('X-Maho-Page-Cache');
    $request->getSymfonyRequest()->headers->remove('X-Maho-Page-Cache-Blocks');
    $request->getSymfonyRequest()->query->remove('_page_cache_dynamic');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/server_side', '0');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/server_types', '');
    Mage::app()->getStore()->setConfig('page_cache/dynamic/ttl', '0');
    Mage::app()->getCache()->cleanType('page_cache');
    Mage::getModel('page_cache/urlIndex')->clear();
});

it('resolves declarative metadata and lets per-block data override it', function () {
    $block = dynamicMetaTestBlock('footer.links', ['product_id' => 7]);
    $metadata = new Enterprise_PageCache_Model_Dynamic_Block_Metadata([
        'type' => 'core/text',
        'name' => 'footer.links',
        'reuse' => '1',
        'ttl' => '120',
        'key_fields' => 'product_id',
        'tags' => 'cms_block_1, catalog_product',
        'cacheable' => '1',
        'server_side' => '1',
    ]);

    $resolved = $metadata->get($block);
    expect($resolved['dynamic'])->toBeTrue()
        ->and($resolved['reuse'])->toBeTrue()
        ->and($resolved['ttl'])->toBe(120)
        ->and($resolved['key'])->toBe('product_id=7')
        ->and($resolved['cacheable'])->toBeTrue()
        ->and($resolved['server_side'])->toBeTrue()
        ->and($resolved['tags'])->toContain('cms_block_1')
        ->and($resolved['tags'])->toContain('catalog_product');

    $block->setData('page_cache_dynamic_ttl', 30)
        ->setData('page_cache_dynamic_key', 'custom-key')
        ->setData('page_cache_dynamic_reuse', '0')
        ->setData('page_cache_dynamic_tags', ['custom_tag'])
        ->setData('page_cache_dynamic_cacheable', 0)
        ->setData('page_cache_dynamic_server', 0);

    $overridden = $metadata->get($block);
    expect($overridden['dynamic'])->toBeTrue()
        ->and($overridden['reuse'])->toBeFalse()
        ->and($overridden['ttl'])->toBe(30)
        ->and($overridden['key'])->toBe('custom-key')
        ->and($overridden['cacheable'])->toBeFalse()
        ->and($overridden['server_side'])->toBeFalse()
        ->and($overridden['tags'])->toContain('custom_tag')
        ->and($overridden['tags'])->toContain('cms_block_1');

    $block->setData('page_cache_dynamic', 0);
    expect($metadata->get($block)['dynamic'])->toBeFalse();
});

it('resolves a declared type entry as dynamic by default', function () {
    $block = dynamicMetaTestBlock('footer.links');
    $metadata = new Enterprise_PageCache_Model_Dynamic_Block_Metadata([
        'type' => 'core/text',
        'tags' => 'cms_block_1',
    ]);

    expect($metadata->get($block))->toMatchArray([
        'dynamic' => true,
        'reuse' => false,
        'cacheable' => false,
        'server_side' => false,
        'tags' => ['cms_block_1'],
    ]);
});

it('carries block metadata in signed placeholders', function () {
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'proxy');
    Mage::register('page_cache_request_cacheable', true);
    $block = dynamicMetaTestBlock('footer.links', [
        'page_cache_dynamic' => 1,
        'page_cache_dynamic_cacheable' => 1,
        'page_cache_dynamic_reuse' => 1,
        'page_cache_dynamic_key' => 'shared:global',
        'page_cache_dynamic_ttl' => 120,
        'page_cache_dynamic_tags' => 'cms_block_1',
    ]);
    $transport = new Maho\DataObject(['html' => '<div>private footer</div>']);

    (new Enterprise_PageCache_Model_Observer())->handleDynamicBlock(
        new Maho\Event\Observer(['block' => $block, 'transport' => $transport]),
    );

    $placeholder = (string) $transport->getHtml();
    expect($placeholder)->toStartWith('<!--page-cache-dynamic:')
        ->and($placeholder)->not->toContain('private footer');
    preg_match('/^<!--page-cache-dynamic:([0-9a-f]+):([0-9a-f]+)-->$/', $placeholder, $parts);
    expect($parts)->toHaveCount(3);
    $token = (string) hex2bin($parts[1]);
    Mage::app()->getRequest()->getSymfonyRequest()->headers->set('X-Maho-Page-Cache-Blocks', $token);
    $context = new Enterprise_PageCache_Model_Context();

    $payloads = (new Enterprise_PageCache_Service_Dynamic())->getRequestedBlockPayloads($context);
    expect($payloads['footer.links']['meta'])->toMatchArray([
        'type' => 'core/text',
        'cacheable' => true,
        'reuse' => true,
        'ttl' => 120,
        'key' => 'shared:global',
        'tags' => ['cms_block_1'],
    ]);
});

it('reuses a safe block cache entry across different page urls and clears it by tag', function () {
    $service = new Enterprise_PageCache_Service_Dynamic();
    $metadata = dynamicMetaTestMetadata(['tags' => ['cms_block_2']]);
    $first = dynamicMetaTestContext(['path' => '/page-a.html']);
    $second = dynamicMetaTestContext(['path' => '/page-b.html']);

    $service->saveBlockCache(
        'footer.links',
        $metadata,
        $first,
        '<div class="links">ok</div>',
        ['cms_block_1'],
        'core/text',
    );

    expect($service->loadBlockCache('footer.links', $metadata, $second, 'core/text'))
        ->toBe('<div class="links">ok</div>');

    $key = new Enterprise_PageCache_Model_Key();
    Mage::app()->getCache()->clean([$key->getCacheTag('cms_block_2')]);
    expect($service->loadBlockCache('footer.links', $metadata, $second, 'core/text'))->toBeNull();
});

it('does not reuse blocks for sensitive names, session cookies or stale global versions', function () {
    $service = new Enterprise_PageCache_Service_Dynamic();
    $metadata = dynamicMetaTestMetadata();
    $context = dynamicMetaTestContext();

    expect($service->isReuseAllowed('header.cart', 'core/text', $metadata))->toBeFalse();

    $sessionName = Mage_Core_Controller_Front_Action::SESSION_NAMESPACE;
    Mage::app()->getRequest()->getSymfonyRequest()->cookies->set($sessionName, 'session-value');
    expect($service->isReuseAllowed('footer.links', 'core/text', $metadata))->toBeFalse();
    Mage::app()->getRequest()->getSymfonyRequest()->cookies->remove($sessionName);
    expect($service->isReuseAllowed('footer.links', 'core/text', $metadata))->toBeTrue();

    $service->saveBlockCache('footer.links', $metadata, $context, '<div>cached</div>', [], 'core/text');
    expect($service->loadBlockCache('footer.links', $metadata, $context, 'core/text'))->toBe('<div>cached</div>');

    (new Enterprise_PageCache_Model_Version())->incrementGlobal();
    expect($service->loadBlockCache('footer.links', $metadata, $context, 'core/text'))->toBeNull();

    $service->saveBlockCache('header.cart', $metadata, $context, '<div>cart</div>', [], 'core/text');
    expect($service->loadBlockCache('header.cart', $metadata, $context, 'core/text'))->toBeNull();
});

it('records metadata in server-side block definitions', function () {
    $service = new Enterprise_PageCache_Service_Dynamic();
    $block = dynamicMetaTestBlock('footer.links', [
        'page_cache_dynamic' => 1,
        'page_cache_dynamic_server' => 1,
        'page_cache_dynamic_reuse' => 1,
        'page_cache_dynamic_key' => 'footer:1',
        'page_cache_dynamic_ttl' => 180,
        'page_cache_dynamic_tags' => 'cms_block_1',
    ]);

    $marker = $service->createServerMarker($block, '<div>anonymous footer</div>', dynamicMetaTestContext(), 3600);

    expect($marker)->not->toBeNull()
        ->and($marker['definition']['metadata'])->toMatchArray([
            'reuse' => true,
            'ttl' => 180,
            'key' => 'footer:1',
            'tags' => ['cms_block_1'],
        ]);
});

it('renders nested server-side markers innermost first and falls back to the anonymous outer html', function () {
    $service = new Enterprise_PageCache_Service_Dynamic();
    $context = dynamicMetaTestContext();
    $innerBlock = dynamicMetaTestBlock('nested.inner', [
        'text' => 'INNER LIVE',
        'page_cache_dynamic' => 1,
        'page_cache_dynamic_server' => 1,
    ]);
    $outerBlock = dynamicMetaTestBlock('nested.outer', [
        'text' => 'OUTER LIVE',
        'page_cache_dynamic' => 1,
        'page_cache_dynamic_server' => 1,
    ]);

    $inner = $service->createServerMarker($innerBlock, 'inner fallback', $context, 3600);
    $outer = $service->createServerMarker($outerBlock, 'outer [' . $inner['html'] . '] fallback', $context, 3600);
    expect($inner)->not->toBeNull()->and($outer)->not->toBeNull();

    $entry = [
        'dynamic_blocks' => [
            $inner['id'] => $inner['definition'],
            $outer['id'] => $outer['definition'],
        ],
    ];
    expect($service->renderServerBlocks($outer['html'], $entry, $context))->toBe('OUTER LIVE');

    unset($entry['dynamic_blocks'][$outer['id']]);
    $fallback = $service->renderServerBlocks($outer['html'], $entry, $context);
    expect($fallback)->toContain('INNER LIVE')
        ->and($fallback)->not->toContain('OUTER LIVE')
        ->and($fallback)->not->toContain(Enterprise_PageCache_Service_Dynamic::SERVER_PLACEHOLDER);
});

it('guards against excessive server marker nesting depth', function () {
    $service = new Enterprise_PageCache_Service_Dynamic();
    $context = dynamicMetaTestContext();
    $block = dynamicMetaTestBlock('nested.depth', [
        'text' => 'DEPTH LIVE',
        'page_cache_dynamic' => 1,
        'page_cache_dynamic_server' => 1,
    ]);
    $marker = $service->createServerMarker($block, 'anonymous', $context, 3600);
    expect($marker)->not->toBeNull();
    preg_match(
        '/^<!--PC_DYNAMIC_SERVER:([^>]+)-->.*<!--\/PC_DYNAMIC_SERVER:([a-f0-9]{16})-->$/s',
        $marker['html'],
        $parts,
    );
    expect($parts)->toHaveCount(3);

    $html = 'anonymous';
    for ($i = 0; $i < Enterprise_PageCache_Service_Dynamic::MAX_NESTING_DEPTH + 5; $i++) {
        $html = '<!--PC_DYNAMIC_SERVER:' . $parts[1] . '-->' . $html
            . '<!--/PC_DYNAMIC_SERVER:' . $parts[2] . '-->';
    }
    $result = $service->renderServerBlocks(
        $html,
        ['dynamic_blocks' => [$marker['id'] => $marker['definition']]],
        $context,
    );

    expect($result)->toBe('DEPTH LIVE')
        ->and($result)->not->toContain(Enterprise_PageCache_Service_Dynamic::SERVER_PLACEHOLDER);
});

it('skips dynamic block handling while re-rendering server-side blocks', function () {
    Mage::register('page_cache_rendering_server_blocks', true);
    Mage::register('page_cache_request_cacheable', true);
    $block = dynamicMetaTestBlock('nested.outer', ['page_cache_dynamic' => 1]);
    $transport = new Maho\DataObject(['html' => '<b>live</b>']);

    (new Enterprise_PageCache_Model_Observer())->handleDynamicBlock(
        new Maho\Event\Observer(['block' => $block, 'transport' => $transport]),
    );

    expect($transport->getHtml())->toBe('<b>live</b>');
});

it('resolves the shortest block ttl for response caching', function () {
    $service = new Enterprise_PageCache_Service_Dynamic();
    $metadata = ['a' => ['ttl' => 120], 'b' => ['ttl' => 30], 'c' => []];

    expect($service->resolveResponseTtl(['a', 'b', 'c'], $metadata, 300))->toBe(30)
        ->and($service->resolveResponseTtl(['a', 'c'], $metadata, 60))->toBe(60)
        ->and($service->resolveResponseTtl(['a'], $metadata, 0))->toBe(120);
});

it('stores a reusable dynamic block response for later page requests', function () {
    Mage::register('page_cache_dynamic_request', true);
    $service = new Enterprise_PageCache_Service_Dynamic();
    $context = new Enterprise_PageCache_Model_Context();
    $metadata = dynamicMetaTestMetadata();
    $token = $service->createToken('footer.links', $context, null, $metadata);

    $request = Mage::app()->getRequest();
    $request->getSymfonyRequest()->headers->set('X-Maho-Page-Cache', 'dynamic');
    $request->getSymfonyRequest()->headers->set('X-Maho-Page-Cache-Blocks', $token);
    Mage::register('page_cache_dynamic_blocks', ['footer.links']);
    Mage::register('page_cache_dynamic_seen', ['footer.links' => true]);
    Mage::register('page_cache_dynamic_output', ['footer.links' => '<div>new footer</div>']);

    (new Enterprise_PageCache_Model_Observer())->sendResponse(
        new Maho\Event\Observer(['front' => Mage::app()->getFrontController()]),
    );

    $payload = json_decode((string) Mage::app()->getResponse()->getBody(), true);
    expect($payload['blocks']['footer.links'])->toBe('<div>new footer</div>')
        ->and($service->loadBlockCache('footer.links', $metadata, $context, 'core/text'))
        ->toBe('<div>new footer</div>');
});

it('serves a reusable dynamic block before dispatch without a full dynamic response cache', function () {
    $context = new Enterprise_PageCache_Model_Context();
    $metadata = dynamicMetaTestMetadata();
    $service = new Enterprise_PageCache_Service_Dynamic();
    $service->saveBlockCache('footer.links', $metadata, $context, '<div>cached footer</div>', [], 'core/text');

    $token = $service->createToken('footer.links', $context, null, $metadata);
    Mage::app()->getRequest()->getSymfonyRequest()->headers->set('X-Maho-Page-Cache', 'dynamic');
    Mage::app()->getRequest()->getSymfonyRequest()->headers->set('X-Maho-Page-Cache-Blocks', $token);
    Mage::register('page_cache_dynamic_request', true);
    Mage::register('page_cache_dynamic_blocks', ['footer.links']);
    $controller = new class (Mage::app()->getRequest(), Mage::app()->getResponse()) extends Mage_Core_Controller_Varien_Action {};

    (new Enterprise_PageCache_Model_Observer())->serveDynamicHit(
        new Maho\Event\Observer(['controller_action' => $controller]),
    );

    $response = Mage::app()->getResponse();
    $payload = json_decode((string) $response->getBody(), true);
    expect($controller->getFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH))->toBeTrue()
        ->and(Mage::registry('page_cache_dynamic_hit'))->toBeTrue()
        ->and($payload['blocks']['footer.links'])->toBe('<div>cached footer</div>')
        ->and(dynamicMetaTestResponseHeader($response, 'X-Maho-Cache'))->toBe('DYNAMIC');
});
