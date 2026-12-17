<?php

declare(strict_types=1);

/**
 * Load database configuration from `config/database.local.php` (gitignored)
 * or environment variables without storing credentials in the repository.
 *
 * @return array<string, string>
 */
function db_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $defaults = [
        'host' => getenv('PLAYGROUND_DB_HOST') !== false ? (string) getenv('PLAYGROUND_DB_HOST') : '127.0.0.1',
        'port' => getenv('PLAYGROUND_DB_PORT') !== false ? (string) getenv('PLAYGROUND_DB_PORT') : '3306',
        'database' => getenv('PLAYGROUND_DB_NAME') !== false ? (string) getenv('PLAYGROUND_DB_NAME') : '',
        'username' => getenv('PLAYGROUND_DB_USER') !== false ? (string) getenv('PLAYGROUND_DB_USER') : '',
        'password' => getenv('PLAYGROUND_DB_PASS') !== false ? (string) getenv('PLAYGROUND_DB_PASS') : '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ];

    $localFile = __DIR__ . '/database.local.php';
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            $defaults = array_merge($defaults, $local);
        }
    }

    $config = $defaults;

    return $config;
}

/**
 * Get shared PDO database connection configured for UTF-8 (utf8mb4) and UTC timezone.
 *
 * @throws RuntimeException When configuration is missing or connection fails.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = db_config();

    if ($cfg['host'] === '' || $cfg['database'] === '' || $cfg['username'] === '') {
        throw new RuntimeException(
            'Database configuration is incomplete. Copy config/database.example.php to config/database.local.php or set PLAYGROUND_DB_* environment variables.'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['database'],
        $cfg['charset']
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // Phase 7: the connection init command already applies the UTC time zone,
    // so the extra round-trip below was redundant on every request. Keep a
    // fallback for the (theoretical) case where the driver constant is
    // unavailable, so the UTC guarantee never depends on it.
    $initCommandApplied = false;
    if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
        $options[PDO::MYSQL_ATTR_INIT_COMMAND] = sprintf(
            "SET NAMES %s COLLATE %s, time_zone = '+00:00'",
            $cfg['charset'],
            $cfg['collation']
        );
        $initCommandApplied = true;
    }

    try {
        $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $options);
        if (!$initCommandApplied) {
            $pdo->exec("SET time_zone = '+00:00'");
        }
    } catch (PDOException $exception) {
        error_log('[Playground DB] Connection error: ' . $exception->getMessage());
        throw new RuntimeException('Unable to connect to the database.');
    }

    return $pdo;
}
