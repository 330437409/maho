<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function websiteRestrictionTestController(
    Mage_Core_Controller_Request_Http $request,
    Mage_Core_Controller_Response_Http $response,
    string $fullActionName,
): Mage_Core_Controller_Varien_Action {
    return new class ($request, $response, $fullActionName) extends Mage_Core_Controller_Varien_Action {
        public function __construct(
            Mage_Core_Controller_Request_Http $request,
            Mage_Core_Controller_Response_Http $response,
            private string $fullActionName,
        ) {
            parent::__construct($request, $response);
        }

        public function getFullActionName(string $delimiter = '_'): string
        {
            return $this->fullActionName;
        }
    };
}

function websiteRestrictionTestRun(
    Mage_Core_Controller_Varien_Action $controller,
    Enterprise_WebsiteRestriction_Model_Observer $observer,
): void {
    $event = new Maho\Event(['controller_action' => $controller]);
    $observer->restrictWebsite(new Maho\Event\Observer(['event' => $event]));
}

beforeEach(function () {
    $store = Mage::app()->getStore();
    $store->setConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_ENABLED, '0');
    $store->setConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE, '0');
    $store->setConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_HTTP_STATUS, '0');
});

it('forwards non-stub requests to the restriction stub without looping', function () {
    $store = Mage::app()->getStore();
    $store->setConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_ENABLED, '1');
    $store->setConfig(
        Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE,
        (string) Enterprise_WebsiteRestriction_Model_Mode::ALLOW_NONE,
    );
    $request = new Mage_Core_Controller_Request_Http('http://example.test/example-catalog');
    $request->setModuleName('catalog')
        ->setControllerName('category')
        ->setActionName('view')
        ->setRouteName('catalog')
        ->setDispatched(true);
    $response = new Mage_Core_Controller_Response_Http();
    $controller = websiteRestrictionTestController($request, $response, 'catalog_category_view');

    websiteRestrictionTestRun($controller, new Enterprise_WebsiteRestriction_Model_Observer());

    expect($request->getModuleName())->toBe('restriction')
        ->and($request->getControllerName())->toBe('index')
        ->and($request->getActionName())->toBe('stub')
        ->and($request->getRouteName())->toBe('restriction')
        ->and($request->isDispatched())->toBeFalse();
});

it('returns the configured HTTP status on the restriction stub action', function () {
    $store = Mage::app()->getStore();
    $store->setConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_ENABLED, '1');
    $store->setConfig(
        Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE,
        (string) Enterprise_WebsiteRestriction_Model_Mode::ALLOW_NONE,
    );
    $store->setConfig(
        Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_HTTP_STATUS,
        (string) Enterprise_WebsiteRestriction_Model_Mode::HTTP_503,
    );
    $request = new Mage_Core_Controller_Request_Http('http://example.test/restriction/index/stub');
    $response = new Mage_Core_Controller_Response_Http();
    $controller = websiteRestrictionTestController($request, $response, 'restriction_index_stub');

    websiteRestrictionTestRun($controller, new Enterprise_WebsiteRestriction_Model_Observer());

    expect($response->getHttpResponseCode())->toBe(503)
        ->and($request->getRouteName())->toBeNull();
});

it('redirects anonymous storefront requests to login in login-only mode', function () {
    $store = Mage::app()->getStore();
    $store->setConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_ENABLED, '1');
    $store->setConfig(
        Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE,
        (string) Enterprise_WebsiteRestriction_Model_Mode::ALLOW_LOGIN,
    );
    $request = new Mage_Core_Controller_Request_Http('http://example.test/example-catalog');
    $response = new Mage_Core_Controller_Response_Http();
    $controller = websiteRestrictionTestController($request, $response, 'catalog_category_view');

    websiteRestrictionTestRun($controller, new Enterprise_WebsiteRestriction_Model_Observer());

    $location = null;
    foreach ($response->getHeaders() as $header) {
        if (strtolower($header['name']) === 'location') {
            $location = $header['value'];
            break;
        }
    }
    expect($response->getHttpResponseCode())->toBe(302)
        ->and((string) $location)->toContain('customer/account/login')
        ->and($controller->getFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH))->toBeTrue();
});

it('adds the private sales layout handle for login and registration modes', function () {
    $store = Mage::app()->getStore();
    $store->setConfig(
        Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE,
        (string) Enterprise_WebsiteRestriction_Model_Mode::ALLOW_REGISTER,
    );
    $layout = new Mage_Core_Model_Layout();

    (new Enterprise_WebsiteRestriction_Model_Observer())->addPrivateSalesLayoutUpdate(
        new Maho\Event\Observer(['event' => new Maho\Event(['layout' => $layout])]),
    );

    expect($layout->getUpdate()?->getHandles())->toContain('restriction_privatesales_mode');
});
