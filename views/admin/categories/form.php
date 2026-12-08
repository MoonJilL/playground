<?php

declare(strict_types=1);

/**
 * @var string $mode 'create'|'edit'
 * @var array<string, mixed> $category
 * @var string|null $error
 */
$isEdit = ($mode ?? 'create') === 'edit';
$cat = $category ?? [];
$cId = (int) ($cat['id'] ?? 0);
$errorMsg = isset($error) && is_string($error) ? $error : '';
$actionUrl = $isEdit ? url('/admin/categories/' . $cId . '/edit') : url('/admin/categories/create');
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow">Catalog Control</span>
        <h1 class="heading-section"><?= $isEdit ? 'Edit Category' : 'Add Category' ?></h1>
    </div>
    <div class="admin-page-head__actions">
        <a href="<?= e(url('/admin/categories')) ?>" class="btn btn--secondary">&larr; Back to Categories</a>
    </div>
</div>

<section class="surface-card admin-form-card">
    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert--danger" role="alert"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e($actionUrl) ?>" class="admin-form">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

        <div class="admin-form__grid">
            <div class="form-field">
                <label for="cat-name" class="form-label">Category Name *</label>
                <input id="cat-name" name="name" type="text" class="input" value="<?= e((string) ($cat['name'] ?? '')) ?>" maxlength="80" required>
            </div>

            <div class="form-field">
                <label for="cat-slug" class="form-label">Slug *</label>
                <input id="cat-slug" name="slug" type="text" class="input" value="<?= e((string) ($cat['slug'] ?? '')) ?>" maxlength="100" required>
                <span class="form-hint">Lowercase letters, numbers, and hyphens only.</span>
            </div>
        </div>

        <div class="form-field">
            <label for="cat-description" class="form-label">Description</label>
            <textarea id="cat-description" name="description" class="textarea" maxlength="255"><?= e((string) ($cat['description'] ?? '')) ?></textarea>
        </div>

        <div class="admin-form__actions">
            <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Save Changes' : 'Create Category' ?></button>
            <a href="<?= e(url('/admin/categories')) ?>" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
</section>
