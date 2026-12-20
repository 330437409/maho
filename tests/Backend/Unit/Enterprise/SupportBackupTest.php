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

it('excludes ignored table data and sanitizes customer data in sqlite dumps', function () {
    if (!extension_loaded('pdo_sqlite')) {
        $this->markTestSkipped('pdo_sqlite is not installed');
    }
    $tempDir = sys_get_temp_dir() . '/maho-support-sanitize-' . bin2hex(random_bytes(5));
    mkdir($tempDir, 0777, true);
    $dbFile = $tempDir . '/fixture.sqlite';
    try {
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->exec('CREATE TABLE customer_entity (entity_id INTEGER PRIMARY KEY, email TEXT, firstname TEXT)');
        $pdo->exec("INSERT INTO customer_entity (email, firstname) VALUES ('alice@example.test', 'Alice')");
        $pdo->exec('CREATE TABLE core_session (session_id TEXT PRIMARY KEY, session_data TEXT)');
        $pdo->exec("INSERT INTO core_session (session_id, session_data) VALUES ('session-secret', 'private')");
        $pdo->exec('CREATE TABLE sample_items (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $pdo->exec("INSERT INTO sample_items (name) VALUES ('alpha')");
        $pdo = null;

        $xmlFile = $tempDir . '/local.xml';
        file_put_contents(
            $xmlFile,
            '<?xml version="1.0"?><config><global><resources><default_setup><connection>'
            . '<engine>sqlite</engine><path>' . htmlspecialchars($dbFile, ENT_XML1) . '</path>'
            . '</connection></default_setup></resources></global></config>',
        );
        $outputFile = $tempDir . '/sanitized.sql.gz';
        $process = new Process([
            PHP_BINARY,
            supportBackupRoot() . '/shell/support/backup_db.php',
            $tempDir,
            $xmlFile,
            $outputFile,
        ]);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput() . $process->getOutput());
        $sql = gzdecode((string) file_get_contents($outputFile));
        expect($sql)->toBeString()
            ->and($sql)->toContain('DROP TABLE IF EXISTS "customer_entity";')
            ->and($sql)->toContain('CREATE TABLE customer_entity')
            ->and($sql)->toContain('INSERT INTO "customer_entity"')
            ->and($sql)->not->toContain('alice@example.test')
            ->and($sql)->not->toContain('Alice')
            ->and($sql)->toMatch('/INSERT INTO "customer_entity".*\'[a-f0-9]{32}\'/')
            ->and($sql)->toContain('CREATE TABLE core_session')
            ->and($sql)->not->toContain('INSERT INTO "core_session"')
            ->and($sql)->not->toContain('session-secret')
            ->and($sql)->toContain("'alpha'");

        $restore = new PDO('sqlite::memory:');
        $restore->exec($sql);
        expect((string) $restore->query('SELECT name FROM sample_items WHERE id = 1')->fetchColumn())->toBe('alpha');
        expect((string) $restore->query('SELECT COUNT(*) FROM core_session')->fetchColumn())->toBe('0');
    } finally {
        foreach (glob($tempDir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($tempDir);
    }
});

it('creates a curated code backup archive without vendor uploads tests or docs', function () {
    $tempDir = sys_get_temp_dir() . '/maho-support-code-' . bin2hex(random_bytes(5));
    $projectDir = $tempDir . '/project';
    $outputDir = $tempDir . '/output';
    mkdir($projectDir . '/shell/support', 0777, true);
    mkdir($outputDir, 0777, true);
    try {
        copy(
            supportBackupRoot() . '/shell/support/backup.sh',
            $projectDir . '/shell/support/backup.sh',
        );
        chmod($projectDir . '/shell/support/backup.sh', 0755);
        foreach ([
            'app/code/core/Mage/Core/Model/App.php',
            'lib/Maho/DataObject.php',
            'public/index.php',
            'public/js/maho.js',
            'public/skin/app.css',
            'public/media/upload.jpg',
            'maho',
            'composer.json',
            'composer.lock',
            'vendor/autoload.php',
            'tests/Test.php',
            'docs/readme.md',
            'node_modules/package/index.js',
            'var/log/system.log',
            'var/log/other.log',
            'var/cache/file.cache',
        ] as $relativePath) {
            $path = $projectDir . '/' . $relativePath;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            file_put_contents($path, 'fixture');
        }

        $process = new Process([
            'bash',
            $projectDir . '/shell/support/backup.sh',
            '--mode',
            'code',
            '--name',
            'fixture',
            '--outputpath',
            $outputDir,
        ]);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput() . $process->getOutput());
        $archive = $outputDir . '/fixture.tar.gz';
        expect(is_file($archive))->toBeTrue();

        $list = new Process(['tar', '-tzf', $archive]);
        $list->run();
        expect($list->isSuccessful())->toBeTrue();
        $entries = array_map(static fn(string $line): string => ltrim($line, './'), explode("\n", trim($list->getOutput())));
        expect($entries)->toContain(
            'app/code/core/Mage/Core/Model/App.php',
            'lib/Maho/DataObject.php',
            'public/index.php',
            'public/js/maho.js',
            'public/skin/app.css',
            'maho',
            'composer.json',
            'composer.lock',
            'var/log/system.log',
        );
        foreach ([
            'vendor/autoload.php',
            'tests/Test.php',
            'docs/readme.md',
            'node_modules/package/index.js',
            'public/media/upload.jpg',
            'var/log/other.log',
            'var/cache/file.cache',
        ] as $excluded) {
            expect($entries)->not->toContain($excluded);
        }
    } finally {
        $remove = static function (string $path) use (&$remove): void {
            if (is_dir($path) && !is_link($path)) {
                foreach (scandir($path) ?: [] as $entry) {
                    if ($entry === '.' || $entry === '..') {
                        continue;
                    }
                    $remove($path . '/' . $entry);
                }
                @rmdir($path);
                return;
            }
            @unlink($path);
        };
        $remove($tempDir);
    }
});

it('treats files as locked while a backup process is alive without lsof', function () {
    if (Mage::findExecutable('lsof') !== null) {
        $this->markTestSkipped('lsof is installed; fallback lock detection is not used');
    }
    $helper = Mage::helper('enterprise_support');
    $pidPath = $helper->getOutputPath() . Enterprise_Support_Model_Backup::PID_FILENAME;
    $previousPid = is_file($pidPath) ? file_get_contents($pidPath) : null;
    $file = tempnam(sys_get_temp_dir(), 'maho-lock-');
    try {
        file_put_contents($pidPath, (string) getmypid());
        expect($helper->isFileLocked((string) $file))->toBeTrue();
        @unlink($pidPath);
        expect($helper->isFileLocked((string) $file))->toBeFalse();
    } finally {
        if ($previousPid !== null) {
            file_put_contents($pidPath, $previousPid);
        } else {
            @unlink($pidPath);
        }
        @unlink((string) $file);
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
