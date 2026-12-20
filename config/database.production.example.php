<?php

declare(strict_types=1);

/**
 * Production database configuration template for InfinityFree.
 *
 * TEMPLATE ONLY — jangan upload file ini ke server dan jangan pernah
 * meng-commit kredensial asli ke repository.
 *
 * Saat deployment, buat file server `config/database.local.php` secara manual
 * melalui InfinityFree File Manager menggunakan nilai di bawah, lalu ganti
 * placeholder password dengan password database asli dari control panel.
 * Loader aplikasi (`config/database.php`) membaca `config/database.local.php`.
 */
return [
    'host' => 'sql307.infinityfree.com',
    'port' => '3306',
    'database' => 'if0_43270392_playground',
    'username' => 'if0_43270392',
    'password' => 'ISI_PASSWORD_DATABASE_DARI_CONTROL_PANEL',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
