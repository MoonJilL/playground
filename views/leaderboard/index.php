<?php

declare(strict_types=1);

/**
 * @var array{ranked_players: int, total_runs: int, active_games: int} $summary
 * @var array<int, array<string, mixed>> $podiumEntries
 * @var array<int, array<string, mixed>> $tableEntries
 * @var int $tableStartRank
 * @var int $totalPlayers
 * @var int $currentPage
 * @var int $totalPages
 * @var array<int, array<string, mixed>> $games
 * @var int $currentPlayerId
 */
$sum = $summary ?? ['ranked_players' => 0, 'total_runs' => 0, 'active_games' => 0];
$podium = $podiumEntries ?? [];
$rows = $tableEntries ?? [];
$startRank = (int) ($tableStartRank ?? 4);
$total = (int) ($totalPlayers ?? 0);
$page = max(1, (int) ($currentPage ?? 1));
$pages = max(1, (int) ($totalPages ?? 1));
$gameList = $games ?? [];
$viewerId = (int) ($currentPlayerId ?? 0);

$rootPath = (string) app_config('paths.root');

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

$buildPageUrl = static function (int $targetPage): string {
    return $targetPage <= 1 ? url('/leaderboard') : url('/leaderboard') . '?page=' . $targetPage;
};

$pageWindowStart = max(1, $page - 2);
$pageWindowEnd = min($pages, $page + 2);
?>

<section class="lb-hero" aria-labelledby="lb-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite lb-hero__tree el-sprite--hide-mobile">
            <?= pg_pixel_svg('earth-tree') ?>
        </span>
        <span class="el-sprite lb-hero__gem el-sprite--float el-sprite--hide-tablet">
            <?= pg_pixel_svg('earth-gem') ?>
        </span>
    </div>
    <div class="container lb-hero__container">
        <div class="lb-hero__grid">
            <div class="lb-hero__copy" data-hero-anim>
                <span class="el-badge">
                    <span class="el-badge__dot" aria-hidden="true"></span>
                    <span>Earth Realm // Championship</span>
                </span>
                <h1 id="lb-heading" class="heading-section lb-hero__title">Global Leaderboard</h1>
                <p class="text-lead lb-hero__desc">
                    Global rankings sum each player's personal best score across every active game on Playground.
                </p>
                <div class="lb-hero__actions">
                    <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Play Games</a>
                    <a href="<?= e(url('/profile')) ?>" class="btn btn--secondary">My Profile</a>
                </div>
            </div>

            <div class="lb-hero__stats" data-hero-anim>
                <div class="surface-card stat-card lb-stat px-frame">
                    <span class="stat-card__label">Ranked Players</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format((int) $sum['ranked_players'])) ?></span>
                </div>
                <div class="surface-card stat-card lb-stat px-frame">
                    <span class="stat-card__label">Active Runs</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format((int) $sum['total_runs'])) ?></span>
                </div>
                <div class="surface-card stat-card lb-stat px-frame">
                    <span class="stat-card__label">Active Games</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format((int) $sum['active_games'])) ?></span>
                </div>
            </div>
        </div>

        <div class="lb-switcher-wrap">
            <?php partial('components/leaderboard-switcher', ['games' => $gameList, 'activeSlug' => '']); ?>
        </div>
    </div>
    <div class="px-divider lb-hero__terrain" aria-hidden="true">
        <?= pg_pixel_svg('earth-terrain-strip') ?>
    </div>
</section>

<section class="lb-section" aria-labelledby="global-standings-heading">
    <div class="container">
        <?php if ($total > 0): ?>
            <div class="lb-section__head">
                <div>
                    <span class="eyebrow">Standings</span>
                    <h2 id="global-standings-heading" class="heading-section">
                        <?= $page === 1 ? 'Top Champions' : 'Rankings — Page ' . e((string) $page) ?>
                    </h2>
                </div>
                <p class="text-sm text-muted">
                    Ties are broken by earlier achievement time, then Player ID.
                </p>
            </div>

            <?php if ($page === 1 && !empty($podium)): ?>
                <?php partial('components/leaderboard-podium', [
                    'podiumEntries' => $podium,
                    'mode' => 'global',
                    'currentPlayerId' => $viewerId,
                    'ctaUrl' => url('/games'),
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
                                    <th scope="col">Total Best Score</th>
                                    <th scope="col">Games Played</th>
                                    <th scope="col">Total Runs</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $index => $entry): ?>
                                    <?php
                                    $rank = $startRank + $index;
                                    $pId = (int) ($entry['player_id'] ?? 0);
                                    $nickname = (string) ($entry['nickname'] ?? 'Player');
                                    $isViewer = $viewerId > 0 && $pId === $viewerId;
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
                                        <td data-label="Total Best Score" class="lb-score-cell pixel-num">
                                            <?= e(number_format((int) ($entry['total_best_score'] ?? 0))) ?>
                                        </td>
                                        <td data-label="Games Played">
                                            <?= e(number_format((int) ($entry['games_played'] ?? 0))) ?>
                                        </td>
                                        <td data-label="Total Runs" class="text-muted">
                                            <?= e(number_format((int) ($entry['total_plays'] ?? 0))) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($pages > 1): ?>
                <nav class="lb-pagination" aria-label="Leaderboard pagination">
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
                <span class="badge badge--secondary">No Rankings Yet</span>
                <h2 id="global-standings-heading" class="heading-card">The Global Leaderboard is waiting for its first champion</h2>
                <p class="text-muted lb-empty__desc">
                    No active game scores have been recorded in the database yet. Pick a game below and set the first record.
                </p>
                <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Explore Games</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($gameList)): ?>
    <section class="lb-section lb-section--soft" aria-labelledby="game-leaderboards-heading">
        <div class="container">
            <div class="lb-section__head">
                <div>
                    <span class="eyebrow">Per-Game Rankings</span>
                    <h2 id="game-leaderboards-heading" class="heading-section">Browse Game Leaderboards</h2>
                </div>
                <a href="<?= e(url('/games')) ?>" class="btn btn--ghost btn--sm">All Games &rarr;</a>
            </div>

            <div class="grid grid--3 lb-games-grid">
                <?php foreach ($gameList as $gItem): ?>
                    <?php
                    $gSlug = (string) ($gItem['slug'] ?? '');
                    $gTitle = (string) ($gItem['title'] ?? 'Game');
                    $gCat = trim((string) ($gItem['category_name'] ?? ''));
                    $gThumb = trim((string) ($gItem['thumbnail'] ?? ''));
                    $gThumbExists = $gThumb !== '' && is_file($rootPath . '/' . ltrim($gThumb, '/'));
                    $gPlayers = (int) ($gItem['player_count'] ?? 0);
                    ?>
                    <a href="<?= e(url('/leaderboard/' . rawurlencode($gSlug))) ?>" class="card card--interactive lb-game-card">
                        <div class="lb-game-card__thumb-wrap">
                            <?php if ($gThumbExists): ?>
                                <img
                                    src="<?= e(asset($gThumb)) ?>"
                                    alt="<?= e($gTitle) ?> thumbnail"
                                    class="lb-game-card__thumb"
                                    width="160"
                                    height="100"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="lb-game-card__placeholder" aria-hidden="true">
                                    <?= e(substr($gTitle, 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="lb-game-card__body">
                            <?php if ($gCat !== ''): ?>
                                <span class="badge badge--primary"><?= e($gCat) ?></span>
                            <?php endif; ?>
                            <h3 class="lb-game-card__title"><?= e($gTitle) ?></h3>
                            <span class="lb-game-card__meta">
                                <?= $gPlayers > 0 ? e($gPlayers . ($gPlayers === 1 ? ' ranked player' : ' ranked players')) : 'No scores yet' ?>
                                &rarr;
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
