<?php

declare(strict_types=1);

$title = $pageTitle ?? 'Admin — ' . app_config('name');
$extraStyles = isset($pageStyles) && is_array($pageStyles) ? $pageStyles : [];
$extraScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$adminData = isset($admin) && is_array($admin) ? $admin : [];
$adminName = (string) ($adminData['display_name'] ?? 'CEO');
$adminRole = (string) ($adminData['role'] ?? 'CEO');
$flashData = isset($flash) && is_array($flash) ? $flash : null;

$navItems = [
    ['label' => 'Dashboard', 'path' => '/admin', 'exact' => true],
    ['label' => 'Games', 'path' => '/admin/games', 'exact' => false],
    ['label' => 'Categories', 'path' => '/admin/categories', 'exact' => false],
    ['label' => 'Players', 'path' => '/admin/players', 'exact' => false],
    ['label' => 'Scores', 'path' => '/admin/scores', 'exact' => false],
    ['label' => 'Reviews', 'path' => '/admin/reviews', 'exact' => false],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?></title>

    <link rel="icon" href="<?= e(url('/public/favicon.ico')) ?>" sizes="any">
    <link rel="icon" href="<?= e(url('/public/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <?php foreach ($extraStyles as $stylePath): ?>
        <link rel="stylesheet" href="<?= e(asset((string) $stylePath)) ?>">
    <?php endforeach; ?>
</head>
<body class="admin-body" data-base-url="<?= e(base_path()) ?>">
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar aria-label="Admin navigation">
            <div class="admin-sidebar__brand">
                <a href="<?= e(url('/admin')) ?>" class="admin-brand">
                    <span class="admin-brand__mark" aria-hidden="true"><?= function_exists('pg_pixel_svg') ? pg_pixel_svg('logo-mark') : 'P' ?></span>
                    <span class="admin-brand__copy">
                        <strong>Playground</strong>
                        <span>Control Center</span>
                    </span>
                </a>
                <button
                    type="button"
                    class="btn btn--ghost btn--icon admin-sidebar__close"
                    data-admin-sidebar-close
                    aria-label="Close sidebar"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <nav class="admin-nav">
                <?php foreach ($navItems as $item): ?>
                    <?php $active = is_active_path($item['path'], $item['exact']); ?>
                    <a
                        href="<?= e(url($item['path'])) ?>"
                        class="admin-nav__link<?= $active ? ' is-active' : '' ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>
                    >
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="admin-sidebar__footer">
                <a href="<?= e(url('/')) ?>" class="admin-nav__link admin-nav__link--subtle">
                    <span>Public Site &rarr;</span>
                </a>

                <form method="post" action="<?= e(url('/admin/logout')) ?>">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <button type="submit" class="btn btn--secondary btn--sm btn--block">Sign Out</button>
                </form>
            </div>
        </aside>

        <div class="admin-backdrop" data-admin-backdrop hidden></div>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar__left">
                    <button
                        type="button"
                        class="btn btn--secondary btn--icon admin-topbar__toggle"
                        data-admin-sidebar-toggle
                        aria-expanded="false"
                        aria-controls="admin-sidebar"
                        aria-label="Open sidebar navigation"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="admin-topbar__role">
                        <span class="badge badge--primary"><?= e($adminRole) ?></span>
                        <span class="admin-topbar__name"><?= e($adminName) ?></span>
                    </div>
                </div>

                <div class="admin-topbar__right">
                    <a href="<?= e(url('/games')) ?>" class="btn btn--ghost btn--sm">Catalog</a>
                    <form method="post" action="<?= e(url('/admin/logout')) ?>" class="admin-topbar__logout">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn btn--secondary btn--sm">Sign Out</button>
                    </form>
                </div>
            </header>

            <main id="main-content" class="admin-main">
                <?php if ($flashData !== null && !empty($flashData['message'])): ?>
                    <div
                        class="alert <?= ($flashData['type'] ?? '') === 'success' ? 'alert--success' : 'alert--danger' ?> admin-flash"
                        role="status"
                    >
                        <?= e((string) $flashData['message']) ?>
                    </div>
                <?php endif; ?>

                <?= $content ?? '' ?>
            </main>
        </div>
    </div>

    <!-- Reusable Confirmation Modal for Destructive Operations -->
    <div
        class="modal-backdrop"
        id="admin-confirm-modal"
        data-admin-confirm-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="admin-confirm-title"
        hidden
    >
        <div class="modal admin-confirm-modal">
            <span class="badge badge--danger">Confirm Action</span>
            <h2 id="admin-confirm-title" class="heading-card" data-confirm-heading>Are you sure?</h2>
            <p class="text-sm text-muted" data-confirm-body>This action cannot be undone.</p>

            <div class="admin-confirm-modal__actions">
                <button type="button" class="btn btn--secondary" data-confirm-cancel>Cancel</button>
                <button type="button" class="btn btn--danger" data-confirm-accept>Confirm</button>
            </div>
        </div>
    </div>

    <?php foreach ($extraScripts as $scriptPath): ?>
        <script type="module" src="<?= e(asset((string) $scriptPath)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
