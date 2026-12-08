<?php

declare(strict_types=1);

use App\Helpers\PlayerIdentity;

$navItems = [
    ['label' => 'Home', 'path' => '/', 'exact' => true],
    ['label' => 'Games', 'path' => '/games', 'exact' => false],
    ['label' => 'Categories', 'path' => '/categories', 'exact' => false],
    ['label' => 'Leaderboard', 'path' => '/leaderboard', 'exact' => false],
];

$currentPlayer = PlayerIdentity::current();
$hasPlayer = $currentPlayer !== null;
$displayNickname = $hasPlayer ? (string) $currentPlayer['nickname'] : 'Guest Player';
$playerId = $hasPlayer ? (int) $currentPlayer['id'] : 0;
$isProfileActive = is_active_path('/profile', true);
$isHistoryActive = is_active_path('/history', true);
$logoGlyph = function_exists('pg_pixel_svg') ? pg_pixel_svg('logo-mark') : 'P';
?>
<header class="site-header" data-navbar>
    <div class="container navbar">
        <a href="<?= e(url('/')) ?>" class="navbar__brand" aria-label="Playground Home">
            <span class="navbar__logo-mark" aria-hidden="true"><?= $logoGlyph ?></span>
            <span>Playground</span>
        </a>

        <nav class="navbar__menu" aria-label="Primary navigation">
            <?php foreach ($navItems as $item): ?>
                <?php $active = is_active_path($item['path'], $item['exact']); ?>
                <a
                    href="<?= e(url($item['path'])) ?>"
                    class="navbar__link<?= $active ? ' is-active' : '' ?>"
                    <?= $active ? 'aria-current="page"' : '' ?>
                >
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="navbar__actions">
            <div class="navbar__player-wrap" data-player-menu-wrap>
                <button
                    type="button"
                    class="navbar__player-pill<?= $hasPlayer ? ' is-identified' : '' ?>"
                    data-player-trigger
                    aria-haspopup="<?= $hasPlayer ? 'menu' : 'dialog' ?>"
                    aria-expanded="false"
                    aria-controls="<?= $hasPlayer ? 'navbar-player-menu' : 'nickname-modal' ?>"
                    aria-label="<?= $hasPlayer ? 'Open player menu' : 'Set player nickname' ?>"
                >
                    <span class="navbar__player-dot" aria-hidden="true"></span>
                    <span class="navbar__player-name" data-player-nickname><?= e($displayNickname) ?></span>
                    <svg class="navbar__player-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <div
                    id="navbar-player-menu"
                    class="navbar__player-menu"
                    role="menu"
                    aria-label="Player account menu"
                    data-player-menu
                    hidden
                >
                    <div class="navbar__player-menu-head">
                        <span class="navbar__player-menu-name" data-player-nickname><?= e($displayNickname) ?></span>
                        <span class="navbar__player-menu-id" data-player-id-label>
                            <?= $hasPlayer ? 'Player #' . e((string) $playerId) : 'Guest Session' ?>
                        </span>
                    </div>
                    <a
                        href="<?= e(url('/profile')) ?>"
                        class="navbar__player-menu-item<?= $isProfileActive ? ' is-active' : '' ?>"
                        role="menuitem"
                        <?= $isProfileActive ? 'aria-current="page"' : '' ?>
                    >
                        <span>Player Profile</span>
                    </a>
                    <a
                        href="<?= e(url('/history')) ?>"
                        class="navbar__player-menu-item<?= $isHistoryActive ? ' is-active' : '' ?>"
                        role="menuitem"
                        <?= $isHistoryActive ? 'aria-current="page"' : '' ?>
                    >
                        <span>Game History</span>
                    </a>
                    <button
                        type="button"
                        class="navbar__player-menu-item"
                        role="menuitem"
                        data-open-nickname-modal
                    >
                        <span data-nickname-action-label><?= $hasPlayer ? 'Change Nickname' : 'Set Nickname' ?></span>
                    </button>
                </div>
            </div>

            <a href="<?= e(url('/games')) ?>" class="btn btn--primary btn--sm">Play Now</a>
        </div>

        <button
            type="button"
            class="navbar__toggle"
            data-navbar-toggle
            aria-expanded="false"
            aria-controls="mobile-nav-panel"
            aria-label="Toggle navigation menu"
        >
            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" class="px-svg" aria-hidden="true">
                <rect x="2" y="3" width="12" height="2"/>
                <rect x="2" y="7" width="12" height="2"/>
                <rect x="2" y="11" width="12" height="2"/>
            </svg>
        </button>
    </div>

    <div id="mobile-nav-panel" class="navbar__mobile-panel" data-navbar-panel hidden>
        <nav class="navbar__mobile-links" aria-label="Mobile navigation">
            <?php foreach ($navItems as $item): ?>
                <?php $active = is_active_path($item['path'], $item['exact']); ?>
                <a
                    href="<?= e(url($item['path'])) ?>"
                    class="navbar__link<?= $active ? ' is-active' : '' ?>"
                    <?= $active ? 'aria-current="page"' : '' ?>
                >
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
            <a
                href="<?= e(url('/profile')) ?>"
                class="navbar__link<?= $isProfileActive ? ' is-active' : '' ?>"
                <?= $isProfileActive ? 'aria-current="page"' : '' ?>
            >
                Profile
            </a>
            <a
                href="<?= e(url('/history')) ?>"
                class="navbar__link<?= $isHistoryActive ? ' is-active' : '' ?>"
                <?= $isHistoryActive ? 'aria-current="page"' : '' ?>
            >
                History
            </a>
        </nav>

        <div class="navbar__mobile-actions">
            <button type="button" class="navbar__player-pill<?= $hasPlayer ? ' is-identified' : '' ?>" data-open-nickname-modal>
                <span class="navbar__player-dot" aria-hidden="true"></span>
                <span class="navbar__player-name" data-player-nickname><?= e($displayNickname) ?></span>
            </button>
            <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Play Now</a>
        </div>
    </div>
</header>
