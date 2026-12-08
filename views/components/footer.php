<?php

declare(strict_types=1);

$themeSlug = $elementTheme ?? 'fire';
$elementLabels = [
    'fire' => 'FIRE // ARCADE',
    'water' => 'WATER // DISCOVERY',
    'earth' => 'EARTH // CHAMPIONSHIP',
    'air' => 'AIR // CATEGORIES',
    'light' => 'LIGHT // PLAYER ID',
];
$elementTag = $elementLabels[$themeSlug] ?? 'PLAYGROUND PIXEL';
$logoGlyph = function_exists('pg_pixel_svg') ? pg_pixel_svg('logo-mark') : 'P';
?>
<footer class="site-footer">
    <div class="site-footer__strip" aria-hidden="true"></div>
    <div class="container site-footer__inner">
        <div class="footer__grid">
            <div class="footer__brand">
                <a href="<?= e(url('/')) ?>" class="navbar__brand">
                    <span class="navbar__logo-mark" aria-hidden="true"><?= $logoGlyph ?></span>
                    <span>Playground</span>
                </a>
                <p class="footer__desc">
                    Browser-first 2D pixel mini-gaming platform. Play, explore, and compete across five elemental realms.
                </p>
            </div>

            <nav class="footer__nav" aria-label="Footer navigation">
                <a href="<?= e(url('/')) ?>" class="footer__link">Home</a>
                <a href="<?= e(url('/games')) ?>" class="footer__link">Games</a>
                <a href="<?= e(url('/categories')) ?>" class="footer__link">Categories</a>
                <a href="<?= e(url('/leaderboard')) ?>" class="footer__link">Leaderboard</a>
                <a href="<?= e(url('/profile')) ?>" class="footer__link">Profile</a>
                <a href="<?= e(url('/history')) ?>" class="footer__link">History</a>
            </nav>
        </div>

        <div class="footer__bottom">
            <p>&copy; <?= e((string) gmdate('Y')) ?> Playground. All rights reserved.</p>
            <p class="footer__element-tag"><?= e($elementTag) ?></p>
        </div>
    </div>
</footer>
