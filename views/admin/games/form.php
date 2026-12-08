<?php

declare(strict_types=1);

/**
 * @var string $mode 'create'|'edit'
 * @var array<string, mixed> $game
 * @var array<int, array<string, mixed>> $categories
 * @var string|null $error
 */
$isEdit = ($mode ?? 'create') === 'edit';
$g = $game ?? [];
$gId = (int) ($g['id'] ?? 0);
$categoryList = $categories ?? [];
$errorMsg = isset($error) && is_string($error) ? $error : '';
$actionUrl = $isEdit ? url('/admin/games/' . $gId . '/edit') : url('/admin/games/create');
$rootPath = (string) app_config('paths.root');
$thumb = trim((string) ($g['thumbnail'] ?? ''));
$thumbExists = $thumb !== '' && is_file($rootPath . '/' . ltrim($thumb, '/'));
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Catalog Control</span>
        <h1 class="heading-section"><?= $isEdit ? 'Edit Game' : 'Add Game' ?></h1>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/games')) ?>" class="btn btn--secondary">&larr; Back to Games</a>
    </div>
</div>

<section class="surface-card admin-form-card">
    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert--danger" role="alert"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <div class="admin-form__grid">
            <div class="form-field">
                <label for="game-title" class="form-label">Game Title *</label>
                <input id="game-title" name="title" type="text" class="input" value="<?= e((string) ($g['title'] ?? '')) ?>" maxlength="120" required>
            </div>

            <div class="form-field">
                <label for="game-slug" class="form-label">Slug *</label>
                <input id="game-slug" name="slug" type="text" class="input" value="<?= e((string) ($g['slug'] ?? '')) ?>" maxlength="140" placeholder="e.g. dungeon-escape" required>
                <span class="form-hint">Lowercase letters, numbers, and hyphens only.</span>
            </div>

            <div class="form-field">
                <label for="game-category" class="form-label">Category *</label>
                <select id="game-category" name="category_id" class="select" required>
                    <option value="">Select category...</option>
                    <?php foreach ($categoryList as $cat): ?>
                        <option value="<?= e((string) $cat['id']) ?>"<?= (int) ($g['category_id'] ?? 0) === (int) $cat['id'] ? ' selected' : '' ?>>
                            <?= e((string) $cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label for="game-sort-order" class="form-label">Sort Order</label>
                <input id="game-sort-order" name="sort_order" type="number" min="0" class="input" value="<?= e((string) ($g['sort_order'] ?? 0)) ?>">
            </div>
        </div>

        <div class="form-field">
            <label for="game-path" class="form-label">Game Module Path *</label>
            <input id="game-path" name="game_path" type="text" class="input" value="<?= e((string) ($g['game_path'] ?? '')) ?>" placeholder="games/my-game/index.php" required>
            <span class="form-hint">Relative entry point path under <code>games/</code>.</span>
        </div>

        <div class="form-field">
            <label for="game-description" class="form-label">Description *</label>
            <textarea id="game-description" name="description" class="textarea" required><?= e((string) ($g['description'] ?? '')) ?></textarea>
        </div>

        <div class="admin-form__grid">
            <div class="form-field">
                <label for="game-instructions" class="form-label">Instructions</label>
                <textarea id="game-instructions" name="instructions" class="textarea"><?= e((string) ($g['instructions'] ?? '')) ?></textarea>
            </div>

            <div class="form-field">
                <label for="game-controls" class="form-label">Controls</label>
                <textarea id="game-controls" name="controls" class="textarea"><?= e((string) ($g['controls'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="form-field">
            <label for="game-thumbnail" class="form-label">Thumbnail Image (WebP, PNG, JPG &mdash; max 2 MB)</label>
            <?php if ($thumbExists): ?>
                <div class="admin-current-thumb">
                    <img src="<?= e(asset($thumb)) ?>" alt="Current thumbnail" width="160" height="100">
                    <span class="text-caption">Current: <?= e($thumb) ?></span>
                </div>
            <?php endif; ?>
            <input
                id="game-thumbnail"
                name="thumbnail_file"
                type="file"
                accept=".webp,.png,.jpg,.jpeg,image/webp,image/png,image/jpeg"
                class="input"
                data-admin-thumb-input
            >
            <span class="form-hint">Filename is generated server-side. PHP, SVG, and non-image files are rejected.</span>
        </div>

        <div class="admin-checks">
            <label class="admin-check">
                <input type="checkbox" name="is_active" value="1"<?= !empty($g['is_active']) ? ' checked' : '' ?>>
                <span>Active (visible on public site)</span>
            </label>

            <label class="admin-check">
                <input type="checkbox" name="is_featured" value="1"<?= !empty($g['is_featured']) ? ' checked' : '' ?>>
                <span>Featured showcase</span>
            </label>
        </div>

        <div class="admin-form__actions">
            <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Save Changes' : 'Create Game' ?></button>
            <a href="<?= e(url('/admin/games')) ?>" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
</section>
