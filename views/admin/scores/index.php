<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $scores
 * @var array<int, array<string, mixed>> $games
 * @var array<int, array<string, mixed>> $scoreAuditLogs
 * @var int $totalScores
 * @var int $currentPage
 * @var int $totalPages
 * @var int $activeGameId
 * @var string $activeSearch
 */
$scoreList = $scores ?? [];
$gameList = $games ?? [];
$auditList = $scoreAuditLogs ?? [];
$total = (int) ($totalScores ?? 0);
$page = max(1, (int) ($currentPage ?? 1));
$pages = max(1, (int) ($totalPages ?? 1));
$gameFilter = (int) ($activeGameId ?? 0);
$search = $activeSearch ?? '';

$buildPageUrl = static function (int $targetPage) use ($gameFilter, $search): string {
    $q = [];
    if ($gameFilter > 0) {
        $q['game_id'] = $gameFilter;
    }
    if ($search !== '') {
        $q['q'] = $search;
    }
    if ($targetPage > 1) {
        $q['page'] = $targetPage;
    }
    return url('/admin/scores') . (!empty($q) ? '?' . http_build_query($q) : '');
};
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Moderation</span>
        <h1 class="heading-section">Scores</h1>
        <p class="text-sm text-muted">Inspect, moderate, or remove invalid score records. Every change is written to the audit log.</p>
    </div>
    <div class="admin-page-head__actions">
        <span class="badge badge--primary"><?= e(number_format($total)) ?> Total</span>
    </div>
</div>

<section class="surface-card admin-toolbar-card" aria-label="Filter scores">
    <form method="get" action="<?= e(url('/admin/scores')) ?>" class="admin-filter-form">
        <div class="admin-filter-form__grow">
            <label for="admin-score-search" class="sr-only">Search by player nickname</label>
            <input
                id="admin-score-search"
                name="q"
                type="search"
                class="input"
                value="<?= e($search) ?>"
                placeholder="Search by player nickname..."
            >
        </div>

        <div>
            <label for="admin-score-game" class="sr-only">Filter by game</label>
            <select id="admin-score-game" name="game_id" class="select">
                <option value="0">All Games</option>
                <?php foreach ($gameList as $g): ?>
                    <option value="<?= e((string) $g['id']) ?>"<?= $gameFilter === (int) $g['id'] ? ' selected' : '' ?>>
                        <?= e((string) $g['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn--secondary">Filter</button>
        <?php if ($search !== '' || $gameFilter > 0): ?>
            <a href="<?= e(url('/admin/scores')) ?>" class="btn btn--ghost">Reset</a>
        <?php endif; ?>
    </form>
</section>

<section class="surface-card admin-panel" aria-label="Scores table">
    <?php if (!empty($scoreList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Player</th>
                        <th scope="col">Game</th>
                        <th scope="col">Score</th>
                        <th scope="col">Duration</th>
                        <th scope="col">Date (UTC)</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scoreList as $sc): ?>
                        <?php
                        $sId = (int) $sc['id'];
                        $ts = strtotime((string) ($sc['created_at'] ?? '') . ' UTC');
                        $dateStr = $ts !== false ? gmdate('M j, Y · H:i', $ts) : '—';
                        ?>
                        <tr data-admin-score-row="<?= e((string) $sId) ?>">
                            <td data-label="ID">#<?= e((string) $sId) ?></td>
                            <td data-label="Player">
                                <a href="<?= e(url('/admin/players/' . (int) $sc['player_id'])) ?>" class="admin-link-strong">
                                    <?= e((string) $sc['player_nickname']) ?>
                                </a>
                            </td>
                            <td data-label="Game"><?= e((string) $sc['game_title']) ?></td>
                            <td data-label="Score" class="admin-num"><?= e(number_format((int) $sc['score'])) ?></td>
                            <td data-label="Duration"><?= e(format_duration((int) $sc['duration_seconds'])) ?></td>
                            <td data-label="Date" class="text-muted"><?= e($dateStr) ?></td>
                            <td data-label="Actions" class="admin-table__actions-cell">
                                <div class="admin-row-actions">
                                    <a href="<?= e(url('/admin/scores/' . $sId)) ?>" class="btn btn--secondary btn--sm">Moderate</a>
                                    <form
                                        method="post"
                                        action="<?= e(url('/admin/scores/' . $sId . '/delete')) ?>"
                                        data-confirm-form
                                        data-confirm-title="Delete Score #<?= e((string) $sId) ?>?"
                                        data-confirm-message="Permanently delete score #<?= e((string) $sId) ?> (<?= e((string) $sc['player_nickname']) ?>: <?= e(number_format((int) $sc['score'])) ?>)? This action is recorded in the audit log."
                                    >
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="reason" value="Removed from scores moderation list">
                                        <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="admin-pagination" aria-label="Scores pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= e($buildPageUrl($page - 1)) ?>" class="btn btn--secondary btn--sm">&larr; Previous</a>
                <?php endif; ?>
                <span class="text-sm text-muted">Page <?= e((string) $page) ?> of <?= e((string) $pages) ?></span>
                <?php if ($page < $pages): ?>
                    <a href="<?= e($buildPageUrl($page + 1)) ?>" class="btn btn--secondary btn--sm">Next &rarr;</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state admin-empty" data-admin-scores-empty>
            <h2 class="heading-card">No scores recorded</h2>
            <p class="text-muted">
                <?= ($search !== '' || $gameFilter > 0) ? 'No scores match your current filters.' : 'Scores submitted by players will appear here for review and moderation.' ?>
            </p>
        </div>
    <?php endif; ?>
</section>

<section class="surface-card admin-panel" aria-labelledby="score-audit-title">
    <div class="admin-panel__head">
        <div>
            <h2 id="score-audit-title" class="heading-card">Score Moderation Audit Log</h2>
            <p class="text-caption">Immutable record of score updates and deletions performed by CEO.</p>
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
            <p class="text-muted">No score moderation entries recorded yet.</p>
        </div>
    <?php endif; ?>
</section>
