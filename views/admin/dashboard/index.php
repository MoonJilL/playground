<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $admin
 * @var array<string, int> $stats
 * @var array<int, array<string, mixed>> $popularGames
 * @var array<int, array<string, mixed>> $recentScores
 * @var array<int, array<string, mixed>> $recentAuditLogs
 */
$statMap = $stats ?? [
    'active_games' => 0,
    'total_games' => 0,
    'total_categories' => 0,
    'total_players' => 0,
    'total_plays' => 0,
    'total_score_sum' => 0,
];
$popularList = $popularGames ?? [];
$scoreList = $recentScores ?? [];
$auditList = $recentAuditLogs ?? [];
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Overview</span>
        <h1 class="heading-section">Admin Dashboard</h1>
        <p class="text-sm text-muted">Real-time platform metrics from MySQL. Zero placeholder numbers.</p>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/games/create')) ?>" class="btn btn--primary btn--sm">+ Add Game</a>
        <a href="<?= e(url('/admin/categories/create')) ?>" class="btn btn--secondary btn--sm">+ Add Category</a>
    </div>
</div>

<section class="admin-stats-grid" aria-label="Platform statistics">
    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Active Games</span>
        <span class="stat-card__value"><?= e(number_format((int) $statMap['active_games'])) ?></span>
        <span class="admin-stat__sub">of <?= e(number_format((int) $statMap['total_games'])) ?> total games</span>
    </div>

    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Categories</span>
        <span class="stat-card__value"><?= e(number_format((int) $statMap['total_categories'])) ?></span>
        <span class="admin-stat__sub">Organized genres</span>
    </div>

    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Total Players</span>
        <span class="stat-card__value"><?= e(number_format((int) $statMap['total_players'])) ?></span>
        <span class="admin-stat__sub">Registered guest identities</span>
    </div>

    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Total Plays</span>
        <span class="stat-card__value"><?= e(number_format((int) $statMap['total_plays'])) ?></span>
        <span class="admin-stat__sub">Recorded game sessions</span>
    </div>

    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Total Score</span>
        <span class="stat-card__value"><?= e(number_format((int) $statMap['total_score_sum'])) ?></span>
        <span class="admin-stat__sub">Cumulative score sum</span>
    </div>
</section>

<div class="admin-two-col">
    <section class="surface-card admin-panel" aria-labelledby="popular-games-title">
        <div class="admin-panel__head">
            <h2 id="popular-games-title" class="heading-card">Popular Games</h2>
            <a href="<?= e(url('/admin/games')) ?>" class="btn btn--ghost btn--sm">Manage Games &rarr;</a>
        </div>

        <?php if (!empty($popularList)): ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Game</th>
                            <th scope="col">Status</th>
                            <th scope="col">Plays</th>
                            <th scope="col">Top Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($popularList as $g): ?>
                            <tr>
                                <td data-label="Game">
                                    <a href="<?= e(url('/admin/games/' . (int) $g['id'] . '/edit')) ?>" class="admin-link-strong">
                                        <?= e((string) $g['title']) ?>
                                    </a>
                                    <?php if (!empty($g['category_name'])): ?>
                                        <span class="text-caption admin-subcell"><?= e((string) $g['category_name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Status">
                                    <span class="badge <?= (int) $g['is_active'] === 1 ? 'badge--accent' : 'badge--neutral' ?>">
                                        <?= (int) $g['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td data-label="Plays"><?= e(number_format((int) ($g['play_count'] ?? 0))) ?></td>
                                <td data-label="Top Score">
                                    <?= $g['high_score'] !== null ? e(number_format((int) $g['high_score'])) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state admin-empty">
                <p class="text-muted">No games found in database.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="surface-card admin-panel" aria-labelledby="recent-scores-title">
        <div class="admin-panel__head">
            <h2 id="recent-scores-title" class="heading-card">Recent Scores</h2>
            <a href="<?= e(url('/admin/scores')) ?>" class="btn btn--ghost btn--sm">All Scores &rarr;</a>
        </div>

        <?php if (!empty($scoreList)): ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Player</th>
                            <th scope="col">Game</th>
                            <th scope="col">Score</th>
                            <th scope="col">Played</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scoreList as $sc): ?>
                            <?php
                            $ts = strtotime((string) ($sc['created_at'] ?? '') . ' UTC');
                            $dateStr = $ts !== false ? gmdate('M j, H:i', $ts) . ' UTC' : '—';
                            ?>
                            <tr>
                                <td data-label="Player">
                                    <a href="<?= e(url('/admin/players/' . (int) $sc['player_id'])) ?>" class="admin-link-strong">
                                        <?= e((string) $sc['nickname']) ?>
                                    </a>
                                </td>
                                <td data-label="Game"><?= e((string) $sc['game_title']) ?></td>
                                <td data-label="Score" class="admin-num">
                                    <a href="<?= e(url('/admin/scores/' . (int) $sc['id'])) ?>" class="admin-link-primary">
                                        <?= e(number_format((int) $sc['score'])) ?>
                                    </a>
                                </td>
                                <td data-label="Played" class="text-muted"><?= e($dateStr) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state admin-empty">
                <p class="text-muted">No recorded scores yet.</p>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="surface-card admin-panel" aria-labelledby="audit-log-title">
    <div class="admin-panel__head">
        <div>
            <h2 id="audit-log-title" class="heading-card">Recent Admin Audit Trail</h2>
            <p class="text-caption">Every sensitive operation and score moderation is logged automatically.</p>
        </div>
    </div>

    <?php if (!empty($auditList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Time (UTC)</th>
                        <th scope="col">Admin</th>
                        <th scope="col">Action</th>
                        <th scope="col">Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditList as $log): ?>
                        <?php
                        $ts = strtotime((string) ($log['created_at'] ?? '') . ' UTC');
                        $timeStr = $ts !== false ? gmdate('M j, Y · H:i', $ts) : '—';
                        ?>
                        <tr>
                            <td data-label="Time" class="text-muted"><?= e($timeStr) ?></td>
                            <td data-label="Admin"><?= e((string) $log['admin_name']) ?></td>
                            <td data-label="Action"><span class="badge badge--neutral"><?= e((string) $log['action']) ?></span></td>
                            <td data-label="Description"><?= e((string) $log['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state admin-empty">
            <p class="text-muted">No audit entries recorded yet.</p>
        </div>
    <?php endif; ?>
</section>
