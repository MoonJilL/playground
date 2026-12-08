<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $player
 * @var array{total_plays: int, best_score: int|null, total_best_score: int, unique_games: int} $stats
 * @var array<int, array<string, mixed>> $scores
 */
$pl = $player ?? [];
$pId = (int) ($pl['id'] ?? 0);
$st = $stats ?? ['total_plays' => 0, 'best_score' => null, 'total_best_score' => 0, 'unique_games' => 0];
$scoreList = $scores ?? [];

$createdTs = strtotime((string) ($pl['created_at'] ?? '') . ' UTC');
$seenRaw = (string) ($pl['last_seen_at'] ?? '');
$seenTs = $seenRaw !== '' ? strtotime($seenRaw . ' UTC') : false;
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Player #<?= e((string) $pId) ?></span>
        <h1 class="heading-section"><?= e((string) ($pl['nickname'] ?? 'Player')) ?></h1>
        <p class="text-sm text-muted">
            Joined <?= $createdTs !== false ? e(gmdate('M j, Y · H:i', $createdTs) . ' UTC') : '—' ?>
            &bull;
            Last seen <?= $seenTs !== false ? e(gmdate('M j, Y · H:i', $seenTs) . ' UTC') : 'Never' ?>
        </p>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/players')) ?>" class="btn btn--secondary">&larr; Back to Players</a>
    </div>
</div>

<section class="admin-stats-grid admin-stats-grid--4" aria-label="Player statistics">
    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Total Plays</span>
        <span class="stat-card__value"><?= e(number_format((int) $st['total_plays'])) ?></span>
    </div>
    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Best Single Score</span>
        <span class="stat-card__value"><?= $st['best_score'] !== null ? e(number_format((int) $st['best_score'])) : '—' ?></span>
    </div>
    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Total Best Score</span>
        <span class="stat-card__value"><?= e(number_format((int) $st['total_best_score'])) ?></span>
    </div>
    <div class="surface-card stat-card admin-stat">
        <span class="stat-card__label">Games Played</span>
        <span class="stat-card__value"><?= e(number_format((int) $st['unique_games'])) ?></span>
    </div>
</section>

<section class="surface-card admin-panel" aria-labelledby="player-history-heading">
    <div class="admin-panel__head">
        <h2 id="player-history-heading" class="heading-card">Score History</h2>
    </div>

    <?php if (!empty($scoreList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Game</th>
                        <th scope="col">Score</th>
                        <th scope="col">Duration</th>
                        <th scope="col">Played (UTC)</th>
                        <th scope="col" class="admin-table__actions-col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scoreList as $sc): ?>
                        <?php
                        $ts = strtotime((string) ($sc['created_at'] ?? '') . ' UTC');
                        $dateStr = $ts !== false ? gmdate('M j, Y · H:i', $ts) : '—';
                        ?>
                        <tr>
                            <td data-label="ID">#<?= e((string) $sc['id']) ?></td>
                            <td data-label="Game"><?= e((string) $sc['game_title']) ?></td>
                            <td data-label="Score" class="admin-num"><?= e(number_format((int) $sc['score'])) ?></td>
                            <td data-label="Duration"><?= e(format_duration((int) $sc['duration_seconds'])) ?></td>
                            <td data-label="Played" class="text-muted"><?= e($dateStr) ?></td>
                            <td data-label="Action" class="admin-table__actions-cell">
                                <a href="<?= e(url('/admin/scores/' . (int) $sc['id'])) ?>" class="btn btn--secondary btn--sm">Inspect</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state admin-empty">
            <p class="text-muted">This player has no recorded scores yet.</p>
        </div>
    <?php endif; ?>
</section>
