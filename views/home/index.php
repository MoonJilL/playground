<?php

declare(strict_types=1);

/**
 * Homepage View — ELEMENT 1: FIRE THEME
 *
 * @var array<int, array<string, mixed>> $featuredGames
 * @var array<int, array<string, mixed>> $popularGames
 * @var array<int, array<string, mixed>> $categories
 * @var array{active_games: int, total_categories: int, total_plays: int, total_players: int} $stats
 */
$featuredList = $featuredGames ?? [];
$popularList = $popularGames ?? [];
$categoryList = $categories ?? [];
$platformStats = $stats ?? ['active_games' => 0, 'total_categories' => 0, 'total_plays' => 0, 'total_players' => 0];

$heroGame = $featuredList[0] ?? ($popularList[0] ?? null);
$heroGameSlug = $heroGame ? (string) $heroGame['slug'] : '';
$heroThumb = $heroGame ? trim((string) ($heroGame['thumbnail'] ?? '')) : '';
$rootPath = (string) app_config('paths.root');
$heroThumbExists = $heroThumb !== '' && is_file($rootPath . '/' . ltrim($heroThumb, '/'));
?>

<!-- 1. Hero Section (FIRE ARENA) -->
<section class="hero hero--fire" aria-labelledby="hero-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite hero__flame hero__flame--left el-sprite--float el-sprite--hide-mobile">
            <?= pg_pixel_svg('fire-flame') ?>
        </span>
        <span class="el-sprite hero__burst hero__burst--top el-sprite--twinkle el-sprite--hide-tablet">
            <?= pg_pixel_svg('fire-burst') ?>
        </span>
        <span class="el-sprite hero__flame hero__flame--right el-sprite--float-slow el-sprite--hide-mobile">
            <?= pg_pixel_svg('fire-flame') ?>
        </span>
        <span class="px-particle px-particle--rise hero__spark--1"></span>
        <span class="px-particle px-particle--rise hero__spark--2"></span>
        <span class="px-particle px-particle--rise hero__spark--3"></span>
    </div>

    <div class="container hero__grid">
        <div class="hero__content">
            <span class="el-badge" data-hero-anim>
                <span class="el-badge__dot" aria-hidden="true"></span>
                <span>Fire Realm // Browser Arcade</span>
            </span>

            <h1 id="hero-heading" class="heading-hero hero__title" data-hero-anim>
                PLAY.
                <span class="px-glitch text-gradient hero__title-glitch" data-text="EXPLORE.">EXPLORE.</span>
                REPEAT.
            </h1>

            <p class="text-lead hero__desc" data-hero-anim>
                Discover your next favorite game. Play, compete, and challenge yourself.
            </p>

            <div class="hero__actions" data-hero-anim>
                <a href="<?= e(url('/games')) ?>" class="btn btn--primary btn--lg">Explore Games</a>
                <a href="<?= e($heroGameSlug !== '' ? url('/games/' . rawurlencode($heroGameSlug) . '/play') : url('/games')) ?>" class="btn btn--secondary btn--lg">Play Now</a>
            </div>

            <div class="hero__meta" data-hero-anim>
                <span class="hero__meta-item">
                    <span class="hero__meta-dot" aria-hidden="true"></span>
                    <span class="pixel-num"><?= e((string) $platformStats['active_games']) ?></span> Browser Games
                </span>
                <span class="hero__meta-item">
                    <span class="hero__meta-dot" aria-hidden="true"></span>
                    <span>Instant Nickname Play</span>
                </span>
                <span class="hero__meta-item">
                    <span class="hero__meta-dot" aria-hidden="true"></span>
                    <span>Desktop &amp; Mobile Ready</span>
                </span>
            </div>
        </div>

        <div class="hero__visual" data-hero-visual>
            <div class="hero-controller-crest el-sprite--float-slow" aria-hidden="true" data-hero-float>
                <?= pg_pixel_svg('fire-controller', 'hero-controller-crest__svg') ?>
            </div>

            <div class="hero-float hero-float--top" data-hero-float>
                <span class="hero-float__icon hero-float__icon--secondary" aria-hidden="true">
                    <?= pg_pixel_svg('fire-burst') ?>
                </span>
                <div>
                    <div class="hero-float__title pixel-num"><?= e((string) count($featuredList)) ?> Featured</div>
                    <div class="hero-float__sub">Curated Arcade Picks</div>
                </div>
            </div>

            <div class="hero-showcase px-frame">
                <div class="hero-showcase__media px-scanlines">
                    <?php if ($heroGame && $heroThumbExists): ?>
                        <img
                            src="<?= e(asset($heroThumb)) ?>"
                            alt="<?= e((string) $heroGame['title']) ?> featured showcase"
                            class="hero-showcase__img"
                            width="800"
                            height="500"
                        >
                    <?php else: ?>
                        <div class="game-placeholder">
                            <span class="game-placeholder__title"><?= e($heroGame ? (string) $heroGame['title'] : 'Playground Arcade') ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="hero-showcase__overlay">
                        <span class="hero-showcase__kicker">Featured Spotlight</span>
                        <div class="hero-showcase__title"><?= e($heroGame ? (string) $heroGame['title'] : 'Playground') ?></div>
                    </div>
                </div>

                <div class="hero-showcase__bar">
                    <div class="hero-showcase__info">
                        <span class="hero-showcase__label"><?= e($heroGame ? (string) ($heroGame['category_name'] ?? 'Featured') : 'Platform') ?></span>
                        <span class="hero-showcase__sub">No downloads &bull; Instant browser play</span>
                    </div>
                    <a
                        href="<?= e($heroGameSlug !== '' ? url('/games/' . rawurlencode($heroGameSlug)) : url('/games')) ?>"
                        class="btn btn--primary btn--sm"
                    >
                        View Game
                    </a>
                </div>
            </div>

            <div class="hero-float hero-float--bottom" data-hero-float>
                <span class="hero-float__icon hero-float__icon--accent" aria-hidden="true">
                    <?= pg_pixel_svg('earth-trophy') ?>
                </span>
                <div>
                    <div class="hero-float__title">Live Leaderboards</div>
                    <div class="hero-float__sub">Global &amp; Per-Game Ranks</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Featured Games -->
<section id="featured-games" class="section" aria-labelledby="featured-heading">
    <div class="container">
        <div class="section__header" data-reveal-section>
            <div class="section__header-copy">
                <span class="eyebrow">Featured Showcase</span>
                <h2 id="featured-heading" class="heading-section">Featured Games</h2>
                <p class="text-muted">Hand-picked pixel adventures built to jump straight into from desktop or mobile.</p>
            </div>
            <a href="<?= e(url('/games')) ?>" class="btn btn--secondary">Browse All Games &rarr;</a>
        </div>

        <?php if (!empty($featuredList)): ?>
            <div class="featured-grid" data-stagger-group>
                <?php foreach ($featuredList as $index => $game): ?>
                    <?php
                    $fSlug = (string) $game['slug'];
                    $fTitle = (string) $game['title'];
                    $fThumb = trim((string) ($game['thumbnail'] ?? ''));
                    $fThumbExists = $fThumb !== '' && is_file($rootPath . '/' . ltrim($fThumb, '/'));
                    ?>
                    <article class="card card--interactive featured-card px-frame<?= $index === 0 ? ' featured-card--lead' : '' ?>" data-stagger-item>
                        <a href="<?= e(url('/games/' . rawurlencode($fSlug))) ?>" class="featured-card__media px-scanlines" aria-label="Explore <?= e($fTitle) ?>">
                            <div class="featured-card__badges">
                                <span class="badge badge--secondary">Featured</span>
                                <span class="badge badge--primary"><?= e((string) ($game['category_name'] ?? 'Game')) ?></span>
                            </div>
                            <?php if ($fThumbExists): ?>
                                <img
                                    src="<?= e(asset($fThumb)) ?>"
                                    alt="<?= e($fTitle) ?> showcase artwork"
                                    class="featured-card__thumb"
                                    width="800"
                                    height="500"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="game-placeholder" aria-hidden="true">
                                    <span class="game-placeholder__title"><?= e($fTitle) ?></span>
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="featured-card__body">
                            <h3 class="featured-card__title">
                                <a href="<?= e(url('/games/' . rawurlencode($fSlug))) ?>"><?= e($fTitle) ?></a>
                            </h3>
                            <p class="featured-card__desc"><?= e((string) $game['description']) ?></p>

                            <?php if (!empty($game['controls'])): ?>
                                <div class="featured-card__controls">
                                    <strong>Controls:</strong> <?= e((string) $game['controls']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="featured-card__actions">
                                <a href="<?= e(url('/games/' . rawurlencode($fSlug) . '/play')) ?>" class="btn btn--primary">Play Now</a>
                                <a href="<?= e(url('/games/' . rawurlencode($fSlug))) ?>" class="btn btn--ghost">Game Details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="text-muted">No featured games are active right now.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 3. Popular Games -->
<section id="popular-games" class="section popular-section" aria-labelledby="popular-heading">
    <div class="container">
        <div class="section__header" data-reveal-section>
            <div class="section__header-copy">
                <span class="eyebrow">Ready to Play</span>
                <h2 id="popular-heading" class="heading-section">Popular Games</h2>
                <p class="text-muted">Quick arcade, puzzle, action, and quiz challenges crafted for high-score runs.</p>
            </div>
            <a href="<?= e(url('/games')) ?>" class="btn btn--secondary">Explore Catalog &rarr;</a>
        </div>

        <?php if (!empty($popularList)): ?>
            <div class="popular-grid" data-stagger-group>
                <?php foreach ($popularList as $game): ?>
                    <div data-stagger-item>
                        <?php partial('components/game-card', ['game' => $game]); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="text-muted">No games available yet.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. Game Categories -->
<section id="categories" class="section" aria-labelledby="categories-heading">
    <div class="container">
        <div class="section__header" data-reveal-section>
            <div class="section__header-copy">
                <span class="eyebrow">Pick Your Genre</span>
                <h2 id="categories-heading" class="heading-section">Game Categories</h2>
                <p class="text-muted">Jump directly into the style of gameplay you enjoy most.</p>
            </div>
            <a href="<?= e(url('/categories')) ?>" class="btn btn--ghost">All Categories &rarr;</a>
        </div>

        <?php if (!empty($categoryList)): ?>
            <div class="categories-grid" data-stagger-group>
                <?php foreach ($categoryList as $category): ?>
                    <?php
                    $cSlug = (string) $category['slug'];
                    $cCount = (int) $category['game_count'];
                    ?>
                    <a
                        href="<?= e(url('/games?category=' . rawurlencode($cSlug))) ?>"
                        class="card card--interactive category-card category-card--<?= e($cSlug) ?>"
                        data-stagger-item
                    >
                        <span class="category-card__icon"><?= category_icon_svg($cSlug) ?></span>
                        <h3 class="category-card__title"><?= e((string) $category['name']) ?></h3>
                        <p class="category-card__desc"><?= e((string) ($category['description'] ?? '')) ?></p>
                        <div class="category-card__meta">
                            <span class="pixel-num"><?= e((string) $cCount) ?> <?= $cCount === 1 ? 'Game' : 'Games' ?></span>
                            <span aria-hidden="true">&rarr;</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="text-muted">Categories will appear here once configured.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 5. Platform Highlights -->
<section id="highlights" class="section section--compact" aria-labelledby="highlights-heading">
    <div class="container">
        <div class="section__header" data-reveal-section>
            <div class="section__header-copy">
                <span class="eyebrow">Why Playground</span>
                <h2 id="highlights-heading" class="heading-section">Built for Instant Fun</h2>
                <p class="text-muted">Everything runs right in your browser with lightweight performance and fair high-score tracking.</p>
            </div>
        </div>

        <div class="highlights-grid" data-stagger-group>
            <div class="highlight-card px-frame" data-stagger-item>
                <div class="highlight-card__value pixel-num"><?= e((string) $platformStats['active_games']) ?></div>
                <div class="highlight-card__label">Playable 2D Games</div>
                <p class="highlight-card__desc">Original arcade, adventure, puzzle, action, and quiz titles in one place.</p>
            </div>

            <div class="highlight-card px-frame" data-stagger-item>
                <div class="highlight-card__value pixel-num"><?= e((string) $platformStats['total_categories']) ?></div>
                <div class="highlight-card__label">Curated Genres</div>
                <p class="highlight-card__desc">Organized categories so you can discover your next challenge in seconds.</p>
            </div>

            <div class="highlight-card px-frame" data-stagger-item>
                <div class="highlight-card__value pixel-num">0</div>
                <div class="highlight-card__label">Sign-Up Friction</div>
                <p class="highlight-card__desc">Pick a nickname and start playing immediately without email or password forms.</p>
            </div>

            <div class="highlight-card px-frame" data-stagger-item>
                <div class="highlight-card__value pixel-num">
                    <?= $platformStats['total_plays'] > 0 ? e((string) $platformStats['total_plays']) : '100%' ?>
                </div>
                <div class="highlight-card__label">
                    <?= $platformStats['total_plays'] > 0 ? 'Recorded Runs' : 'Browser Native' ?>
                </div>
                <p class="highlight-card__desc">
                    <?= $platformStats['total_plays'] > 0
                        ? 'Verified runs submitted by players across global and per-game leaderboards.'
                        : 'Responsive controls tailored for desktop keyboards and mobile touchscreens.' ?>
                </p>
            </div>
        </div>
    </div>
</section>

<!-- 6. Closing CTA -->
<section class="section cta-section" aria-labelledby="cta-heading">
    <div class="container">
        <div class="cta-banner px-frame" data-reveal-section>
            <div class="cta-banner__decor" aria-hidden="true">
                <?= pg_pixel_svg('fire-flame', 'cta-banner__flame el-sprite--float') ?>
                <?= pg_pixel_svg('fire-burst', 'cta-banner__burst el-sprite--twinkle') ?>
            </div>

            <div class="cta-banner__copy">
                <span class="cta-banner__eyebrow">Jump Right In</span>
                <h2 id="cta-heading" class="cta-banner__title">Ready to Claim the Top Spot?</h2>
                <p class="cta-banner__desc">
                    Choose a game, enter your nickname, and set a record on the Playground leaderboard.
                </p>
            </div>

            <div class="cta-banner__actions">
                <a href="<?= e(url('/games')) ?>" class="btn btn--accent btn--lg">Explore All Games</a>
                <a href="<?= e(url('/leaderboard')) ?>" class="btn btn--outline-light btn--lg">View Leaderboard</a>
            </div>
        </div>
    </div>
</section>
