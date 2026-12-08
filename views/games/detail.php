<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $game
 * @var array{total_plays: int, high_score: int|null, total_players: int} $stats
 * @var array<int, array<string, mixed>> $relatedGames
 */
$title = (string) ($game['title'] ?? 'Game');
$slug = (string) ($game['slug'] ?? '');
$description = trim((string) ($game['description'] ?? ''));
$instructions = trim((string) ($game['instructions'] ?? ''));
$controls = trim((string) ($game['controls'] ?? ''));
if ($slug === 'space-defender') {
    $controls = 'Desktop: WASD or Arrow keys to move; auto-fire; P or Esc to pause. Mobile: virtual joystick; auto-fire.';
}
$categoryName = trim((string) ($game['category_name'] ?? ''));
$categorySlug = trim((string) ($game['category_slug'] ?? ''));
$thumbnail = trim((string) ($game['thumbnail'] ?? ''));
$isFeatured = (int) ($game['is_featured'] ?? 0) === 1;

$rootPath = (string) app_config('paths.root');
$thumbExists = $thumbnail !== '' && is_file($rootPath . '/' . ltrim($thumbnail, '/'));

$catalogUrl = url('/games');
$playUrl = url('/games/' . rawurlencode($slug) . '/play');
$categoryUrl = $categorySlug !== ''
    ? $catalogUrl . '?category=' . rawurlencode($categorySlug)
    : $catalogUrl;

$gameStats = $stats ?? ['total_plays' => 0, 'high_score' => null, 'total_players' => 0];
$totalPlays = (int) ($gameStats['total_plays'] ?? 0);
$highScore = $gameStats['high_score'] !== null ? (int) $gameStats['high_score'] : null;
$totalPlayers = (int) ($gameStats['total_players'] ?? 0);
$hasStats = $totalPlays > 0;

$relatedList = $relatedGames ?? [];
$relatedHeading = $categoryName !== '' ? 'More ' . $categoryName . ' Games' : 'Related Games';
?>

<section class="detail-hero" aria-labelledby="game-title">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite detail-hero__bubbles el-sprite--float-slow el-sprite--hide-mobile">
            <?= pg_pixel_svg('water-bubbles') ?>
        </span>
    </div>
    <div class="container detail-hero__container">
        <nav class="detail-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a>
            <span class="detail-breadcrumb__sep" aria-hidden="true">/</span>
            <a href="<?= e($catalogUrl) ?>">Games</a>
            <span class="detail-breadcrumb__sep" aria-hidden="true">/</span>
            <span aria-current="page"><?= e($title) ?></span>
        </nav>

        <div class="detail-hero__grid">
            <div class="detail-media px-frame px-scanlines" data-hero-anim>
                <div class="detail-media__badges">
                    <?php if ($isFeatured): ?>
                        <span class="badge badge--secondary">Featured</span>
                    <?php endif; ?>
                    <?php if ($categoryName !== ''): ?>
                        <span class="badge badge--neutral"><?= e($categoryName) ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($thumbExists): ?>
                    <img
                        src="<?= e(asset($thumbnail)) ?>"
                        alt="<?= e($title) ?> game artwork"
                        class="detail-media__img"
                        width="800"
                        height="500"
                        fetchpriority="high"
                    >
                <?php else: ?>
                    <div class="game-placeholder" aria-hidden="true">
                        <span class="game-placeholder__title"><?= e($title) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-summary" data-hero-anim>
                <span class="el-badge">
                    <span class="el-badge__dot" aria-hidden="true"></span>
                    <span>Water Realm // Game Detail</span>
                </span>
                <h1 id="game-title" class="detail-title"><?= e($title) ?></h1>

                <p class="text-lead detail-summary__desc">
                    <?= e($description !== '' ? $description : 'Ready to jump in? Launch this game directly in your browser.') ?>
                </p>

                <div class="detail-meta">
                    <?php if ($categoryName !== ''): ?>
                        <a href="<?= e($categoryUrl) ?>" class="badge badge--primary">
                            <?= e($categoryName) ?>
                        </a>
                    <?php endif; ?>
                    <span class="badge badge--accent">Instant Browser Play</span>
                </div>

                <div class="detail-actions">
                    <a href="<?= e($playUrl) ?>" class="btn btn--primary btn--lg">
                        Play Now
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a href="<?= e($catalogUrl) ?>" class="btn btn--ghost">
                        <span aria-hidden="true">&larr;</span>
                        Back to Catalog
                    </a>
                </div>

                <p class="detail-summary__hint">
                    No download or install required &mdash; the game runs in your browser.
                </p>
            </div>
        </div>
    </div>
    <div class="px-divider detail-hero__wave" aria-hidden="true">
        <?= pg_pixel_svg('water-wave-strip') ?>
    </div>
</section>

<section class="detail-section" aria-labelledby="game-stats-heading">
    <div class="container">
        <div class="detail-section__head">
            <div>
                <span class="eyebrow">Game Statistics</span>
                <h2 id="game-stats-heading" class="heading-section detail-section__title">
                    Player Stats
                </h2>
            </div>
            <?php if ($hasStats): ?>
                <p class="text-sm text-muted detail-section__note">Based on recorded play sessions.</p>
            <?php endif; ?>
        </div>

        <?php if ($hasStats): ?>
            <div class="detail-stats">
                <div class="surface-card stat-card detail-stat">
                    <span class="detail-stat__icon detail-stat__icon--primary" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 20 12 6 21 6 3"></polygon></svg>
                    </span>
                    <span class="stat-card__label">Total Plays</span>
                    <span class="stat-card__value"><?= e(number_format($totalPlays)) ?></span>
                    <span class="detail-stat__hint">Recorded runs</span>
                </div>

                <div class="surface-card stat-card detail-stat">
                    <span class="detail-stat__icon detail-stat__icon--secondary" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8"></path><path d="M12 17v4"></path><path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"></path><path d="M7 4H4v2a3 3 0 0 0 3 3"></path><path d="M17 4h3v2a3 3 0 0 1-3 3"></path></svg>
                    </span>
                    <span class="stat-card__label">High Score</span>
                    <span class="stat-card__value"><?= e(number_format($highScore ?? 0)) ?></span>
                    <span class="detail-stat__hint">Best recorded score</span>
                </div>

                <div class="surface-card stat-card detail-stat">
                    <span class="detail-stat__icon detail-stat__icon--accent" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    </span>
                    <span class="stat-card__label">Total Players</span>
                    <span class="stat-card__value"><?= e(number_format($totalPlayers)) ?></span>
                    <span class="detail-stat__hint">Unique players</span>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state detail-empty" data-stats-empty>
                <span class="badge badge--secondary">No Plays Yet</span>
                <h3 class="heading-card">No scores recorded for this game</h3>
                <p class="text-muted detail-empty__desc">
                    This game has no completed runs in the database yet. Jump in and be the first player to set a high score.
                </p>
                <a href="<?= e($playUrl) ?>" class="btn btn--primary">Play Now</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="detail-section detail-section--soft" aria-labelledby="game-info-heading">
    <div class="container">
        <div class="detail-section__head">
            <div>
                <span class="eyebrow">Game Information</span>
                <h2 id="game-info-heading" class="heading-section detail-section__title">
                    About <?= e($title) ?>
                </h2>
            </div>
            <a href="<?= e($categoryUrl) ?>" class="btn btn--ghost btn--sm">
                Browse <?= e($categoryName !== '' ? $categoryName : 'All') ?> Games
            </a>
        </div>

        <div class="detail-info">
            <div class="detail-info__main">
                <article class="surface-card detail-panel">
                    <h3 class="detail-panel__title">Full Description</h3>
                    <?php if ($description !== ''): ?>
                        <p class="detail-prose"><?= nl2br(e($description)) ?></p>
                    <?php else: ?>
                        <p class="detail-prose detail-prose--muted">A full description for this game has not been added yet.</p>
                    <?php endif; ?>
                </article>

                <article class="surface-card detail-panel">
                    <h3 class="detail-panel__title">How to Play</h3>
                    <?php if ($instructions !== ''): ?>
                        <p class="detail-prose"><?= nl2br(e($instructions)) ?></p>
                    <?php else: ?>
                        <p class="detail-prose detail-prose--muted">Instructions for this game have not been added yet.</p>
                    <?php endif; ?>
                </article>
            </div>

            <aside class="detail-info__side">
                <article class="surface-card detail-panel">
                    <h3 class="detail-panel__title">Controls</h3>
                    <?php if ($controls !== ''): ?>
                        <p class="detail-prose"><?= nl2br(e($controls)) ?></p>
                    <?php else: ?>
                        <p class="detail-prose detail-prose--muted">Control information for this game has not been added yet.</p>
                    <?php endif; ?>
                </article>

                <article class="surface-card detail-panel detail-panel--genre">
                    <h3 class="detail-panel__title">Genre</h3>
                    <?php if ($categoryName !== ''): ?>
                        <a href="<?= e($categoryUrl) ?>" class="badge badge--primary detail-genre"><?= e($categoryName) ?></a>
                        <p class="detail-prose detail-prose--muted detail-genre__desc">
                            Explore every active game in the <?= e($categoryName) ?> category.
                        </p>
                    <?php else: ?>
                        <p class="detail-prose detail-prose--muted">This game has no category assigned.</p>
                    <?php endif; ?>
                </article>
            </aside>
        </div>
    </div>
    <div class="px-divider detail-hero__wave" aria-hidden="true">
        <?= pg_pixel_svg('water-wave-strip') ?>
    </div>
</section>

<section class="detail-section" aria-labelledby="related-games-heading">
    <div class="container">
        <div class="detail-section__head">
            <div>
                <span class="eyebrow">Keep Playing</span>
                <h2 id="related-games-heading" class="heading-section detail-section__title">
                    <?= e($relatedHeading) ?>
                </h2>
            </div>
            <a href="<?= e($catalogUrl) ?>" class="btn btn--ghost btn--sm">View All Games</a>
        </div>

        <?php if (!empty($relatedList)): ?>
            <div class="grid grid--3 detail-related">
                <?php foreach ($relatedList as $relatedGame): ?>
                    <?php partial('components/game-card', ['game' => $relatedGame]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state detail-empty detail-empty--compact">
                <span class="badge badge--neutral">No Related Games</span>
                <h3 class="heading-card">No other games in this category yet</h3>
                <p class="text-muted detail-empty__desc">
                    This game is currently the only active title in its category. Browse the full catalog for more games to play.
                </p>
                <a href="<?= e($catalogUrl) ?>" class="btn btn--primary">Explore the Catalog</a>
            </div>
        <?php endif; ?>
    </div>
</section>
