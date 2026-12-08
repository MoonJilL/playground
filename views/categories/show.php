<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $category
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $games
 * @var string $activeSort
 * @var string $activeSearch
 */
$catName = (string) ($category['name'] ?? 'Category');
$catSlug = (string) ($category['slug'] ?? '');
$catDesc = trim((string) ($category['description'] ?? ''));
$totalCategoryGames = (int) ($category['game_count'] ?? 0);

$allCategories = $categories ?? [];
$gameList = $games ?? [];
$visibleCount = count($gameList);
$currentSort = $activeSort ?? 'popular';
$currentSearch = $activeSearch ?? '';
$hasServerSearch = $currentSearch !== '';

$categoryBaseUrl = url('/categories/' . rawurlencode($catSlug));

$buildCategoryUrl = static function (string $targetSlug, string $sort, string $search): string {
    $query = [];
    if ($sort !== '' && $sort !== 'popular') {
        $query['sort'] = $sort;
    }
    if ($search !== '') {
        $query['q'] = $search;
    }

    return url('/categories/' . rawurlencode($targetSlug)) . (!empty($query) ? '?' . http_build_query($query) : '');
};
?>

<section class="categories-hero categories-hero--detail" aria-labelledby="category-detail-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite categories-hero__cloud el-sprite--drift el-sprite--hide-mobile">
            <?= pg_pixel_svg('air-cloud') ?>
        </span>
        <span class="el-sprite categories-hero__star el-sprite--twinkle el-sprite--hide-tablet">
            <?= pg_pixel_svg('air-star') ?>
        </span>
    </div>
    <div class="container categories-hero__container">
        <nav class="cat-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a>
            <span class="cat-breadcrumb__sep" aria-hidden="true">/</span>
            <a href="<?= e(url('/categories')) ?>">Categories</a>
            <span class="cat-breadcrumb__sep" aria-hidden="true">/</span>
            <span aria-current="page"><?= e($catName) ?></span>
        </nav>

        <div class="categories-hero__inner">
            <div class="categories-hero__copy" data-hero-anim>
                <div class="cat-detail-badge-row">
                    <span class="cat-icon cat-icon--sm cat-icon--<?= e($catSlug) ?>">
                        <?= category_icon_svg($catSlug) ?>
                    </span>
                    <span class="eyebrow">Air Realm // Category</span>
                </div>
                <h1 id="category-detail-heading" class="heading-section"><?= e($catName) ?> Games</h1>
                <p class="text-lead categories-hero__desc">
                    <?= e($catDesc !== '' ? $catDesc : 'Explore playable ' . $catName . ' games directly in your browser.') ?>
                </p>
                <div class="categories-hero__actions">
                    <a href="<?= e(url('/categories')) ?>" class="btn btn--secondary">&larr; All Categories</a>
                    <a href="<?= e(url('/games')) ?>" class="btn btn--ghost">Full Catalog</a>
                </div>
            </div>

            <div class="categories-hero__stats" data-hero-anim>
                <div class="surface-card stat-card cat-stat px-frame">
                    <span class="stat-card__label">Active Games</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format($totalCategoryGames)) ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="px-divider categories-hero__divider" aria-hidden="true">
        <?= pg_pixel_svg('air-wind-strip') ?>
    </div>
</section>

<section class="section section--compact catalog-section" aria-label="<?= e($catName) ?> games listing">
    <div class="container" data-catalog-root data-has-server-filter="<?= $hasServerSearch ? '1' : '0' ?>">
        <?php if ($totalCategoryGames > 0): ?>
            <div class="surface-card catalog-toolbar">
                <form method="get" action="<?= e($categoryBaseUrl) ?>" class="catalog-controls" data-catalog-form>
                    <div class="catalog-controls__search">
                        <label for="category-search" class="sr-only">Search <?= e($catName) ?> games</label>
                        <div class="search-box" data-search-box>
                            <svg class="search-box__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input
                                id="category-search"
                                type="search"
                                name="q"
                                value="<?= e($currentSearch) ?>"
                                placeholder="Search <?= e($catName) ?> games..."
                                autocomplete="off"
                                class="input search-box__input"
                                data-search-input
                                data-catalog-search
                            >
                            <button
                                type="button"
                                class="search-box__clear"
                                data-search-clear
                                aria-label="Clear search"
                                <?= $currentSearch === '' ? 'hidden' : '' ?>
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="catalog-controls__sort">
                        <label for="category-sort" class="catalog-sort-label">Sort by</label>
                        <select id="category-sort" name="sort" class="select catalog-sort-select" data-catalog-sort>
                            <option value="popular"<?= $currentSort === 'popular' ? ' selected' : '' ?>>Popular</option>
                            <option value="newest"<?= $currentSort === 'newest' ? ' selected' : '' ?>>Newest</option>
                            <option value="alpha"<?= $currentSort === 'alpha' ? ' selected' : '' ?>>Alphabetical A-Z</option>
                        </select>
                    </div>

                    <noscript>
                        <button type="submit" class="btn btn--primary">Apply</button>
                    </noscript>
                </form>

                <?php if (!empty($allCategories)): ?>
                    <div class="catalog-filters" role="navigation" aria-label="Switch category">
                        <div class="catalog-chips">
                            <a href="<?= e(url('/categories')) ?>" class="chip">
                                <span>All Categories</span>
                            </a>

                            <?php foreach ($allCategories as $catItem): ?>
                                <?php
                                $itemSlug = (string) ($catItem['slug'] ?? '');
                                $itemName = (string) ($catItem['name'] ?? 'Category');
                                $itemCount = (int) ($catItem['game_count'] ?? 0);
                                $isCurrent = ($itemSlug === $catSlug);
                                ?>
                                <a
                                    href="<?= e($buildCategoryUrl($itemSlug, $currentSort, '')) ?>"
                                    class="chip<?= $isCurrent ? ' is-active' : '' ?>"
                                    <?= $isCurrent ? 'aria-current="page"' : '' ?>
                                >
                                    <span><?= e($itemName) ?></span>
                                    <span class="chip__count"><?= e((string) $itemCount) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="catalog-meta" aria-live="polite">
                <p class="text-sm text-muted" data-catalog-summary>
                    Showing <strong data-catalog-visible-count><?= e((string) $visibleCount) ?></strong>
                    of <strong><?= e((string) $totalCategoryGames) ?></strong> active
                    <?= $totalCategoryGames === 1 ? 'game' : 'games' ?> in <strong><?= e($catName) ?></strong>.
                </p>
                <?php if ($hasServerSearch): ?>
                    <a href="<?= e($categoryBaseUrl) ?>" class="btn btn--ghost btn--sm">Clear Search</a>
                <?php endif; ?>
            </div>

            <div class="grid grid--3 catalog-grid" data-catalog-grid<?= $visibleCount === 0 ? ' hidden' : '' ?>>
                <?php foreach ($gameList as $game): ?>
                    <?php partial('components/game-card', ['game' => $game]); ?>
                <?php endforeach; ?>
            </div>

            <div class="empty-state catalog-empty" data-catalog-empty<?= $visibleCount > 0 ? ' hidden' : '' ?>>
                <span class="badge badge--secondary">No Matches Found</span>
                <h2 class="heading-card">No <?= e($catName) ?> games match your search</h2>
                <p class="text-muted catalog-empty__desc">
                    Try a different keyword or reset the search to see all games in <?= e($catName) ?>.
                </p>
                <a href="<?= e($categoryBaseUrl) ?>" class="btn btn--primary" data-catalog-reset>Reset Search</a>
            </div>
        <?php else: ?>
            <?php if (!empty($allCategories)): ?>
                <div class="surface-card cat-empty-switcher" role="navigation" aria-label="Switch category">
                    <div class="catalog-chips">
                        <a href="<?= e(url('/categories')) ?>" class="chip">
                            <span>All Categories</span>
                        </a>
                        <?php foreach ($allCategories as $catItem): ?>
                            <?php
                            $itemSlug = (string) ($catItem['slug'] ?? '');
                            $itemName = (string) ($catItem['name'] ?? 'Category');
                            $itemCount = (int) ($catItem['game_count'] ?? 0);
                            $isCurrent = ($itemSlug === $catSlug);
                            ?>
                            <a
                                href="<?= e(url('/categories/' . rawurlencode($itemSlug))) ?>"
                                class="chip<?= $isCurrent ? ' is-active' : '' ?>"
                                <?= $isCurrent ? 'aria-current="page"' : '' ?>
                            >
                                <span><?= e($itemName) ?></span>
                                <span class="chip__count"><?= e((string) $itemCount) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="empty-state catalog-empty" data-category-empty>
                <span class="badge badge--neutral">Empty Category</span>
                <h2 class="heading-card">No active games in <?= e($catName) ?> yet</h2>
                <p class="text-muted catalog-empty__desc">
                    There are currently no active titles available in this category. Explore other genres or view the full game catalog.
                </p>
                <div class="cat-empty__actions">
                    <a href="<?= e(url('/categories')) ?>" class="btn btn--primary">Browse Categories</a>
                    <a href="<?= e(url('/games')) ?>" class="btn btn--secondary">Explore Full Catalog</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
