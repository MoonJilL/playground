<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $game
 * @var array{ranked_players: int, total_runs: int, top_score: int|null} $summary
 * @var array<int, array<string, mixed>> $podiumEntries
 * @var array<int, array<string, mixed>> $tableEntries
 * @var int $tableStartRank
 * @var int $totalPlayers
 * @var int $currentPage
 * @var int $totalPages
 * @var array<int, array<string, mixed>> $games
 * @var int $currentPlayerId
 */
$gameTitle = (string) ($game['title'] ?? 'Game');
$gameSlug = (string) ($game['slug'] ?? '');
$gameDesc = trim((string) ($game['description'] ?? ''));
$categoryName = trim((string) ($game['category_name'] ?? ''));
$thumbnail = trim((string) ($game['thumbnail'] ?? ''));

$rootPath = (string) app_config('paths.root');
$thumbExists = $thumbnail !== '' && is_file($rootPath . '/' . ltrim($thumbnail, '/'));

$sum = $summary ?? ['ranked_players' => 0, 'total_runs' => 0, 'top_score' => null];
$podium = $podiumEntries ?? [];
$rows = $tableEntries ?? [];
$startRank = (int) ($tableStartRank ?? 4);
$total = (int) ($totalPlayers ?? 0);
$page = max(1, (int) ($currentPage ?? 1));
$pages = max(1, (int) ($totalPages ?? 1));
$gameList = $games ?? [];
$viewerId = (int) ($currentPlayerId ?? 0);

$detailUrl = url('/games/' . rawurlencode($gameSlug));
$playUrl = url('/games/' . rawurlencode($gameSlug) . '/play');

$initialsOf = static function (string $nickname): string {
    $parts = preg_split('/\s+/u', trim($nickname)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $char = function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
        $initials .= function_exists('mb_strtoupper') ? mb_strtoupper($char, 'UTF-8') : strtoupper($char);
        if ((function_exists('mb_strlen') ? mb_strlen($initials, 'UTF-8') : strlen($initials)) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'P';
};

$buildPageUrl = static function (int $targetPage) use ($gameSlug): string {
    $base = url('/leaderboard/' . rawurlencode($gameSlug));
    return $targetPage <= 1 ? $base : $base . '?page=' . $targetPage;
};

$pageWindowStart = max(1, $page - 2);
$pageWindowEnd = min($pages, $page + 2);
?>

<section class="lb-hero lb-hero--game" aria-labelledby="lb-game-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite lb-hero__gem el-sprite--float el-sprite--hide-mobile">
            <?= pg_pixel_svg('earth-gem') ?>
        </span>
    </div>
    <div class="container lb-hero__container">
        <nav class="lb-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a>
            <span class="lb-breadcrumb__sep" aria-hidden="true">/</span>
            <a href="<?= e(url('/leaderboard')) ?>">Leaderboard</a>
            <span class="lb-breadcrumb__sep" aria-hidden="true">/</span>
            <span aria-current="page"><?= e($gameTitle) ?></span>
        </nav>

        <div class="lb-game-hero">
            <div class="lb-game-hero__media px-frame px-scanlines" data-hero-anim>
                <?php if ($thumbExists): ?>
                    <img
                        src="<?= e(asset($thumbnail)) ?>"
                        alt="<?= e($gameTitle) ?> artwork"
                        class="lb-game-hero__img"
                        width="480"
                        height="300"
                    >
                <?php else: ?>
                    <div class="game-placeholder" aria-hidden="true">
                        <span class="game-placeholder__title"><?= e($gameTitle) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="lb-game-hero__copy" data-hero-anim>
                <div class="lb-game-hero__badges">
                    <span class="eyebrow">Earth Realm // Game Ranks</span>
                    <?php if ($categoryName !== ''): ?>
                        <span class="badge badge--primary"><?= e($categoryName) ?></span>
                    <?php endif; ?>
                </div>

                <h1 id="lb-game-heading" class="heading-section lb-hero__title"><?= e($gameTitle) ?></h1>
                <?php if ($gameDesc !== ''): ?>
                    <p class="text-muted lb-hero__desc"><?= e($gameDesc) ?></p>
                <?php endif; ?>

                <div class="lb-hero__actions">
                    <a href="<?= e($playUrl) ?>" class="btn btn--primary">Play Now &rarr;</a>
                    <a href="<?= e($detailUrl) ?>" class="btn btn--secondary">Game Details</a>
                    <a href="<?= e(url('/leaderboard')) ?>" class="btn btn--ghost">&larr; Global Leaderboard</a>
                </div>
            </div>

            <div class="lb-game-hero__stats" data-hero-anim>
                <div class="surface-card stat-card lb-stat px-frame">
                    <span class="stat-card__label">Ranked Players</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format((int) $sum['ranked_players'])) ?></span>
                </div>
                <div class="surface-card stat-card lb-stat px-frame">
                    <span class="stat-card__label">Total Runs</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format((int) $sum['total_runs'])) ?></span>
                </div>
                <div class="surface-card stat-card lb-stat px-frame">
                    <span class="stat-card__label">Top Score</span>
                    <span class="stat-card__value pixel-num">
                        <?= $sum['top_score'] !== null ? e(number_format((int) $sum['top_score'])) : '—' ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="lb-switcher-wrap">
            <?php partial('components/leaderboard-switcher', ['games' => $gameList, 'activeSlug' => $gameSlug]); ?>
        </div>
    </div>
    <div class="px-divider lb-hero__terrain" aria-hidden="true">
        <?= pg_pixel_svg('earth-terrain-strip') ?>
    </div>
</section>

<section class="lb-section" aria-labelledby="game-standings-heading">
    <div class="container">
        <?php if ($total > 0): ?>
            <div class="lb-section__head">
                <div>
                    <span class="eyebrow">High Scores</span>
                    <h2 id="game-standings-heading" class="heading-section">
                        <?= $page === 1 ? 'Top Players' : 'Rankings — Page ' . e((string) $page) ?>
                    </h2>
                </div>
                <p class="text-sm text-muted">
                    One personal best per player. Ties favor earlier achievement, then Player ID.
                </p>
            </div>

            <?php if ($page === 1 && !empty($podium)): ?>
                <?php partial('components/leaderboard-podium', [
                    'podiumEntries' => $podium,
                    'mode' => 'game',
                    'currentPlayerId' => $viewerId,
                    'ctaUrl' => $playUrl,
                ]); ?>
            <?php endif; ?>

            <?php if (!empty($rows)): ?>
                <div class="lb-table-section">
                    <?php if ($page === 1): ?>
                        <h3 class="heading-card lb-table-heading">Other Ranked Players</h3>
                    <?php endif; ?>

                    <div class="surface-card lb-table-wrap">
                        <table class="lb-table">
                            <thead>
                                <tr>
                                    <th scope="col">Rank</th>
                                    <th scope="col">Player</th>
                                    <th scope="col">Best Score</th>
                                    <th scope="col">Runs</th>
                                    <th scope="col">Achieved</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $index => $entry): ?>
                                    <?php
                                    $rank = $startRank + $index;
                                    $pId = (int) ($entry['player_id'] ?? 0);
                                    $nickname = (string) ($entry['nickname'] ?? 'Player');
                                    $isViewer = $viewerId > 0 && $pId === $viewerId;
                                    $ts = strtotime((string) ($entry['achieved_at'] ?? '') . ' UTC');
                                    $achievedStr = $ts !== false ? gmdate('M j, Y · H:i', $ts) . ' UTC' : '—';
                                    ?>
                                    <tr class="<?= $isViewer ? 'is-viewer' : '' ?>" data-rank-row="<?= e((string) $rank) ?>">
                                        <td data-label="Rank" class="lb-rank-cell">
                                            <span class="lb-rank-num pixel-num">#<?= e((string) $rank) ?></span>
                                        </td>
                                        <td data-label="Player">
                                            <div class="lb-player-cell">
                                                <span class="lb-avatar" aria-hidden="true"><?= e($initialsOf($nickname)) ?></span>
                                                <span class="lb-player-name"><?= e($nickname) ?></span>
                                                <?php if ($isViewer): ?>
                                                    <span class="badge badge--accent">You</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td data-label="Best Score" class="lb-score-cell pixel-num">
                                            <?= e(number_format((int) ($entry['best_score'] ?? 0))) ?>
                                        </td>
                                        <td data-label="Runs">
                                            <?= e(number_format((int) ($entry['play_count'] ?? 0))) ?>
                                        </td>
                                        <td data-label="Achieved" class="text-muted">
                                            <?= e($achievedStr) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($pages > 1): ?>
                <nav class="lb-pagination" aria-label="Game leaderboard pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= e($buildPageUrl($page - 1)) ?>" class="btn btn--secondary btn--sm">&larr; Previous</a>
                    <?php else: ?>
                        <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">&larr; Previous</span>
                    <?php endif; ?>

                    <div class="lb-pagination__pages">
                        <?php for ($i = $pageWindowStart; $i <= $pageWindowEnd; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="chip is-active" aria-current="page"><?= e((string) $i) ?></span>
                            <?php else: ?>
                                <a href="<?= e($buildPageUrl($i)) ?>" class="chip"><?= e((string) $i) ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <?php if ($page < $pages): ?>
                        <a href="<?= e($buildPageUrl($page + 1)) ?>" class="btn btn--secondary btn--sm">Next &rarr;</a>
                    <?php else: ?>
                        <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">Next &rarr;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state lb-empty" data-leaderboard-empty>
                <span class="badge badge--secondary">No Scores Yet</span>
                <h2 id="game-standings-heading" class="heading-card">No high scores recorded for <?= e($gameTitle) ?></h2>
                <p class="text-muted lb-empty__desc">
                    Be the first player to finish a run and claim the #1 spot on the <?= e($gameTitle) ?> leaderboard.
                </p>
                <div class="lb-empty__actions">
                    <a href="<?= e($playUrl) ?>" class="btn btn--primary">Play <?= e($gameTitle) ?></a>
                    <a href="<?= e($detailUrl) ?>" class="btn btn--secondary">Game Details</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
