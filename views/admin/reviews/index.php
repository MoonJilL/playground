<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $reviews
 * @var array<int, array<string, mixed>> $games
 * @var array<int, array<string, mixed>> $reviewAuditLogs
 * @var int $totalReviews
 * @var int $currentPage
 * @var int $totalPages
 * @var int $activeGameId
 * @var string $activeStatus
 * @var string $activeSearch
 */
$reviewList = $reviews ?? [];
$gameList = $games ?? [];
$auditList = $reviewAuditLogs ?? [];
$total = (int) ($totalReviews ?? 0);
$page = max(1, (int) ($currentPage ?? 1));
$pages = max(1, (int) ($totalPages ?? 1));
$gameFilter = (int) ($activeGameId ?? 0);
$status = (string) ($activeStatus ?? 'all');
$search = (string) ($activeSearch ?? '');

$buildPageUrl = static function (int $targetPage) use ($gameFilter, $status, $search): string {
    $q = [];
    if ($gameFilter > 0) {
        $q['game_id'] = $gameFilter;
    }
    if ($status !== 'all') {
        $q['status'] = $status;
    }
    if ($search !== '') {
        $q['q'] = $search;
    }
    if ($targetPage > 1) {
        $q['page'] = $targetPage;
    }
    return url('/admin/reviews') . (!empty($q) ? '?' . http_build_query($q) : '');
};
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Community</span>
        <h1 class="heading-section">Reviews</h1>
        <p class="text-sm text-muted">
            Reviews publish immediately. Hide, restore, or delete a review when it breaks community standards.
            Every moderation action is written to the audit log.
        </p>
    </div>
    <div class="admin-page-head__actions">
        <span class="badge badge--primary"><?= e(number_format($total)) ?> Total</span>
    </div>
</div>

<section class="surface-card admin-toolbar-card" aria-label="Filter reviews">
    <form method="get" action="<?= e(url('/admin/reviews')) ?>" class="admin-filter-form">
        <div class="admin-filter-form__grow">
            <label for="admin-review-search" class="sr-only">Search by player nickname or review text</label>
            <input
                id="admin-review-search"
                name="q"
                type="search"
                class="input"
                value="<?= e($search) ?>"
                placeholder="Search by player nickname or review text..."
            >
        </div>

        <div>
            <label for="admin-review-game" class="sr-only">Filter by game</label>
            <select id="admin-review-game" name="game_id" class="select">
                <option value="0">All Games</option>
                <?php foreach ($gameList as $g): ?>
                    <option value="<?= e((string) $g['id']) ?>"<?= $gameFilter === (int) $g['id'] ? ' selected' : '' ?>>
                        <?= e((string) $g['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="admin-review-status" class="sr-only">Filter by visibility</label>
            <select id="admin-review-status" name="status" class="select">
                <option value="all"<?= $status === 'all' ? ' selected' : '' ?>>All Statuses</option>
                <option value="visible"<?= $status === 'visible' ? ' selected' : '' ?>>Visible</option>
                <option value="hidden"<?= $status === 'hidden' ? ' selected' : '' ?>>Hidden</option>
            </select>
        </div>

        <button type="submit" class="btn btn--secondary">Filter</button>
        <?php if ($search !== '' || $gameFilter > 0 || $status !== 'all'): ?>
            <a href="<?= e(url('/admin/reviews')) ?>" class="btn btn--ghost">Reset</a>
        <?php endif; ?>
    </form>
</section>

<section class="surface-card admin-panel" aria-label="Reviews table">
    <?php if (!empty($reviewList)): ?>
        <div class="admin-table-wrap admin-table-wrap--reviews">
            <table class="admin-table admin-table--reviews">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Player</th>
                        <th scope="col">Game</th>
                        <th scope="col">Rating</th>
                        <th scope="col">Review</th>
                        <th scope="col">Status</th>
                        <th scope="col">Date (UTC)</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviewList as $review): ?>
                        <?php
                        $rId = (int) $review['id'];
                        $rating = max(1, min(5, (int) $review['rating']));
                        $isVisible = (int) ($review['is_visible'] ?? 1) === 1;
                        $text = trim((string) ($review['review_text'] ?? ''));
                        $textLength = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
                        $excerpt = $text === ''
                            ? 'Rating only'
                            : ($textLength > 120
                                ? (function_exists('mb_substr') ? mb_substr($text, 0, 117, 'UTF-8') : substr($text, 0, 117)) . '…'
                                : $text);
                        $ts = strtotime((string) ($review['created_at'] ?? '') . ' UTC');
                        $dateStr = $ts !== false ? gmdate('M j, Y · H:i', $ts) : '—';
                        $gameUrl = (int) ($review['game_is_active'] ?? 0) === 1
                            ? url('/games/' . rawurlencode((string) $review['game_slug']))
                            : null;
                        ?>
                        <tr data-admin-review-row="<?= e((string) $rId) ?>">
                            <td data-label="ID">#<?= e((string) $rId) ?></td>
                            <td data-label="Player">
                                <a href="<?= e(url('/admin/players/' . (int) $review['player_id'])) ?>" class="admin-link-strong">
                                    <?= e((string) $review['player_nickname']) ?>
                                </a>
                            </td>
                            <td data-label="Game">
                                <?php if ($gameUrl !== null): ?>
                                    <a href="<?= e($gameUrl) ?>" class="admin-link"><?= e((string) $review['game_title']) ?></a>
                                <?php else: ?>
                                    <?= e((string) $review['game_title']) ?>
                                    <span class="badge badge--neutral">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Rating">
                                <span
                                    class="admin-review-stars"
                                    role="img"
                                    aria-label="<?= e((string) $rating) ?> out of 5 stars"
                                ><?= e(str_repeat('★', $rating) . str_repeat('☆', 5 - $rating)) ?></span>
                            </td>
                            <td data-label="Review" class="admin-review-excerpt">
                                <?= e($excerpt) ?>
                            </td>
                            <td data-label="Status">
                                <span class="badge badge--<?= $isVisible ? 'accent' : 'danger' ?>">
                                    <?= $isVisible ? 'Visible' : 'Hidden' ?>
                                </span>
                            </td>
                            <td data-label="Date" class="text-muted"><?= e($dateStr) ?></td>
                            <td data-label="Actions" class="admin-table__actions-cell">
                                <div class="admin-row-actions admin-review-actions">
                                    <?php if ($isVisible): ?>
                                        <details class="admin-action-details">
                                            <summary class="btn btn--secondary btn--sm">Hide</summary>
                                            <form method="post" action="<?= e(url('/admin/reviews/' . $rId . '/hide')) ?>" class="admin-inline-form">
                                                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                                <label for="hide-reason-<?= e((string) $rId) ?>" class="sr-only">Hide reason</label>
                                                <input
                                                    id="hide-reason-<?= e((string) $rId) ?>"
                                                    name="reason"
                                                    type="text"
                                                    class="input"
                                                    minlength="3"
                                                    maxlength="200"
                                                    placeholder="Reason (required)"
                                                    required
                                                >
                                                <button type="submit" class="btn btn--danger btn--sm">Confirm Hide</button>
                                            </form>
                                        </details>
                                    <?php else: ?>
                                        <form method="post" action="<?= e(url('/admin/reviews/' . $rId . '/restore')) ?>" class="admin-inline-form">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="reason" value="Restored from reviews moderation list">
                                            <button type="submit" class="btn btn--primary btn--sm">Restore</button>
                                        </form>
                                    <?php endif; ?>

                                    <details class="admin-action-details">
                                        <summary class="btn btn--ghost btn--sm">Delete</summary>
                                        <form method="post" action="<?= e(url('/admin/reviews/' . $rId . '/delete')) ?>" class="admin-inline-form">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <label for="delete-reason-<?= e((string) $rId) ?>" class="sr-only">Deletion reason</label>
                                            <input
                                                id="delete-reason-<?= e((string) $rId) ?>"
                                                name="reason"
                                                type="text"
                                                class="input"
                                                minlength="3"
                                                maxlength="200"
                                                placeholder="Reason (required)"
                                                required
                                            >
                                            <button type="submit" class="btn btn--danger btn--sm">Confirm Delete</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="admin-pagination" aria-label="Reviews pagination">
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
        <div class="empty-state admin-empty" data-admin-reviews-empty>
            <h2 class="heading-card">No reviews found</h2>
            <p class="text-muted">
                <?= ($search !== '' || $gameFilter > 0 || $status !== 'all')
                    ? 'No reviews match your current filters.'
                    : 'Reviews published by players will appear here for moderation.' ?>
            </p>
        </div>
    <?php endif; ?>
</section>

<section class="surface-card admin-panel" aria-labelledby="review-audit-title">
    <div class="admin-panel__head">
        <div>
            <h2 id="review-audit-title" class="heading-card">Review Moderation Audit Log</h2>
            <p class="text-caption">Immutable record of review hide, restore, and delete actions performed by administrators.</p>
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
                        $logTs = strtotime((string) ($log['created_at'] ?? '') . ' UTC');
                        $timeStr = $logTs !== false ? gmdate('M j, Y · H:i', $logTs) : '—';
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
            <p class="text-muted">No review moderation entries recorded yet.</p>
        </div>
    <?php endif; ?>
</section>
