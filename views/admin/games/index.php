<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $games
 * @var array<int, array<string, mixed>> $categories
 * @var string $activeSearch
 * @var int $activeCategoryId
 */
$gameList = $games ?? [];
$categoryList = $categories ?? [];
$search = $activeSearch ?? '';
$catFilter = (int) ($activeCategoryId ?? 0);
$rootPath = (string) app_config('paths.root');
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Catalog Control</span>
        <h1 class="heading-section">Games</h1>
        <p class="text-sm text-muted">Manage playable games, thumbnails, featured placement, sort order, and active visibility.</p>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/games/create')) ?>" class="btn btn--primary">+ Add Game</a>
    </div>
</div>

<section class="surface-card admin-toolbar-card" aria-label="Filter games">
    <form method="get" action="<?= e(url('/admin/games')) ?>" class="admin-filter-form">
        <div class="admin-filter-form__grow">
            <label for="admin-game-search" class="sr-only">Search games</label>
            <input
                id="admin-game-search"
                name="q"
                type="search"
                class="input"
                value="<?= e($search) ?>"
                placeholder="Search by title or slug..."
            >
        </div>

        <div>
            <label for="admin-game-cat" class="sr-only">Filter by category</label>
            <select id="admin-game-cat" name="category_id" class="select">
                <option value="0">All Categories</option>
                <?php foreach ($categoryList as $cat): ?>
                    <option value="<?= e((string) $cat['id']) ?>"<?= $catFilter === (int) $cat['id'] ? ' selected' : '' ?>>
                        <?= e((string) $cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn--secondary">Filter</button>
        <?php if ($search !== '' || $catFilter > 0): ?>
            <a href="<?= e(url('/admin/games')) ?>" class="btn btn--ghost">Reset</a>
        <?php endif; ?>
    </form>
</section>

<section class="surface-card admin-panel" aria-label="Games list">
    <?php if (!empty($gameList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Game</th>
                        <th scope="col">Category</th>
                        <th scope="col">Order</th>
                        <th scope="col">Status</th>
                        <th scope="col">Featured</th>
                        <th scope="col">Scores</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($gameList as $g): ?>
                        <?php
                        $gId = (int) $g['id'];
                        $gTitle = (string) $g['title'];
                        $gSlug = (string) $g['slug'];
                        $isActive = (int) $g['is_active'] === 1;
                        $isFeatured = (int) $g['is_featured'] === 1;
                        $thumb = trim((string) ($g['thumbnail'] ?? ''));
                        $thumbExists = $thumb !== '' && is_file($rootPath . '/' . ltrim($thumb, '/'));
                        ?>
                        <tr data-admin-game-row="<?= e((string) $gId) ?>">
                            <td data-label="Game">
                                <div class="admin-game-cell">
                                    <?php if ($thumbExists): ?>
                                        <img src="<?= e(asset($thumb)) ?>" alt="" class="admin-thumb" width="56" height="36">
                                    <?php else: ?>
                                        <span class="admin-thumb admin-thumb--empty" aria-hidden="true"><?= e(substr($gTitle, 0, 1)) ?></span>
                                    <?php endif; ?>
                                    <div>
                                        <strong class="admin-link-strong"><?= e($gTitle) ?></strong>
                                        <span class="text-caption admin-subcell">/games/<?= e($gSlug) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Category">
                                <?= !empty($g['category_name']) ? e((string) $g['category_name']) : '<span class="text-muted">Uncategorized</span>' ?>
                            </td>
                            <td data-label="Order"><?= e((string) $g['sort_order']) ?></td>
                            <td data-label="Status">
                                <form method="post" action="<?= e(url('/admin/games/' . $gId . '/toggle-active')) ?>">
                                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                    <button type="submit" class="badge badge--btn <?= $isActive ? 'badge--accent' : 'badge--neutral' ?>">
                                        <?= $isActive ? 'Active' : 'Inactive' ?>
                                    </button>
                                </form>
                            </td>
                            <td data-label="Featured">
                                <form method="post" action="<?= e(url('/admin/games/' . $gId . '/toggle-featured')) ?>">
                                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                    <button type="submit" class="badge badge--btn <?= $isFeatured ? 'badge--secondary' : 'badge--neutral' ?>">
                                        <?= $isFeatured ? 'Featured' : 'Standard' ?>
                                    </button>
                                </form>
                            </td>
                            <td data-label="Scores"><?= e(number_format((int) ($g['score_count'] ?? 0))) ?></td>
                            <td data-label="Actions" class="admin-table__actions-cell">
                                <div class="admin-row-actions">
                                    <a href="<?= e(url('/admin/games/' . $gId . '/edit')) ?>" class="btn btn--secondary btn--sm">Edit</a>
                                    <form
                                        method="post"
                                        action="<?= e(url('/admin/games/' . $gId . '/delete')) ?>"
                                        data-confirm-form
                                        data-confirm-title="Delete Game?"
                                        data-confirm-message="Delete <?= e($gTitle) ?>? Games with existing scores cannot be deleted and must be deactivated instead."
                                    >
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <button type="submit" class="btn btn--danger btn--sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state admin-empty" data-admin-games-empty>
            <h2 class="heading-card">No games match your filter</h2>
            <p class="text-muted">Try adjusting the search or add a new game.</p>
            <a href="<?= e(url('/admin/games/create')) ?>" class="btn btn--primary">+ Add Game</a>
        </div>
    <?php endif; ?>
</section>
