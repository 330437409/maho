<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Tests
 */

declare(strict_types=1);

use Tests\MahoFrontendTestCase;

uses(MahoFrontendTestCase::class);

it('renders the cascade configuration and script', function (): void {
    /** @var Maho_ChinaRegions_Block_Cascade $block */
    $block = Mage::app()->getLayout()->createBlock('chinaregions/cascade');

    expect($block->isEnabled())->toBeTrue();

    $html = $block->toHtml();
    expect($html)
        ->toContain('china-regions-config')
        ->toContain('maho/chinaregions/cascade.js');

    $config = $block->getConfig();
    expect($config['countryId'])->toBe('CN')
        ->and($config['provincesUrl'])->toContain('china_regions/region/provinces')
        ->and($config['childrenUrl'])->toContain('china_regions/region/children')
        ->and($config['pathUrl'])->toContain('china_regions/region/path');
});

it('does not render when the feature is disabled', function (): void {
    Mage::app()->getStore()->setConfig('chinaregions/general/enabled', '0');

    /** @var Maho_ChinaRegions_Block_Cascade $block */
    $block = Mage::app()->getLayout()->createBlock('chinaregions/cascade');

    expect($block->isEnabled())->toBeFalse()
        ->and($block->toHtml())->toBe('');
});
