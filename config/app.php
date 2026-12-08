<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$detectedBasePath = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\')
    ? ''
    : rtrim($scriptDir, '/');

$config = [
    'name' => 'Playground',
    'tagline' => 'Web-based 2D Mini Gaming Platform',
    'env' => getenv('PLAYGROUND_ENV') ?: 'local',
    'debug' => filter_var(getenv('PLAYGROUND_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'UTC',
    'base_path' => getenv('PLAYGROUND_BASE_PATH') !== false
        ? rtrim((string) getenv('PLAYGROUND_BASE_PATH'), '/')
        : $detectedBasePath,
    'paths' => [
        'root' => $rootPath,
        'app' => $rootPath . '/app',
        'config' => $rootPath . '/config',
        'routes' => $rootPath . '/routes',
        'views' => $rootPath . '/views',
        'games' => $rootPath . '/games',
        'public' => $rootPath . '/public',
    ],
    'cookies' => [
        'guest_name' => 'pg_guest_token',
        'guest_lifetime' => 60 * 60 * 24 * 180, // 180 days
        'admin_name' => 'pg_admin_session',
        'admin_lifetime' => 60 * 60 * 8, // 8 hours
        'samesite' => 'Lax',
    ],
    'admin_setup' => [
        'token_env' => 'PLAYGROUND_ADMIN_SETUP_TOKEN',
        'local_file' => $rootPath . '/config/admin-setup.local.php',
    ],
    'vendor' => [
        'gsap_version' => '3.12.5',
        'phaser_version' => '3.80.1',
    ],
];

$localConfigFile = __DIR__ . '/app.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $config = array_replace_recursive($config, $localConfig);
    }
}

return $config;
