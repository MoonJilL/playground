<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $categories
 */
$categoryList = $categories ?? [];
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Catalog Control</span>
        <h1 class="heading-section">Categories</h1>
        <p class="text-sm text-muted">Organize genres cleanly. Categories still assigned to games cannot be deleted.</p>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/categories/create')) ?>" class="btn btn--primary">+ Add Category</a>
    </div>
</div>

<section class="surface-card admin-panel" aria-label="Categories list">
    <?php if (!empty($categoryList)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Slug</th>
                        <th scope="col">Description</th>
                        <th scope="col">Games</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categoryList as $cat): ?>
                        <?php
                        $cId = (int) $cat['id'];
                        $cName = (string) $cat['name'];
                        $totalGames = (int) ($cat['total_games'] ?? 0);
                        $activeGames = (int) ($cat['active_games'] ?? 0);
                        ?>
                        <tr data-admin-cat-row="<?= e((string) $cId) ?>">
                            <td data-label="Name"><strong><?= e($cName) ?></strong></td>
                            <td data-label="Slug"><code><?= e((string) $cat['slug']) ?></code></td>
                            <td data-label="Description" class="text-muted">
                                <?= !empty($cat['description']) ? e((string) $cat['description']) : '—' ?>
                            </td>
                            <td data-label="Games">
                                <?= e((string) $totalGames) ?> total (<?= e((string) $activeGames) ?> active)
                            </td>
                            <td data-label="Actions" class="admin-table__actions-cell">
                                <div class="admin-row-actions">
                                    <a href="<?= e(url('/admin/categories/' . $cId . '/edit')) ?>" class="btn btn--secondary btn--sm">Edit</a>
                                    <form
                                        method="post"
                                        action="<?= e(url('/admin/categories/' . $cId . '/delete')) ?>"
                                        data-confirm-form
                                        data-confirm-title="Delete Category?"
                                        data-confirm-message="Delete <?= e($cName) ?>? Categories still assigned to games are protected and cannot be deleted."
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
        <div class="empty-state admin-empty">
            <h2 class="heading-card">No categories created yet</h2>
            <a href="<?= e(url('/admin/categories/create')) ?>" class="btn btn--primary">+ Add Category</a>
        </div>
    <?php endif; ?>
</section>
