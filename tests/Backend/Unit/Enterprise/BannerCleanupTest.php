<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

it('deletes related banner content, rules and customer segments with the banner', function () {
    $resource = Mage::getSingleton('core/resource');
    $write = $resource->getConnection('core_write');
    $bannerTable = $resource->getTableName('enterprise_banner/banner');
    $tables = [
        'content' => [
            'enterprise_banner/content',
            ['store_id' => 0, 'banner_content' => '<p>Banner fixture</p>'],
        ],
        'catalogrule' => [
            'enterprise_banner/catalogrule',
            ['rule_id' => 1],
        ],
        'salesrule' => [
            'enterprise_banner/salesrule',
            ['rule_id' => 1],
        ],
        'customersegment' => [
            'enterprise_banner/customersegment',
            ['segment_id' => 1],
        ],
    ];

    $write->beginTransaction();
    try {
        $write->insert($bannerTable, [
            'name' => 'QA Banner Delete Regression',
            'is_enabled' => 1,
            'types' => 'content',
        ]);
        $bannerId = (int) $write->lastInsertId($bannerTable);
        foreach ($tables as [$alias, $extra]) {
            $write->insert(
                $resource->getTableName($alias),
                ['banner_id' => $bannerId] + $extra,
            );
        }

        $banner = Mage::getModel('enterprise_banner/banner')->load($bannerId);
        expect((int) $banner->getId())->toBe($bannerId);
        $banner->delete();

        expect((int) $write->fetchOne(
            $write->select()->from($bannerTable, ['COUNT(*)'])->where('banner_id = ?', $bannerId),
        ))->toBe(0);
        foreach (array_keys($tables) as $key) {
            $table = $resource->getTableName($tables[$key][0]);
            expect((int) $write->fetchOne(
                $write->select()->from($table, ['COUNT(*)'])->where('banner_id = ?', $bannerId),
            ))->toBe(0);
        }
    } finally {
        $write->rollBack();
    }
});
