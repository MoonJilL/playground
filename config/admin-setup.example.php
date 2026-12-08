<?php

declare(strict_types=1);

/**
 * One-time CEO Admin Setup Token Configuration (Template)
 *
 * Copy this file to `config/admin-setup.local.php` (gitignored) when deploying
 * an empty database without an admin account, or set the
 * `PLAYGROUND_ADMIN_SETUP_TOKEN` environment variable.
 *
 * Generate a token hash with:
 *   php -r "echo hash('sha256', 'YOUR_RANDOM_SETUP_TOKEN') . PHP_EOL;"
 *
 * Once the first CEO admin account is created via `/admin/setup`,
 * remove `config/admin-setup.local.php` (or unset the env var).
 */
return [
    'token_hash' => '',
];
