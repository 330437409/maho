<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Symfony\Component\Process\Process;
use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function supportBackupRoot(): string
{
    return dirname(__DIR__, 4);
}

it('validates support backup scripts and requirements', function () {
    $backup = new Enterprise_Support_Model_Backup();

    expect($backup->validate())->toBe([]);
});

it('dumps a sqlite database to a gzipped SQL script', function () {
    if (!extension_loaded('pdo_sqlite')) {
        $this->markTestSkipped('pdo_sqlite is not installed');
    }
    $tempDir = sys_get_temp_dir() . '/maho-support-backup-' . bin2hex(random_bytes(5));
    mkdir($tempDir, 0777, true);
    $dbFile = $tempDir . '/fixture.sqlite';
    try {
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->exec('CREATE TABLE sample_items (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $pdo->exec("INSERT INTO sample_items (name) VALUES ('alpha'), ('beta')");
        $pdo = null;

        $xmlFile = $tempDir . '/local.xml';
        file_put_contents(
            $xmlFile,
            '<?xml version="1.0"?><config><global><resources><default_setup><connection>'
            . '<engine>sqlite</engine><path>' . htmlspecialchars($dbFile, ENT_XML1) . '</path>'
            . '</connection></default_setup></resources></global></config>',
        );
        $outputFile = $tempDir . '/dump.sql.gz';
        $process = new Process([
            PHP_BINARY,
            supportBackupRoot() . '/shell/support/backup_db.php',
            $tempDir,
            $xmlFile,
            $outputFile,
        ]);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput() . $process->getOutput())
            ->and(is_file($outputFile))->toBeTrue();
        $sql = gzdecode((string) file_get_contents($outputFile));
        expect($sql)->toBeString()
            ->and($sql)->toContain('CREATE TABLE sample_items')
            ->and($sql)->toContain('INSERT INTO "sample_items"')
            ->and($sql)->toContain("'alpha'")
            ->and($sql)->toContain("'beta'");

        $missingConfig = new Process([
            PHP_BINARY,
            supportBackupRoot() . '/shell/support/backup_db.php',
            '--check',
            $tempDir,
            $tempDir . '/missing.xml',
        ]);
        $missingConfig->run();
        expect($missingConfig->isSuccessful())->toBeFalse()
            ->and($missingConfig->getOutput())->toContain('Cannot read configuration file');
    } finally {
        foreach (glob($tempDir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($tempDir);
    }
});

it('keeps a running backup active and fails it once its process exits', function () {
    $outputPath = Mage::helper('enterprise_support')->getOutputPath();
    $pidPath = $outputPath . Enterprise_Support_Model_Backup::PID_FILENAME;
    $logPath = $outputPath . Enterprise_Support_Model_Backup::LOG_FILENAME;
    $previousPid = is_file($pidPath) ? file_get_contents($pidPath) : null;
    $previousLog = is_file($logPath) ? file_get_contents($logPath) : null;
    $write = Mage::getSingleton('core/resource')->getConnection('core_write');

    $item = new class extends Enterprise_Support_Model_Backup_Item_Abstract {
        public function save(): static
        {
            return $this;
        }
    };
    $item->setStatus(Enterprise_Support_Model_Backup_Item_Abstract::STATUS_PROCESSING);
    $backup = new Enterprise_Support_Model_Backup();
    $backup->addItem($item, 'fixture');
    $backup->setStatus(Enterprise_Support_Model_Backup::STATUS_PROCESSING);

    $write->beginTransaction();
    try {
        file_put_contents($pidPath, (string) getmypid());
        @unlink($logPath);
        $backup->updateStatus();
        expect($backup->getStatus())->toBe(Enterprise_Support_Model_Backup::STATUS_PROCESSING)
            ->and(is_file($pidPath))->toBeTrue();

        @unlink($pidPath);
        $backup->updateStatus();
        expect($backup->getStatus())->toBe(Enterprise_Support_Model_Backup::STATUS_FAILED)
            ->and(is_file($pidPath))->toBeFalse();
    } finally {
        $write->rollBack();
        if ($previousPid !== null) {
            file_put_contents($pidPath, $previousPid);
        } else {
            @unlink($pidPath);
        }
        if ($previousLog !== null) {
            file_put_contents($logPath, $previousLog);
        } else {
            @unlink($logPath);
        }
    }
});
