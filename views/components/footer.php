<?php

declare(strict_types=1);
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer__grid">
            <div class="footer__brand">
                <a href="<?= e(url('/')) ?>" class="navbar__brand">
                    <span class="navbar__logo-mark" aria-hidden="true">P</span>
                    <span>Playground</span>
                </a>
                <p class="footer__desc">
                    Web-based 2D mini gaming platform. Play, explore, and compete directly in your browser.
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
            <p>Browser-first 2D Mini Gaming Platform</p>
        </div>
    </div>
</footer>
