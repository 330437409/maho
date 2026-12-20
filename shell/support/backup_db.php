<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

/**
 * Dump the configured database to a SQL script (optionally gzip-compressed).
 *
 * Supports SQLite natively through PDO so the Support backup feature works
 * without the sqlite3 command-line binary. Other engines delegate to the Maho
 * db:export CLI command.
 */

function backupOutput(string $message): void
{
    fwrite(STDOUT, $message . "\n");
}

function backupFail(string $message): never
{
    backupOutput('ERROR: ' . $message);
    exit(1);
}

$args = array_slice($_SERVER['argv'] ?? [], 1);
$checkOnly = false;
if (($args[0] ?? '') === '--check') {
    $checkOnly = true;
    array_shift($args);
}

$baseDir = $args[0] ?? '';
$configFile = $args[1] ?? '';
$outputFile = $args[2] ?? '';

if ($baseDir === '' || $configFile === '' || (!$checkOnly && $outputFile === '')) {
    backupFail('Usage: backup_db.php [--check] <base-dir> <local.xml> <output-file>');
}
if (!is_readable($configFile)) {
    backupFail('Cannot read configuration file: ' . $configFile);
}

libxml_use_internal_errors(true);
$xml = simplexml_load_file($configFile);
if ($xml === false) {
    $errors = array_map(static fn(LibXMLError $error): string => trim($error->message), libxml_get_errors());
    backupFail('Unable to parse configuration file: ' . implode('; ', $errors));
}

$connection = null;
$resources = $xml->global->resources ?? null;
if ($resources !== null) {
    if (isset($resources->default_setup->connection)) {
        $connection = $resources->default_setup->connection;
    } else {
        foreach ($resources->children() as $resource) {
            if (isset($resource->connection)) {
                $connection = $resource->connection;
                break;
            }
        }
    }
}
if ($connection === null) {
    backupFail('Unable to find a database connection in ' . $configFile);
}

$engine = strtolower(trim((string) ($connection->engine ?? '')));
$model = strtolower(trim((string) ($connection->model ?? '')));
$type = strtolower(trim((string) ($connection->type ?? '')));
if ($engine === '') {
    if (str_contains($model, 'sqlite') || str_contains($type, 'sqlite')) {
        $engine = 'sqlite';
    } elseif (str_contains($model, 'mysql') || str_contains($type, 'mysql')) {
        $engine = 'mysql';
    } elseif (str_contains($model, 'pgsql') || str_contains($model, 'postgres') || str_contains($type, 'pgsql')) {
        $engine = 'pgsql';
    }
}

if ($engine === 'sqlite') {
    $path = (string) ($connection->path ?? '');
    if ($path === '') {
        $path = (string) ($connection->dbname ?? '');
    }
    if ($path === '' || $path === ':memory:') {
        backupFail('SQLite database path is not configured');
    }
    if ($path[0] !== '/') {
        $candidates = [
            rtrim($baseDir, '/') . '/var/db/' . ltrim($path, '/'),
            rtrim($baseDir, '/') . '/' . ltrim($path, '/'),
        ];
        $resolved = $path;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $resolved = $candidate;
                break;
            }
        }
        if (!is_file($resolved)) {
            $resolved = $candidates[0];
        }
        $path = $resolved;
    }
    if (!is_file($path) || !is_readable($path)) {
        backupFail('SQLite database is not readable: ' . $path);
    }
    if ($checkOnly) {
        exit(0);
    }
    if (!extension_loaded('pdo_sqlite')) {
        backupFail('PDO SQLite extension is not loaded');
    }

    try {
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
    } catch (Throwable $e) {
        backupFail('Unable to open SQLite database: ' . $e->getMessage());
    }

    $isGzip = str_ends_with(strtolower($outputFile), '.gz');
    $handle = $isGzip ? gzopen($outputFile, 'wb9') : fopen($outputFile, 'wb');
    if ($handle === false) {
        backupFail('Unable to open output file: ' . $outputFile);
    }

    $write = static function (string $data) use ($handle, $isGzip, $outputFile): void {
        $written = $isGzip ? gzwrite($handle, $data) : fwrite($handle, $data);
        if ($written === false) {
            backupFail('Unable to write output file: ' . $outputFile);
        }
    };
    $quoteIdentifier = static fn(string $identifier): string => '"' . str_replace('"', '""', $identifier) . '"';
    $quoteValue = static function (mixed $value) use ($pdo): string {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return is_float($value) && !is_finite($value) ? 'NULL' : (string) $value;
        }
        $string = is_resource($value) ? (string) stream_get_contents($value) : (string) $value;
        if (str_contains($string, "\0")) {
            return "X'" . bin2hex($string) . "'";
        }
        return $pdo->quote($string);
    };

    try {
        $write("PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n");

        $tables = $pdo->query(
            "SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY rowid",
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tables as $table) {
            if (!empty($table['sql'])) {
                $write($table['sql'] . ";\n");
            }
        }

        foreach ($tables as $table) {
            $tableName = (string) $table['name'];
            $columnRows = $pdo->query('PRAGMA table_xinfo(' . $quoteIdentifier($tableName) . ')')->fetchAll(PDO::FETCH_ASSOC);
            $columns = [];
            foreach ($columnRows as $columnRow) {
                if ((int) ($columnRow['hidden'] ?? 0) === 0) {
                    $columns[] = (string) $columnRow['name'];
                }
            }
            if ($columns === []) {
                continue;
            }
            $quotedColumns = array_map($quoteIdentifier, $columns);
            $columnList = implode(', ', $quotedColumns);
            $result = $pdo->query('SELECT ' . $columnList . ' FROM ' . $quoteIdentifier($tableName));
            $batch = [];
            $batchSize = 50;
            $flush = static function (array $rows) use ($write, $quoteIdentifier, $tableName, $columnList): void {
                if ($rows === []) {
                    return;
                }
                $write(
                    'INSERT INTO ' . $quoteIdentifier($tableName) . ' (' . $columnList . ') VALUES '
                    . implode(',', $rows) . ";\n",
                );
            };
            while (($row = $result->fetch(PDO::FETCH_NUM)) !== false) {
                $values = [];
                foreach ($row as $value) {
                    $values[] = $quoteValue($value);
                }
                $batch[] = '(' . implode(',', $values) . ')';
                if (count($batch) >= $batchSize) {
                    $flush($batch);
                    $batch = [];
                }
            }
            $flush($batch);
        }

        $objects = $pdo->query(
            "SELECT sql FROM sqlite_master WHERE type IN ('index', 'trigger', 'view') AND sql IS NOT NULL ORDER BY rowid",
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($objects as $sql) {
            $write($sql . ";\n");
        }

        $write("COMMIT;\nPRAGMA foreign_keys=ON;\n");
    } catch (Throwable $e) {
        if ($isGzip) {
            gzclose($handle);
        } else {
            fclose($handle);
        }
        @unlink($outputFile);
        backupFail('Database dump failed: ' . $e->getMessage());
    }

    if ($isGzip) {
        gzclose($handle);
    } else {
        fclose($handle);
    }
    exit(0);
}

if ($engine === 'mysql' || $engine === 'pgsql') {
    if ($checkOnly) {
        $extension = $engine === 'mysql' ? 'pdo_mysql' : 'pdo_pgsql';
        if (!extension_loaded($extension)) {
            backupFail('Required PHP extension is not loaded: ' . $extension);
        }
        exit(0);
    }
    chdir($baseDir);
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($baseDir . '/maho')
        . ' db:export ' . escapeshellarg($outputFile) . ' --force';
    passthru($command, $exitCode);
    exit($exitCode === 0 ? 0 : 1);
}

backupFail('Unsupported database engine: ' . ($engine !== '' ? $engine : '<unknown>'));
