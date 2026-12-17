<?php

declare(strict_types=1);

/**
 * @var array<int, array<string, mixed>> $games
 * @var array<int, array<string, mixed>> $categories
 * @var int $totalActiveGames
 * @var string $activeCategory
 * @var string $activeCategoryName
 * @var string $activeSort
 * @var string $activeSearch
 * @var array<string, mixed>|null $featuredGame
 */
$gameList = $games ?? [];
$categoryList = $categories ?? [];
$totalGames = isset($totalActiveGames) ? (int) $totalActiveGames : count($gameList);
$visibleCount = count($gameList);
$currentCategory = $activeCategory ?? '';
$currentCategoryName = $activeCategoryName ?? '';
$currentSort = $activeSort ?? 'popular';
$currentSearch = $activeSearch ?? '';
$hasServerFilter = ($currentCategory !== '' || $currentSearch !== '');
$featured = $featuredGame ?? null;

// Mixed Layout: the featured showcase is only rendered on the unfiltered
// catalog, and its game is removed from the grid to avoid duplication.
$gridGames = $gameList;
if ($featured !== null) {
    $featuredId = (int) ($featured['id'] ?? 0);
    $gridGames = array_values(array_filter(
        $gameList,
        static fn (array $game): bool => (int) ($game['id'] ?? 0) !== $featuredId
    ));
}

$featuredThumb = $featured !== null ? trim((string) ($featured['thumbnail'] ?? '')) : '';
$featuredRoot = (string) app_config('paths.root');
$featuredThumbExists = $featuredThumb !== '' && is_file($featuredRoot . '/' . ltrim($featuredThumb, '/'));
$featuredSlug = $featured !== null ? (string) ($featured['slug'] ?? '') : '';

$buildCatalogUrl = static function (?string $categorySlug, string $sort, string $search): string {
    $query = [];
    if ($categorySlug !== null && $categorySlug !== '') {
        $query['category'] = $categorySlug;
    }
    if ($sort !== '' && $sort !== 'popular') {
        $query['sort'] = $sort;
    }
    if ($search !== '') {
        $query['q'] = $search;
    }

    return url('/games') . (!empty($query) ? '?' . http_build_query($query) : '');
};
?>

<section class="catalog-hero" aria-labelledby="catalog-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite catalog-hero__droplet el-sprite--float el-sprite--hide-mobile">
            <?= pg_pixel_svg('water-droplet') ?>
        </span>
        <span class="el-sprite catalog-hero__bubbles el-sprite--float-slow el-sprite--hide-tablet">
            <?= pg_pixel_svg('water-bubbles') ?>
        </span>
    </div>
    <div class="container catalog-hero__container">
        <div class="catalog-hero__inner">
            <div class="catalog-hero__copy" data-hero-anim>
                <span class="el-badge">
                    <span class="el-badge__dot" aria-hidden="true"></span>
                    <span>Water Realm // Game Catalog</span>
                </span>
                <h1 id="catalog-heading" class="heading-section">Explore Games</h1>
                <p class="text-lead catalog-hero__desc">
                    Browse all playable 2D mini-games, filter by genre, and launch straight into your next high-score run.
                </p>
            </div>

            <div class="catalog-hero__stats" data-hero-anim>
                <div class="surface-card stat-card catalog-stat px-frame">
                    <span class="stat-card__label">Active Games</span>
                    <span class="stat-card__value pixel-num"><?= e((string) $totalGames) ?></span>
                </div>
                <div class="surface-card stat-card catalog-stat px-frame">
                    <span class="stat-card__label">Categories</span>
                    <span class="stat-card__value pixel-num"><?= e((string) count($categoryList)) ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="px-divider catalog-hero__wave" aria-hidden="true">
        <?= pg_pixel_svg('water-wave-strip') ?>
    </div>
</section>

<section class="section section--compact catalog-section" aria-label="Game catalog controls and listing">
    <div class="container" data-catalog-root data-has-server-filter="<?= $hasServerFilter ? '1' : '0' ?>">
        <div class="surface-card catalog-toolbar">
            <form method="get" action="<?= e(url('/games')) ?>" class="catalog-controls" data-catalog-form>
                <?php if ($currentCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($currentCategory) ?>">
                <?php endif; ?>

                <div class="catalog-controls__search">
                    <label for="catalog-search" class="sr-only">Search games by title</label>
                    <div class="search-box" data-search-box>
                        <svg class="search-box__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input
                            id="catalog-search"
                            type="search"
                            name="q"
                            value="<?= e($currentSearch) ?>"
                            placeholder="Search games by title..."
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
                    <label for="catalog-sort" class="catalog-sort-label">Sort by</label>
                    <select id="catalog-sort" name="sort" class="select catalog-sort-select" data-catalog-sort>
                        <option value="popular"<?= $currentSort === 'popular' ? ' selected' : '' ?>>Popular</option>
                        <option value="newest"<?= $currentSort === 'newest' ? ' selected' : '' ?>>Newest</option>
                        <option value="alpha"<?= $currentSort === 'alpha' ? ' selected' : '' ?>>Alphabetical A-Z</option>
                    </select>
                </div>

                <noscript>
                    <button type="submit" class="btn btn--primary">Apply</button>
                </noscript>
            </form>

            <div class="catalog-filters" role="navigation" aria-label="Filter games by category">
                <div class="catalog-chips">
                    <?php $isAllActive = ($currentCategory === ''); ?>
                    <a
                        href="<?= e($buildCatalogUrl(null, $currentSort, $currentSearch)) ?>"
                        class="chip<?= $isAllActive ? ' is-active' : '' ?>"
                        <?= $isAllActive ? 'aria-current="page"' : '' ?>
                    >
                        <span>All Games</span>
                        <span class="chip__count"><?= e((string) $totalGames) ?></span>
                    </a>

                    <?php foreach ($categoryList as $category): ?>
                        <?php
                        $cSlug = (string) $category['slug'];
                        $cName = (string) $category['name'];
                        $cCount = (int) $category['game_count'];
                        $isCatActive = ($currentCategory === $cSlug);
                        if ($cCount < 1) {
                            // Hide categories that only contain gated/inactive games.
                            continue;
                        }
                        ?>
                        <a
                            href="<?= e($buildCatalogUrl($cSlug, $currentSort, $currentSearch)) ?>"
                            class="chip<?= $isCatActive ? ' is-active' : '' ?>"
                            <?= $isCatActive ? 'aria-current="page"' : '' ?>
                        >
                            <span><?= e($cName) ?></span>
                            <span class="chip__count"><?= e((string) $cCount) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if ($featured !== null): ?>
            <section
                class="catalog-featured px-frame"
                data-catalog-featured
                data-title="<?= e(strtolower((string) ($featured['title'] ?? ''))) ?>"
                aria-labelledby="catalog-featured-title"
            >
                <a
                    href="<?= e(url('/games/' . rawurlencode($featuredSlug))) ?>"
                    class="catalog-featured__media px-scanlines"
                    aria-label="View <?= e((string) ($featured['title'] ?? '')) ?>"
                >
                    <span class="badge badge--secondary catalog-featured__flag">Featured</span>
                    <?php
                    $featuredRatingValue = isset($featured['rating_avg']) && $featured['rating_avg'] !== null
                        ? (float) $featured['rating_avg']
                        : null;
                    $featuredRatingCount = isset($featured['rating_count']) ? (int) $featured['rating_count'] : 0;
                    ?>
                    <?php if ($featuredRatingValue !== null && $featuredRatingCount > 0): ?>
                        <span class="game-card__rating">
                            <?php partial('components/rating-stars', [
                                'rating' => $featuredRatingValue,
                                'count' => $featuredRatingCount,
                                'showCount' => true,
                                'size' => 'sm',
                            ]); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($featuredThumbExists): ?>
                        <img
                            src="<?= e(asset($featuredThumb)) ?>"
                            alt="<?= e((string) ($featured['title'] ?? '')) ?> game preview"
                            class="catalog-featured__thumb"
                            width="800"
                            height="500"
                        >
                    <?php else: ?>
                        <div class="game-placeholder" aria-hidden="true">
                            <span class="game-placeholder__title"><?= e((string) ($featured['title'] ?? '')) ?></span>
                        </div>
                    <?php endif; ?>
                </a>

                <div class="catalog-featured__body">
                    <span class="eyebrow">Featured Game</span>
                    <h2 id="catalog-featured-title" class="heading-card catalog-featured__title">
                        <?= e((string) ($featured['title'] ?? '')) ?>
                    </h2>
                    <p class="catalog-featured__meta">
                        <span class="badge badge--neutral"><?= e((string) ($featured['category_name'] ?? 'Game')) ?></span>
                        <span class="text-caption">Instant Play</span>
                    </p>
                    <p class="text-muted catalog-featured__desc">
                        <?= e((string) ($featured['description'] ?? '')) ?>
                    </p>
                    <div class="catalog-featured__actions">
                        <a href="<?= e(url('/games/' . rawurlencode($featuredSlug) . '/play')) ?>" class="btn btn--primary">
                            Play Now
                        </a>
                        <a href="<?= e(url('/games/' . rawurlencode($featuredSlug))) ?>" class="btn btn--ghost">
                            View Details
                        </a>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <div class="catalog-meta" aria-live="polite">
            <p class="text-sm text-muted" data-catalog-summary>
                Showing <strong data-catalog-visible-count><?= e((string) $visibleCount) ?></strong>
                of <strong><?= e((string) $totalGames) ?></strong> active games<?= $currentCategoryName !== '' ? ' in <strong>' . e($currentCategoryName) . '</strong>' : '' ?>.
            </p>
            <?php if ($hasServerFilter): ?>
                <a href="<?= e(url('/games')) ?>" class="btn btn--ghost btn--sm">Reset Filters</a>
            <?php endif; ?>
        </div>

        <div class="grid grid--3 catalog-grid" data-catalog-grid<?= count($gridGames) === 0 ? ' hidden' : '' ?>>
            <?php foreach ($gridGames as $game): ?>
                <?php partial('components/game-card', ['game' => $game]); ?>
            <?php endforeach; ?>
        </div>

        <div class="empty-state catalog-empty" data-catalog-empty<?= $visibleCount > 0 ? ' hidden' : '' ?>>
            <span class="badge badge--secondary">No Matches Found</span>
            <h2 class="heading-card">No games match your current filter</h2>
            <p class="text-muted catalog-empty__desc">
                Try clearing your search keyword or switching back to all categories to explore every game.
            </p>
            <a href="<?= e(url('/games')) ?>" class="btn btn--primary" data-catalog-reset>Reset Filters</a>
        </div>
    </div>
</section>
