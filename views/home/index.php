<?php

declare(strict_types=1);

/**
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

$categoryIcons = [
    'adventure' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>',
    'arcade' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="6"/><line x1="6" y1="12" x2="10" y2="12"/><line x1="8" y1="10" x2="8" y2="14"/><circle cx="15" cy="11" r="1"/><circle cx="17.5" cy="13" r="1"/></svg>',
    'puzzle' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802.48-.968.925-.202.541-.32 1.097-.32 1.484 0 .647.522 1.17 1.169 1.17.647 0 1.17.522 1.17 1.17v.66H4v-5.12a1.17 1.17 0 0 1 1.17-1.17c.387 0 .943-.118 1.484-.32.445-.166.995-.498.925-.968a.98.98 0 0 1 .276-.837l1.611-1.611a2.41 2.41 0 0 1 3.408 0l1.568 1.568c.23.23.556.338.878.289.6-.09 1.186-.32 1.68-.69V4h4.439v3.85z"/></svg>',
    'action' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
    'quiz' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
];
?>

<!-- 1. Hero Section -->
<section class="hero" aria-labelledby="hero-heading">
    <div class="hero__orb hero__orb--primary" aria-hidden="true"></div>
    <div class="hero__orb hero__orb--accent" aria-hidden="true"></div>

    <div class="container hero__grid">
        <div class="hero__content">
            <span class="badge badge--primary" data-hero-anim>Web-Based 2D Mini Gaming Platform</span>
            <h1 id="hero-heading" class="heading-hero" data-hero-anim>
                PLAY. <span class="text-gradient">EXPLORE.</span> REPEAT.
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
                    <span><?= e((string) $platformStats['active_games']) ?> Browser Games</span>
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
            <div class="hero-float hero-float--top" data-hero-float>
                <span class="hero-float__icon hero-float__icon--secondary" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z"/></svg>
                </span>
                <div>
                    <div class="hero-float__title"><?= e((string) count($featuredList)) ?> Featured Titles</div>
                    <div class="hero-float__sub">Curated Picks Ready</div>
                </div>
            </div>

            <div class="hero-showcase">
                <div class="hero-showcase__media">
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
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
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
                <p class="text-muted">Hand-picked adventures built to jump straight into from desktop or mobile.</p>
            </div>
            <a href="<?= e(url('/games')) ?>" class="btn btn--secondary">Browse All Games &rarr;</a>
        </div>

        <?php if (!empty($featuredList)): ?>
            <div class="featured-grid" data-stagger-group>
                <?php foreach ($featuredList as $game): ?>
                    <?php
                    $fSlug = (string) $game['slug'];
                    $fTitle = (string) $game['title'];
                    $fThumb = trim((string) ($game['thumbnail'] ?? ''));
                    $fThumbExists = $fThumb !== '' && is_file($rootPath . '/' . ltrim($fThumb, '/'));
                    ?>
                    <article class="card card--interactive featured-card" data-stagger-item>
                        <a href="<?= e(url('/games/' . rawurlencode($fSlug))) ?>" class="featured-card__media" aria-label="Explore <?= e($fTitle) ?>">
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
                    $iconSvg = $categoryIcons[$cSlug] ?? $categoryIcons['arcade'];
                    ?>
                    <a
                        href="<?= e(url('/games?category=' . rawurlencode($cSlug))) ?>"
                        class="card card--interactive category-card category-card--<?= e($cSlug) ?>"
                        data-stagger-item
                    >
                        <span class="category-card__icon"><?= $iconSvg ?></span>
                        <h3 class="category-card__title"><?= e((string) $category['name']) ?></h3>
                        <p class="category-card__desc"><?= e((string) ($category['description'] ?? '')) ?></p>
                        <div class="category-card__meta">
                            <span><?= e((string) $cCount) ?> <?= $cCount === 1 ? 'Game' : 'Games' ?></span>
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
            <div class="highlight-card" data-stagger-item>
                <div class="highlight-card__value"><?= e((string) $platformStats['active_games']) ?></div>
                <div class="highlight-card__label">Playable 2D Games</div>
                <p class="highlight-card__desc">Original arcade, adventure, puzzle, action, and quiz titles in one place.</p>
            </div>

            <div class="highlight-card" data-stagger-item>
                <div class="highlight-card__value"><?= e((string) $platformStats['total_categories']) ?></div>
                <div class="highlight-card__label">Curated Genres</div>
                <p class="highlight-card__desc">Organized categories so you can discover your next challenge in seconds.</p>
            </div>

            <div class="highlight-card" data-stagger-item>
                <div class="highlight-card__value">0</div>
                <div class="highlight-card__label">Sign-Up Friction</div>
                <p class="highlight-card__desc">Pick a nickname and start playing immediately without email or password forms.</p>
            </div>

            <div class="highlight-card" data-stagger-item>
                <div class="highlight-card__value">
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
        <div class="cta-banner" data-reveal-section>
            <div class="cta-banner__copy">
                <span class="cta-banner__eyebrow">Jump Right In</span>
                <h2 id="cta-heading" class="cta-banner__title">Ready to Claim the Top Spot?</h2>
                <p class="cta-banner__desc">
                    Choose a game, enter your nickname, and set a record on the Playground leaderboard.
                </p>
            </div>

            <div class="cta-banner__actions">
                <a href="<?= e(url('/games')) ?>" class="btn btn--secondary btn--lg">Explore All Games</a>
                <a href="<?= e(url('/leaderboard')) ?>" class="btn btn--outline-light btn--lg">View Leaderboard</a>
            </div>
        </div>
    </div>
</section>
