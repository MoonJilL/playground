<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $categories
 * @var int $totalActiveGames
 */
$categoryList = $categories ?? [];
$totalCategories = count($categoryList);
$totalGames = isset($totalActiveGames) ? (int) $totalActiveGames : 0;
?>

<section class="categories-hero" aria-labelledby="categories-overview-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite categories-hero__cloud el-sprite--drift el-sprite--hide-mobile">
            <?= pg_pixel_svg('air-cloud') ?>
        </span>
        <span class="el-sprite categories-hero__star el-sprite--twinkle el-sprite--hide-mobile">
            <?= pg_pixel_svg('air-star') ?>
        </span>
        <span class="el-sprite categories-hero__wind el-sprite--float-slow el-sprite--hide-tablet">
            <?= pg_pixel_svg('air-wind') ?>
        </span>
    </div>
    <div class="container categories-hero__container">
        <nav class="cat-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a>
            <span class="cat-breadcrumb__sep" aria-hidden="true">/</span>
            <span aria-current="page">Categories</span>
        </nav>

        <div class="categories-hero__inner">
            <div class="categories-hero__copy" data-hero-anim>
                <span class="el-badge">
                    <span class="el-badge__dot" aria-hidden="true"></span>
                    <span>Air Realm // Genres</span>
                </span>
                <h1 id="categories-overview-heading" class="heading-section">Game Categories</h1>
                <p class="text-lead categories-hero__desc">
                    Explore every playable genre on Playground. Pick a category to view its games, search titles, and sort by popularity.
                </p>
                <div class="categories-hero__actions">
                    <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Explore Full Catalog</a>
                    <a href="<?= e(url('/leaderboard')) ?>" class="btn btn--secondary">View Leaderboard</a>
                </div>
            </div>

            <div class="categories-hero__stats" data-hero-anim>
                <div class="surface-card stat-card cat-stat px-frame">
                    <span class="stat-card__label">Categories</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format($totalCategories)) ?></span>
                </div>
                <div class="surface-card stat-card cat-stat px-frame">
                    <span class="stat-card__label">Active Games</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format($totalGames)) ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="px-divider categories-hero__divider" aria-hidden="true">
        <?= pg_pixel_svg('air-wind-strip') ?>
    </div>
</section>

<section class="section section--compact categories-section" aria-label="All game categories">
    <div class="container">
        <?php if (!empty($categoryList)): ?>
            <div class="grid grid--3 categories-overview-grid">
                <?php foreach ($categoryList as $category): ?>
                    <?php
                    $cName = (string) ($category['name'] ?? 'Category');
                    $cSlug = (string) ($category['slug'] ?? '');
                    $cDesc = trim((string) ($category['description'] ?? ''));
                    $cCount = (int) ($category['game_count'] ?? 0);
                    $countLabel = $cCount === 1 ? '1 Active Game' : $cCount . ' Active Games';
                    ?>
                    <a
                        href="<?= e(url('/categories/' . rawurlencode($cSlug))) ?>"
                        class="card card--interactive cat-overview-card"
                        data-category-card="<?= e($cSlug) ?>"
                    >
                        <div class="cat-overview-card__head">
                            <span class="cat-icon cat-icon--<?= e($cSlug) ?>">
                                <?= category_icon_svg($cSlug) ?>
                            </span>
                            <span class="badge <?= $cCount > 0 ? 'badge--primary' : 'badge--neutral' ?>">
                                <?= e($countLabel) ?>
                            </span>
                        </div>

                        <h2 class="cat-overview-card__title"><?= e($cName) ?></h2>
                        <p class="cat-overview-card__desc">
                            <?= e($cDesc !== '' ? $cDesc : 'Discover playable ' . $cName . ' games directly in your browser.') ?>
                        </p>

                        <div class="cat-overview-card__footer">
                            <span class="cat-overview-card__cta">
                                Browse <?= e($cName) ?>
                                <span aria-hidden="true">&rarr;</span>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" data-categories-empty>
                <span class="badge badge--neutral">No Categories</span>
                <h2 class="heading-card">No game categories configured yet</h2>
                <p class="text-muted">Categories will appear here once added to the database.</p>
                <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Browse Games</a>
            </div>
        <?php endif; ?>
    </div>
</section>
