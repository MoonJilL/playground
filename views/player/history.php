<?php

declare(strict_types=1);

/**
 * @var array<string, mixed>|null $player
 * @var array<int, array<string, mixed>> $history
 * @var int $totalEntries
 * @var int $currentPage
 * @var int $totalPages
 * @var int $perPage
 * @var array<string, mixed>|null $flash
 */
$playerData = $player ?? null;
$flashData = isset($flash) && is_array($flash) ? $flash : null;

if ($playerData === null) {
    partial('components/player-onboarding', [
        'redirectTo' => '/history',
        'flash' => $flashData,
        'heading' => 'Who are you, Player?',
        'subheading' => 'Create your guest nickname first to track and browse your personal game history.',
    ]);
    return;
}

$playerId = (int) ($playerData['id'] ?? 0);
$nickname = (string) ($playerData['nickname'] ?? 'Player');
$entries = $history ?? [];
$total = (int) ($totalEntries ?? 0);
$page = max(1, (int) ($currentPage ?? 1));
$pages = max(1, (int) ($totalPages ?? 1));
$limit = max(1, (int) ($perPage ?? 12));

$startItem = $total > 0 ? (($page - 1) * $limit) + 1 : 0;
$endItem = $total > 0 ? min($total, $startItem + count($entries) - 1) : 0;

$buildHistoryPageUrl = static function (int $targetPage): string {
    if ($targetPage <= 1) {
        return url('/history');
    }
    return url('/history') . '?page=' . $targetPage;
};

$pageWindowStart = max(1, $page - 2);
$pageWindowEnd = min($pages, $page + 2);
?>

<section class="player-hero" aria-labelledby="history-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite player-hero__sun el-sprite--drift el-sprite--hide-mobile">
            <?= pg_pixel_svg('light-sun') ?>
        </span>
        <span class="el-sprite player-hero__spark-1 el-sprite--twinkle el-sprite--hide-mobile">
            <?= pg_pixel_svg('light-spark') ?>
        </span>
        <span class="el-sprite player-hero__beam el-sprite--float-slow el-sprite--hide-tablet">
            <?= pg_pixel_svg('light-beam') ?>
        </span>
    </div>
    <div class="container player-hero__container">
        <div class="player-hero__card" data-hero-anim>
            <div class="player-hero__copy">
                <span class="el-badge">
                    <span class="el-badge__dot" aria-hidden="true"></span>
                    <span>Light Realm // Match Log</span>
                </span>
                <h1 id="history-heading" class="heading-section player-hero__name">Game History</h1>
                <p class="text-sm text-muted">
                    Recorded sessions for <strong data-player-nickname><?= e($nickname) ?></strong>
                    (<span data-player-id-badge>Player #<?= e((string) $playerId) ?></span>)
                </p>
            </div>

            <div class="player-hero__actions">
                <span class="badge badge--primary"><?= e(number_format($total)) ?> Total Runs</span>
                <a href="<?= e(url('/profile')) ?>" class="btn btn--secondary">Profile</a>
                <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Play Games</a>
            </div>
        </div>

        <nav class="player-subnav" aria-label="Player sections">
            <a href="<?= e(url('/profile')) ?>" class="player-subnav__link">Profile Overview</a>
            <a href="<?= e(url('/history')) ?>" class="player-subnav__link is-active" aria-current="page">Game History</a>
        </nav>
    </div>
</section>

<section class="player-section" aria-label="Recorded games list">
    <div class="container">
        <?php if ($total > 0): ?>
            <div class="history-toolbar">
                <p class="text-sm text-muted">
                    Showing <strong><?= e((string) $startItem) ?>&ndash;<?= e((string) $endItem) ?></strong> of
                    <strong><?= e(number_format($total)) ?></strong> recorded runs
                </p>
                <?php if ($pages > 1): ?>
                    <p class="text-sm text-muted">Page <?= e((string) $page) ?> of <?= e((string) $pages) ?></p>
                <?php endif; ?>
            </div>

            <div class="surface-card history-table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">Game</th>
                            <th scope="col">Category</th>
                            <th scope="col">Score</th>
                            <th scope="col">Duration</th>
                            <th scope="col">Date Played</th>
                            <th scope="col" class="history-table__action-col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $entry): ?>
                            <?php
                            $gameTitle = (string) ($entry['game_title'] ?? 'Game');
                            $gameSlug = (string) ($entry['game_slug'] ?? '');
                            $categoryName = trim((string) ($entry['category_name'] ?? ''));
                            $isActiveGame = (int) ($entry['game_is_active'] ?? 0) === 1;
                            $scoreVal = (int) ($entry['score'] ?? 0);
                            $durationVal = (int) ($entry['duration_seconds'] ?? 0);
                            $createdRaw = (string) ($entry['created_at'] ?? '');
                            $ts = $createdRaw !== '' ? strtotime($createdRaw . ' UTC') : false;
                            $dateLabel = $ts !== false ? gmdate('M j, Y · H:i', $ts) . ' UTC' : '—';
                            ?>
                            <tr>
                                <td data-label="Game">
                                    <?php if ($isActiveGame): ?>
                                        <a href="<?= e(url('/games/' . rawurlencode($gameSlug))) ?>" class="history-game-link">
                                            <?= e($gameTitle) ?>
                                        </a>
                                    <?php else: ?>
                                        <span><?= e($gameTitle) ?></span>
                                        <span class="badge badge--neutral">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Category">
                                    <?php if ($categoryName !== ''): ?>
                                        <span class="badge badge--neutral"><?= e($categoryName) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Score" class="history-score pixel-num">
                                    <?= e(number_format($scoreVal)) ?>
                                </td>
                                <td data-label="Duration">
                                    <?= e(format_duration($durationVal)) ?>
                                </td>
                                <td data-label="Date Played" class="text-muted">
                                    <?= e($dateLabel) ?>
                                </td>
                                <td data-label="Action" class="history-table__action-cell">
                                    <?php if ($isActiveGame): ?>
                                        <a href="<?= e(url('/games/' . rawurlencode($gameSlug))) ?>" class="btn btn--ghost btn--sm">
                                            Details
                                        </a>
                                    <?php else: ?>
                                        <span class="text-caption">Unavailable</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="history-pagination" aria-label="History pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= e($buildHistoryPageUrl($page - 1)) ?>" class="btn btn--secondary btn--sm">
                            &larr; Previous
                        </a>
                    <?php else: ?>
                        <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">
                            &larr; Previous
                        </span>
                    <?php endif; ?>

                    <div class="history-pagination__pages">
                        <?php for ($i = $pageWindowStart; $i <= $pageWindowEnd; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="chip is-active" aria-current="page"><?= e((string) $i) ?></span>
                            <?php else: ?>
                                <a href="<?= e($buildHistoryPageUrl($i)) ?>" class="chip"><?= e((string) $i) ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <?php if ($page < $pages): ?>
                        <a href="<?= e($buildHistoryPageUrl($page + 1)) ?>" class="btn btn--secondary btn--sm">
                            Next &rarr;
                        </a>
                    <?php else: ?>
                        <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">
                            Next &rarr;
                        </span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state player-empty" data-history-empty>
                <span class="badge badge--secondary">No History Yet</span>
                <h2 class="heading-card">No recorded games yet</h2>
                <p class="text-muted player-empty__desc">
                    You have not completed any recorded runs yet. Pick a game and start playing to see your scores, duration, and match timeline here.
                </p>
                <div class="player-empty__actions">
                    <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Browse Games</a>
                    <a href="<?= e(url('/profile')) ?>" class="btn btn--secondary">Back to Profile</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
