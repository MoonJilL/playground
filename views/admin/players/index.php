<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $players
 * @var int $totalPlayers
 * @var int $currentPage
 * @var int $totalPages
 * @var string $activeSearch
 */
$playerList = $players ?? [];
$total = (int) ($totalPlayers ?? 0);
$page = max(1, (int) ($currentPage ?? 1));
$pages = max(1, (int) ($totalPages ?? 1));
$search = $activeSearch ?? '';

$buildPageUrl = static function (int $targetPage) use ($search): string {
    $q = [];
    if ($search !== '') {
        $q['q'] = $search;
    }
    if ($targetPage > 1) {
        $q['page'] = $targetPage;
    }
    return url('/admin/players') . (!empty($q) ? '?' . http_build_query($q) : '');
};
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Community</span>
        <h1 class="heading-section">Players</h1>
        <p class="text-sm text-muted">Inspect guest players, activity timestamps, and personal stats. Guest tokens are never exposed.</p>
    </div>
    <div class="admin-page-head__actions">
        <span class="badge badge--primary"><?= e(number_format($total)) ?> Total</span>
    </div>
</div>

<section class="surface-card admin-toolbar-card" aria-label="Search players">
    <form method="get" action="<?= e(url('/admin/players')) ?>" class="admin-filter-form">
        <div class="admin-filter-form__grow">
            <label for="admin-player-search" class="sr-only">Search players by nickname</label>
            <input
                id="admin-player-search"
                name="q"
                type="search"
                class="input"
                value="<?= e($search) ?>"
                placeholder="Search by nickname..."
            >
        </div>
        <button type="submit" class="btn btn--secondary">Search</button>
        <?php if ($search !== ''): ?>
            <a href="<?= e(url('/admin/players')) ?>" class="btn btn--ghost">Reset</a>
        <?php endif; ?>
    </form>
</section>

<section class="surface-card admin-panel" aria-label="Players table">
    <?php if (!empty($playerList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Nickname</th>
                        <th scope="col">Joined (UTC)</th>
                        <th scope="col">Last Seen (UTC)</th>
                        <th scope="col">Plays</th>
                        <th scope="col">Best Score</th>
                        <th scope="col" class="admin-table__actions-col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($playerList as $pl): ?>
                        <?php
                        $pId = (int) $pl['id'];
                        $createdTs = strtotime((string) ($pl['created_at'] ?? '') . ' UTC');
                        $seenRaw = (string) ($pl['last_seen_at'] ?? '');
                        $seenTs = $seenRaw !== '' ? strtotime($seenRaw . ' UTC') : false;
                        ?>
                        <tr>
                            <td data-label="ID">#<?= e((string) $pId) ?></td>
                            <td data-label="Nickname">
                                <a href="<?= e(url('/admin/players/' . $pId)) ?>" class="admin-link-strong">
                                    <?= e((string) $pl['nickname']) ?>
                                </a>
                            </td>
                            <td data-label="Joined" class="text-muted">
                                <?= $createdTs !== false ? e(gmdate('M j, Y', $createdTs)) : '—' ?>
                            </td>
                            <td data-label="Last Seen" class="text-muted">
                                <?= $seenTs !== false ? e(gmdate('M j, Y · H:i', $seenTs)) : 'Never' ?>
                            </td>
                            <td data-label="Plays"><?= e(number_format((int) ($pl['total_plays'] ?? 0))) ?></td>
                            <td data-label="Best Score" class="admin-num">
                                <?= $pl['best_score'] !== null ? e(number_format((int) $pl['best_score'])) : '—' ?>
                            </td>
                            <td data-label="Action" class="admin-table__actions-cell">
                                <a href="<?= e(url('/admin/players/' . $pId)) ?>" class="btn btn--secondary btn--sm">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="admin-pagination" aria-label="Players pagination">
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
        <div class="empty-state admin-empty" data-admin-players-empty>
            <h2 class="heading-card">No players found</h2>
            <p class="text-muted">
                <?= $search !== '' ? 'No guest players matched that nickname.' : 'No guest players have registered a nickname yet.' ?>
            </p>
        </div>
    <?php endif; ?>
</section>
