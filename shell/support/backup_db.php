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

/**
 * Find an executable by name in PATH.
 *
 * @param list<string> $names
 */
function backupFindExecutable(array $names): ?string
{
    $searchPath = getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin';
    foreach ($names as $name) {
        if (str_contains($name, '/')) {
            if (is_file($name) && is_executable($name)) {
                return $name;
            }
            continue;
        }
        foreach (explode(PATH_SEPARATOR, $searchPath) as $directory) {
            $candidate = rtrim($directory, '/') . '/' . $name;
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }
    }
    return null;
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

$tablePrefix = trim((string) ($xml->global->resources->db->table_prefix ?? ''));
$ignoredBaseTables = [
    'core_cache',
    'core_cache_option',
    'core_cache_tag',
    'core_session',
    'log_customer',
    'log_quote',
    'log_summary',
    'log_summary_type',
    'log_url',
    'log_url_info',
    'log_visitor',
    'log_visitor_info',
    'log_visitor_online',
    'enterprise_logging_event',
    'enterprise_logging_event_changes',
    'index_event',
    'index_process_event',
    'report_event',
    'report_viewed_product_index',
    'dataflow_batch_export',
    'dataflow_batch_import',
    'enterprise_support_backup',
    'enterprise_support_backup_item',
];
$sanitizedBaseTables = [
    'customer_entity',
    'customer_entity_varchar',
    'customer_address_entity',
    'customer_address_entity_varchar',
];
$classifyTable = static function (string $tableName) use ($tablePrefix, $ignoredBaseTables, $sanitizedBaseTables): string {
    $baseName = $tableName;
    if ($tablePrefix !== '' && str_starts_with($baseName, $tablePrefix)) {
        $baseName = substr($baseName, strlen($tablePrefix));
    }
    if (in_array($baseName, $ignoredBaseTables, true)) {
        return 'ignored';
    }
    if (in_array($baseName, $sanitizedBaseTables, true)) {
        return 'sanitized';
    }
    return 'normal';
};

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
    if (!extension_loaded('pdo_sqlite')) {
        backupFail('PDO SQLite extension is not loaded');
    }
    if ($checkOnly) {
        exit(0);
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
    $sanitizeValue = static function (mixed $value): mixed {
        if (is_string($value) && preg_match('/[A-Z]/i', $value)) {
            return md5($value . mt_rand());
        }
        return $value;
    };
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

        $views = $pdo->query(
            "SELECT name FROM sqlite_master WHERE type = 'view' AND name NOT LIKE 'sqlite_%' ORDER BY rowid",
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($views as $viewName) {
            $write('DROP VIEW IF EXISTS ' . $quoteIdentifier((string) $viewName) . ";\n");
        }

        foreach ($tables as $table) {
            $tableName = (string) $table['name'];
            $write('DROP TABLE IF EXISTS ' . $quoteIdentifier($tableName) . ";\n");
            if (!empty($table['sql'])) {
                $write($table['sql'] . ";\n");
            }
        }

        foreach ($tables as $table) {
            $tableName = (string) $table['name'];
            $tableKind = $classifyTable($tableName);
            if ($tableKind === 'ignored') {
                continue;
            }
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
                    if ($tableKind === 'sanitized') {
                        $value = $sanitizeValue($value);
                    }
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

if ($engine === 'mysql') {
    if (!extension_loaded('pdo_mysql')) {
        backupFail('Required PHP extension is not loaded: pdo_mysql');
    }
    $dumpBinary = backupFindExecutable(['mysqldump', 'mariadb-dump']);
    if ($dumpBinary === null) {
        backupFail('Required command not found: mysqldump');
    }
    if ($checkOnly) {
        exit(0);
    }

    $host = (string) ($connection->host ?? '');
    $port = (string) ($connection->port ?? '');
    $username = (string) ($connection->username ?? '');
    $password = (string) ($connection->password ?? '');
    $dbName = (string) ($connection->dbname ?? '');
    if ($dbName === '') {
        backupFail('MySQL database name is not configured');
    }

    try {
        $dsn = 'mysql:host=' . ($host !== '' ? $host : 'localhost') . ';dbname=' . $dbName;
        if ($port !== '') {
            $dsn .= ';port=' . $port;
        }
        $pdo = new PDO(
            $dsn,
            $username !== '' ? $username : null,
            $password !== '' ? $password : null,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $existingTables = array_flip(array_map('strval', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)));
    } catch (Throwable $e) {
        backupFail('Unable to connect to MySQL database: ' . $e->getMessage());
    }

    $ignoredTables = [];
    foreach ($ignoredBaseTables as $baseTable) {
        $candidate = $tablePrefix . $baseTable;
        if (isset($existingTables[$candidate])) {
            $ignoredTables[] = $candidate;
        }
    }
    $sanitizedTables = [];
    foreach ($sanitizedBaseTables as $baseTable) {
        $candidate = $tablePrefix . $baseTable;
        if (isset($existingTables[$candidate])) {
            $sanitizedTables[] = $candidate;
        }
    }

    $iniQuote = static fn(string $value): string => '"' . addcslashes($value, "\\\"\n\r\t") . '"';
    $iniLines = ['[client]'];
    if ($host !== '') {
        $iniLines[] = 'host=' . $iniQuote($host);
    }
    if ($port !== '') {
        $iniLines[] = 'port=' . $port;
    }
    if ($username !== '') {
        $iniLines[] = 'user=' . $iniQuote($username);
    }
    if ($password !== '') {
        $iniLines[] = 'password=' . $iniQuote($password);
    }
    $defaultsFile = tempnam(sys_get_temp_dir(), 'maho-mysql-');
    if ($defaultsFile === false || file_put_contents($defaultsFile, implode("\n", $iniLines) . "\n") === false) {
        backupFail('Unable to create temporary MySQL client configuration');
    }
    @chmod($defaultsFile, 0600);
    register_shutdown_function(static function () use ($defaultsFile): void {
        @unlink($defaultsFile);
    });

    $isGzip = str_ends_with(strtolower($outputFile), '.gz');
    $handle = $isGzip ? gzopen($outputFile, 'wb9') : fopen($outputFile, 'wb');
    if ($handle === false) {
        backupFail('Unable to open output file: ' . $outputFile);
    }
    $writeRaw = static function (string $data) use ($handle, $isGzip, $outputFile): void {
        $written = $isGzip ? gzwrite($handle, $data) : fwrite($handle, $data);
        if ($written === false) {
            throw new RuntimeException('Unable to write output file: ' . $outputFile);
        }
    };
    $baseOptions = [
        '--defaults-extra-file=' . $defaultsFile,
        '--force',
        '--triggers',
        '--single-transaction',
        '--opt',
        '--skip-lock-tables',
    ];
    $runDump = static function (array $command, callable $onLine): void {
        $errorFile = tempnam(sys_get_temp_dir(), 'maho-dump-err-');
        if ($errorFile === false) {
            throw new RuntimeException('Unable to create temporary error log');
        }
        $process = proc_open(
            $command,
            [
                0 => ['file', '/dev/null', 'r'],
                1 => ['pipe', 'w'],
                2 => ['file', $errorFile, 'w'],
            ],
            $pipes,
        );
        if (!is_resource($process)) {
            @unlink($errorFile);
            throw new RuntimeException('Unable to start MySQL dump process');
        }
        try {
            while (($line = fgets($pipes[1])) !== false) {
                $onLine($line);
            }
            fclose($pipes[1]);
            $exitCode = proc_close($process);
            $error = trim((string) @file_get_contents($errorFile));
            if ($exitCode !== 0) {
                throw new RuntimeException($error !== '' ? $error : 'MySQL dump exited with code ' . $exitCode);
            }
        } finally {
            if (is_resource($pipes[1] ?? null)) {
                fclose($pipes[1]);
            }
            @unlink($errorFile);
        }
    };
    $stripDefiner = static function (string $line): string {
        if (str_starts_with($line, 'INSERT ')) {
            return $line;
        }
        return preg_replace('/DEFINER[ ]*=[ ]*[^*]*/', '', $line) ?? $line;
    };
    $writeRawLine = static function (string $line) use ($writeRaw, $stripDefiner): void {
        $writeRaw($stripDefiner($line));
    };
    $writeSanitizedLine = static function (string $line) use ($writeRaw): void {
        if (preg_match('/^(INSERT INTO\s+\S+\s+VALUES\s+)\((.*)\);\r?\n?$/s', $line, $matches)) {
            $row = str_getcsv($matches[2], ',', "'");
            foreach ($row as $key => $field) {
                if ($field === 'NULL') {
                    continue;
                }
                if (preg_match('/[A-Z]/i', $field)) {
                    $field = md5($field . mt_rand());
                }
                $row[$key] = "'" . $field . "'";
            }
            $line = $matches[1] . '(' . implode(',', $row) . ");\n";
        } else {
            $line = preg_replace('/DEFINER[ ]*=[ ]*[^*]*/', '', $line) ?? $line;
        }
        $writeRaw($line);
    };

    try {
        if ($sanitizedTables !== []) {
            $runDump(
                array_merge([$dumpBinary], $baseOptions, ['--skip-extended-insert', $dbName], $sanitizedTables),
                $writeSanitizedLine,
            );
        }
        if ($ignoredTables !== []) {
            $runDump(
                array_merge([$dumpBinary], $baseOptions, ['--no-data', $dbName], $ignoredTables),
                $writeRawLine,
            );
        }
        $mainCommand = array_merge([$dumpBinary], $baseOptions);
        foreach (array_merge($ignoredTables, $sanitizedTables) as $excludedTable) {
            $mainCommand[] = '--ignore-table=' . $dbName . '.' . $excludedTable;
        }
        $mainCommand[] = $dbName;
        $runDump($mainCommand, $writeRawLine);
    } catch (Throwable $e) {
        if ($isGzip) {
            @gzclose($handle);
        } else {
            @fclose($handle);
        }
        @unlink($outputFile);
        backupFail('Database dump failed: ' . $e->getMessage());
    }

    if ($isGzip) {
        gzclose($handle);
    } else {
        fclose($handle);
    }
    @unlink($defaultsFile);
    exit(0);
}

if ($engine === 'pgsql') {
    if ($checkOnly) {
        if (!extension_loaded('pdo_pgsql')) {
            backupFail('Required PHP extension is not loaded: pdo_pgsql');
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
