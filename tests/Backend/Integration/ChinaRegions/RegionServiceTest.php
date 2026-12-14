<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Tests
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function cnRegionService(): Maho_ChinaRegions_Service_Region
{
    /** @var Maho_ChinaRegions_Service_Region $service */
    $service = Mage::getService('chinaregions/region');
    return $service;
}

/**
 * @param list<string> $adcodes
 */
function cnDeleteRegions(array $adcodes): void
{
    $service = cnRegionService();
    $nodes = [];
    foreach ($adcodes as $adcode) {
        try {
            $nodes[] = $service->getByAdcode($adcode);
        } catch (Mage_Core_Exception_NoSuchEntity) {
            // Already gone.
        }
    }

    usort($nodes, static fn(Maho_ChinaRegions_Model_Region $a, Maho_ChinaRegions_Model_Region $b): int => (int) $b->getLevel() <=> (int) $a->getLevel());
    foreach ($nodes as $node) {
        try {
            $service->delete($node);
        } catch (Mage_Core_Exception) {
            // A parent that still has a child is left for a later run.
        }
    }

    $resource = Mage::getSingleton('core/resource');
    $resource->getConnection('core_write')->delete(
        $resource->getTableName('directory/country_region'),
        ['country_id = ?' => 'CN', 'code = ?' => '99'],
    );
}

/**
 * @return list<array<string, mixed>>
 */
function cnTestRows(): array
{
    return [
        ['adcode' => '991000', 'name' => '测试省', 'level' => 1],
        ['adcode' => '991100', 'name' => '测试市', 'level' => 2, 'parent_adcode' => '991000'],
        ['adcode' => '991101', 'name' => '测试区', 'level' => 3, 'parent_adcode' => '991100'],
        ['adcode' => '991101001', 'name' => '测试街道', 'level' => 4, 'parent_adcode' => '991101'],
    ];
}

beforeEach(function (): void {
    Mage::app()->setCurrentStore(1);
    $this->service = cnRegionService();
    $this->adcodes = ['991000', '991100', '991101', '991101001', '991200'];
    cnDeleteRegions($this->adcodes);
});

afterEach(function (): void {
    cnDeleteRegions($this->adcodes);
});

it('imports a four-level tree and maps the province to the core region table', function (): void {
    $result = $this->service->importRows(cnTestRows());

    expect($result['created'])->toBe(4)
        ->and($result['updated'])->toBe(0)
        ->and($result['errors'])->toBe([]);

    $province = $this->service->getByAdcode('991000');
    expect($province->getRegionId())->toBeGreaterThan(0);

    $coreRegionId = Mage::getSingleton('core/resource')->getConnection('core_read')->fetchOne(
        Mage::getSingleton('core/resource')->getConnection('core_read')->select()
            ->from(Mage::getSingleton('core/resource')->getTableName('directory/country_region'), 'region_id')
            ->where('country_id = ?', 'CN')
            ->where('code = ?', '99'),
    );
    expect((int) $coreRegionId)->toBe($province->getRegionId());
});

it('returns the path from province to street', function (): void {
    $this->service->importRows(cnTestRows());

    $path = $this->service->getPath($this->service->getByAdcode('991101001'));

    expect(array_map(static fn(Maho_ChinaRegions_Model_Region $node): string => (string) $node->getName(), $path))
        ->toBe(['测试省', '测试市', '测试区', '测试街道']);
});

it('skips existing rows and updates them only when asked', function (): void {
    $this->service->importRows(cnTestRows());

    $again = $this->service->importRows(cnTestRows());
    expect($again['created'])->toBe(0)->and($again['skipped'])->toBe(4);

    $rows = cnTestRows();
    $rows[3]['name'] = '测试街道新名';
    $updated = $this->service->importRows($rows, updateExisting: true);

    expect($updated['updated'])->toBe(4)
        ->and($this->service->getByAdcode('991101001')->getName())->toBe('测试街道新名');
});

it('refuses a child without a parent and a duplicate adcode', function (): void {
    $this->service->importRows(cnTestRows());

    $withoutParent = Mage::getModel('chinaregions/region')
        ->setLevel(2)
        ->setAdcode('991200')
        ->setName('无父市');

    expect(fn() => $this->service->save($withoutParent))
        ->toThrow(Mage_Core_Exception_Input::class);

    $duplicate = Mage::getModel('chinaregions/region')
        ->setLevel(1)
        ->setAdcode('991000')
        ->setName('重复省');

    expect(fn() => $this->service->save($duplicate))
        ->toThrow(Mage_Core_Exception_Input::class);
});

it('refuses to delete a region that has children', function (): void {
    $this->service->importRows(cnTestRows());

    expect(fn() => $this->service->delete($this->service->getByAdcode('991000')))
        ->toThrow(Mage_Core_Exception_Conflict::class);

    $this->service->delete($this->service->getByAdcode('991101001'));
    expect(fn() => $this->service->getByAdcode('991101001'))
        ->toThrow(Mage_Core_Exception_NoSuchEntity::class);
});

it('copies the region fields to the order address', function (): void {
    $quoteAddress = Mage::getModel('sales/quote_address')->setData([
        'district' => '南山区',
        'town' => '南头街道',
        'cn_region_id' => 19,
    ]);
    $orderAddress = Mage::getModel('sales/order_address');

    Mage::helper('core')->copyFieldset('sales_convert_quote_address', 'to_order_address', $quoteAddress, $orderAddress);

    expect($orderAddress->getData('district'))->toBe('南山区')
        ->and($orderAddress->getData('town'))->toBe('南头街道')
        ->and((int) $orderAddress->getData('cn_region_id'))->toBe(19);
});

it('validates the address chain and the leaf level', function (): void {
    $this->service->importRows(cnTestRows());
    $province = $this->service->getByAdcode('991000');
    $leaf = $this->service->getByAdcode('991101001');

    $address = Mage::getModel('customer/address')->setData([
        'firstname' => 'CN',
        'lastname' => 'Customer',
        'street' => ['科技园南路1号'],
        'city' => '测试市',
        'country_id' => 'CN',
        'region_id' => $province->getRegionId(),
        'postcode' => '518000',
        'telephone' => '13800000000',
        'district' => '测试区',
        'town' => '测试街道',
        'cn_region_id' => $leaf->getRegionNodeId(),
    ]);

    expect($this->service->validateAddress($address))->toBe([]);
    expect($address->validate())->toBeTrue();

    $address->setData('cn_region_id', null);
    expect($this->service->validateAddress($address))
        ->toContain('Please select the province, city, district and town.');

    $address->setData('cn_region_id', $leaf->getRegionNodeId())->setData('city', '错误市');
    expect($this->service->validateAddress($address))
        ->toContain('The selected China region does not match the address.');
});
