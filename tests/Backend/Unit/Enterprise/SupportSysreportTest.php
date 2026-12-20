<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function supportSysreportTool(): Enterprise_Support_Model_Resource_Sysreport_Tool
{
    $tool = Mage::getResourceSingleton('enterprise_support/sysreport_tool');
    expect($tool)->toBeInstanceOf(Enterprise_Support_Model_Resource_Sysreport_Tool::class);
    return $tool;
}

it('monitors Maho public assets and protects reference snapshots in file reports', function () {
    $tool = supportSysreportTool();
    $isMonitored = new ReflectionMethod($tool, '_isMonitoredPath');

    expect($isMonitored->invoke($tool, 'app/code/core/Mage/Core/Model/App.php', true))->toBeTrue()
        ->and($isMonitored->invoke($tool, 'lib/Maho/DataObject.php', true))->toBeTrue()
        ->and($isMonitored->invoke($tool, 'public/js/maho.js', true))->toBeTrue()
        ->and($isMonitored->invoke($tool, 'public/skin/adminhtml/default/default/support/base.css', true))->toBeTrue()
        ->and($isMonitored->invoke($tool, 'public/index.php', true))->toBeTrue()
        ->and($isMonitored->invoke($tool, 'public/js', false))->toBeTrue()
        ->and($isMonitored->invoke($tool, 'public/media/catalog/product.jpg', true))->toBeFalse()
        ->and($isMonitored->invoke($tool, 'vendor/autoload.php', true))->toBeFalse()
        ->and($isMonitored->invoke($tool, 'tests/bootstrap.php', true))->toBeFalse();

    $skipFiles = new ReflectionProperty($tool, '_skipFilesToCheck');
    expect($skipFiles->getValue($tool))->toContain('lib/Support/*');
});

it('reports RMA item attributes when the RMA module is installed', function () {
    if (!class_exists('Enterprise_Rma_Model_Item')) {
        $this->markTestSkipped('Enterprise_Rma is not installed');
    }

    $tool = supportSysreportTool();
    $method = new ReflectionMethod($tool, '_generateRMAItemEavAttributesData');
    $report = $method->invoke($tool);

    expect($report)->toHaveKey('Rma Item Eav Attributes')
        ->and($report['Rma Item Eav Attributes']['data'])->not->toBeEmpty();
});

it('degrades reference dependent reports when snapshots are unavailable', function () {
    $tool = supportSysreportTool();
    $fileReference = Mage::getBaseDir('lib') . '/Support/ref/' . sprintf(
        Enterprise_Support_Model_Resource_Sysreport_Tool::REPORT_FILES_CHECK_SUM_REF_DATA_FILE_MASK,
        strtolower('Maho'),
        Mage::getVersion(),
    );
    if (is_readable($fileReference)) {
        $this->markTestSkipped('File checksum reference snapshots are installed');
    }

    $titles = [
        'corruptedfiles' => 'Modified Core Files',
        'missingfiles' => 'Missing Core Files',
        'newfiles' => 'New Files',
        'corruptedtables' => 'Modified Core Tables',
        'missingtables' => 'Missing Core Tables',
        'newtables' => 'New DB Tables',
        'missingdbroutines' => 'Missing DB Routines List',
        'newdbroutines' => 'New DB Routines List',
        'missingdbtriggers' => 'Missing DB Triggers List',
        'newdbtriggers' => 'New DB Triggers List',
        'newattributes' => 'New Eav Attributes',
    ];

    $tool->run(array_keys($titles));
    $report = $tool->getReport();

    expect($tool->getSucceededCommands())->toContain(...array_keys($titles));
    foreach ($titles as $command => $title) {
        expect($report[$command][$title]['header'])->toBe(['Message'])
            ->and($report[$command][$title]['data'][0][0])->toContain('Reference data');
    }
});

it('runs database reports without MySQL-only failures on sqlite', function () {
    $connection = Mage::getSingleton('core/resource')->getConnection('core_read');
    if (strtolower((string) ($connection->getConfig()['engine'] ?? '')) !== 'sqlite') {
        $this->markTestSkipped('This assertion exercises the sqlite schema introspection path');
    }

    $tool = supportSysreportTool();
    $tool->run(['environment', 'mysqlstatus', 'tablesstatus', 'dbroutines', 'dbtriggers', 'datacount']);

    expect($tool->getSucceededCommands())->toContain(
        'environment',
        'mysqlstatus',
        'tablesstatus',
        'dbroutines',
        'dbtriggers',
        'datacount',
    );
    $report = $tool->getReport();

    $environment = array_column($report['environment']['Environment Information']['data'], 1, 0);
    expect($environment)->toHaveKey('SQLite Server Version')
        ->and($report['tablesstatus']['DB Tables Status']['data'])->not->toBeEmpty();

    $countNames = array_column($report['datacount']['Data Count']['data'], 0);
    expect($countNames)->toContain('Customer Attributes')
        ->and($countNames)->toContain('Customer Address Attributes');
});

it('collects generic table structure metadata for snapshots on sqlite', function () {
    $tool = supportSysreportTool();
    $connection = Mage::getSingleton('core/resource')->getConnection('core_read');
    if (strtolower((string) ($connection->getConfig()['engine'] ?? '')) !== 'sqlite') {
        $this->markTestSkipped('This assertion exercises the sqlite schema introspection path');
    }

    $method = new ReflectionMethod($tool, '_getTableProperties');
    $properties = $method->invoke($tool, Mage::getSingleton('core/resource')->getTableName('enterprise_support/backup_item'));

    expect($properties['fields'])->toHaveKey('backup_id')
        ->and($properties['keys'])->not->toBeEmpty()
        ->and($properties['constraints'])->not->toBeEmpty()
        ->and($properties['engine'])->toBe('SQLITE');
});
