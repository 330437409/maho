<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function designPartitionAction(): Mage_Core_Controller_Varien_Action
{
    return new class (Mage::app()->getRequest(), Mage::app()->getResponse()) extends Mage_Core_Controller_Varien_Action {};
}

function designPartitionContext(array $overrides = []): Enterprise_PageCache_Model_Context
{
    return new Enterprise_PageCache_Model_Context(array_merge([
        'website_id' => 1,
        'store_id' => 1,
        'currency' => 'USD',
        'customer_group' => 0,
        'tax_country' => 'US',
        'tax_rate' => 0.0,
        'design' => 'design-a',
        'params' => [],
        'scheme' => 'https',
        'host' => 'example.com',
        'path' => '/design.html',
        'mode' => 'local',
    ], $overrides));
}

beforeEach(function () {
    Mage::app()->getStore()->setConfig('page_cache/general/enabled', '1');
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'revalidating');
    Mage::app()->getStore()->setConfig('page_cache/general/cacheable_routes', 'catalog_product_view');
    Mage::app()->getStore()->setConfig('page_cache/static/enabled', '0');
    Mage::app()->getStore()->setConfig('page_cache/proxy/context_mode', 'cookie');
    Mage::app()->getStore()->setConfig('design/package/ua_regexp', '');
    foreach (['layout', 'template', 'skin', 'default', 'locale'] as $type) {
        Mage::app()->getStore()->setConfig("design/theme/{$type}_ua_regexp", '');
    }
    Mage::app()->getRequest()->setRoutingInfo([
        'requested_route' => 'catalog',
        'requested_controller' => 'product',
        'requested_action' => 'view',
    ]);
    Mage::app()->getRequest()->getSymfonyRequest()->query->replace([]);
    Mage::app()->getRequest()->getSymfonyRequest()->headers->remove('X-Requested-With');
    Mage::app()->getRequest()->getSymfonyRequest()->cookies->remove('___store');
    Mage::helper('page_cache')->loadDesignArea();
});

afterEach(function () {
    Mage::app()->getStore()->setConfig('design/package/ua_regexp', '');
    foreach (['layout', 'template', 'skin', 'default', 'locale'] as $type) {
        Mage::app()->getStore()->setConfig("design/theme/{$type}_ua_regexp", '');
    }
    Mage::app()->getStore()->setConfig('page_cache/static/enabled', '0');
    Mage::app()->getRequest()->getSymfonyRequest()->query->replace([]);
    Mage::app()->getRequest()->getSymfonyRequest()->headers->remove('X-Requested-With');
    Mage::app()->getRequest()->getSymfonyRequest()->cookies->remove('___store');
    Mage::getSingleton('page_cache/staticCache')->flush();
    Mage::app()->getCache()->cleanType('page_cache');
});

it('includes the resolved design signature in the context and changes the hash with the theme', function () {
    $helper = Mage::helper('page_cache');
    $design = Mage::getDesign();
    $state = $design->getState();

    try {
        $design->setPackageName('base');
        $design->setTheme('default', 'beauty');
        $firstSignature = $helper->getDesignSignature();
        $firstContext = new Enterprise_PageCache_Model_Context();
        $firstHash = $firstContext->getHash();

        $design->setTheme('default', 'other-theme');
        $secondSignature = $helper->getDesignSignature();
        $secondContext = new Enterprise_PageCache_Model_Context();

        expect($firstSignature)->not->toBe('')
            ->and($firstContext->getDesign())->toBe($firstSignature)
            ->and($secondSignature)->not->toBe($firstSignature)
            ->and($secondContext->getHash())->not->toBe($firstHash);
    } finally {
        $design->setState($state);
    }
});

it('partitions explicit design signatures in the context hash', function () {
    $first = designPartitionContext(['design' => 'desktop']);
    $second = designPartitionContext(['design' => 'mobile']);

    expect($first->getDesign())->toBe('desktop')
        ->and($second->getHash())->not->toBe($first->getHash());
});

it('bypasses preview parameters as preview requests', function (array $params, string $removedParam) {
    Mage::app()->getRequest()->getSymfonyRequest()->query->replace($params);
    $service = new Enterprise_PageCache_Service_Request();
    $input = $service->getInput(designPartitionAction());

    expect($input['preview'])->toBeTrue()
        ->and($input['params'])->not->toHaveKey($removedParam)
        ->and($service->evaluate($input))->toBe('preview');
})->with([
    'preview flag' => [['preview' => '1'], 'preview'],
    'package preview' => [['___package' => 'base'], '___package'],
    'skin preview' => [['___skin' => 'beauty'], '___skin'],
]);

it('bypasses isAjax query and header requests as ajax', function (array $query, array $headers) {
    $symfony = Mage::app()->getRequest()->getSymfonyRequest();
    $symfony->query->replace($query);
    foreach ($headers as $name => $value) {
        $symfony->headers->set($name, $value);
    }
    $service = new Enterprise_PageCache_Service_Request();
    $input = $service->getInput(designPartitionAction());

    expect($input['ajax'])->toBeTrue()
        ->and($input['params'])->not->toHaveKey('isAjax')
        ->and($service->evaluate($input))->toBe('ajax');
})->with([
    'query parameter' => [['isAjax' => '1'], []],
    'requested-with header' => [[], ['X-Requested-With' => 'XMLHttpRequest']],
]);

it('bypasses proxy and revalidating requests when UA design rules exist', function (string $mode) {
    Mage::app()->getStore()->setConfig('page_cache/general/mode', $mode);
    Mage::app()->getStore()->setConfig(
        'design/package/ua_regexp',
        serialize([['regexp' => '/(iPhone|Android)/i', 'value' => 'mobile']]),
    );
    $service = new Enterprise_PageCache_Service_Request();

    expect($service->getBypassReason(designPartitionAction()))->toBe('design_variant');
})->with(['proxy', 'revalidating']);

it('ignores configured theme rules that are empty serialized arrays', function () {
    Mage::app()->getStore()->setConfig('design/theme/skin_ua_regexp', serialize([]));
    $service = new Enterprise_PageCache_Service_Request();

    expect($service->getBypassReason(designPartitionAction()))->toBeNull();
});

it('does not bypass design variants in local mode and partitions local context instead', function () {
    Mage::app()->getStore()->setConfig('page_cache/general/mode', 'local');
    Mage::app()->getStore()->setConfig(
        'design/package/ua_regexp',
        serialize([['regexp' => '/.*/', 'value' => 'mobile']]),
    );
    $service = new Enterprise_PageCache_Service_Request();

    expect($service->getBypassReason(designPartitionAction()))->toBeNull()
        ->and(designPartitionContext(['design' => 'mobile'])->getHash())
        ->not->toBe(designPartitionContext(['design' => 'desktop'])->getHash());
});

it('bypasses proxy requests when the active design change is date bounded', function () {
    $helper = Mage::helper('page_cache');
    $change = Mage::getSingleton('core/design');
    $original = $change->getData();

    try {
        $helper->loadDesignArea();
        $change->setData([
            'design_change_id' => 99,
            'store_id' => 1,
            'design' => 'base/beauty',
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ]);
        $service = new Enterprise_PageCache_Service_Request();
        expect($helper->hasBoundedDesignChange())->toBeTrue()
            ->and($service->getBypassReason(designPartitionAction()))->toBe('design_variant');

        Mage::app()->getStore()->setConfig('page_cache/general/mode', 'local');
        expect($service->getBypassReason(designPartitionAction()))->toBeNull();
    } finally {
        $change->setData($original);
    }
});

it('skips static export when UA design rules are configured', function () {
    Mage::app()->getStore()->setConfig('page_cache/static/enabled', '1');
    Mage::app()->getStore()->setConfig(
        'design/package/ua_regexp',
        serialize([['regexp' => '/.*/', 'value' => 'mobile']]),
    );
    $context = designPartitionContext(['mode' => 'local', 'path' => '/static-design.html', 'public_path' => '/static-design.html']);

    expect(Mage::getSingleton('page_cache/staticCache')->save($context, '<html>design</html>'))->toBeFalse();
});

it('does not treat a permanent design change as a date-bounded proxy variant', function () {
    $helper = Mage::helper('page_cache');
    $change = Mage::getSingleton('core/design');
    $original = $change->getData();

    try {
        $helper->loadDesignArea();
        $change->setData([
            'design_change_id' => 1,
            'store_id' => 1,
            'design' => 'base/beauty',
            'date_from' => null,
            'date_to' => null,
        ]);
        expect($helper->hasBoundedDesignChange())->toBeFalse()
            ->and((new Enterprise_PageCache_Service_Request())->getBypassReason(designPartitionAction()))->toBeNull();
    } finally {
        $change->setData($original);
    }
});
