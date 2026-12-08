<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $games
 * @var string $activeSlug
 */
$gameList = $games ?? [];
$currentSlug = $activeSlug ?? '';
?>
<nav class="lb-switcher" aria-label="Leaderboard filter by game">
    <a
        href="<?= e(url('/leaderboard')) ?>"
        class="chip<?= $currentSlug === '' ? ' is-active' : '' ?>"
        <?= $currentSlug === '' ? 'aria-current="page"' : '' ?>
    >
        <span>Global Rankings</span>
    </a>

    <?php foreach ($gameList as $item): ?>
        <?php
        $itemSlug = (string) ($item['slug'] ?? '');
        $itemTitle = (string) ($item['title'] ?? 'Game');
        $playerCount = (int) ($item['player_count'] ?? 0);
        $isActive = ($currentSlug !== '' && $currentSlug === $itemSlug);
        ?>
        <a
            href="<?= e(url('/leaderboard/' . rawurlencode($itemSlug))) ?>"
            class="chip<?= $isActive ? ' is-active' : '' ?>"
            <?= $isActive ? 'aria-current="page"' : '' ?>
        >
            <span><?= e($itemTitle) ?></span>
            <?php if ($playerCount > 0): ?>
                <span class="chip__count"><?= e((string) $playerCount) ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
