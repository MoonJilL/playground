<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $game
 * @var array<string, mixed>|null $player
 * @var int|null $personalBest
 * @var bool $hasPlayableModule
 * @var array<string, mixed> $gameRuntime
 */
$title = (string) ($game['title'] ?? 'Game');
$slug = (string) ($game['slug'] ?? '');
$description = trim((string) ($game['description'] ?? ''));
$instructions = trim((string) ($game['instructions'] ?? ''));
$controls = trim((string) ($game['controls'] ?? ''));
if ($slug === 'space-defender') {
    $controls = 'Desktop: WASD or Arrow keys to move; auto-fire; P or Esc to pause. Mobile: virtual joystick; auto-fire.';
}
$categoryName = trim((string) ($game['category_name'] ?? 'Game'));

$detailUrl = url('/games/' . rawurlencode($slug));
$catalogUrl = url('/games');
$leaderboardUrl = url('/leaderboard/' . rawurlencode($slug));

$playable = !empty($hasPlayableModule);
$runtime = is_array($gameRuntime ?? null) ? $gameRuntime : [];
$moduleScript = !empty($runtime['module_script']) ? asset((string) $runtime['module_script']) : '';
$engine = (string) ($runtime['engine'] ?? 'canvas');
$stageAspect = (string) ($runtime['aspect_ratio'] ?? '5 / 4');
$stageMarkup = (string) ($runtime['stage_markup'] ?? '');

$activePlayer = $player ?? null;
$bestScore = $personalBest !== null ? (int) $personalBest : 0;
$hasBest = $personalBest !== null;
?>

<section class="play-header" aria-labelledby="play-game-title">
    <div class="container">
        <nav class="play-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a>
            <span class="play-breadcrumb__sep" aria-hidden="true">/</span>
            <a href="<?= e($catalogUrl) ?>">Games</a>
            <span class="play-breadcrumb__sep" aria-hidden="true">/</span>
            <a href="<?= e($detailUrl) ?>"><?= e($title) ?></a>
            <span class="play-breadcrumb__sep" aria-hidden="true">/</span>
            <span aria-current="page">Play</span>
        </nav>

        <div class="play-header__bar">
            <div class="play-header__title-wrap">
                <div class="play-header__badges">
                    <span class="badge badge--primary"><?= e($categoryName) ?></span>
                    <?php if ($playable): ?>
                        <span class="badge badge--accent" data-hud-status>Loading</span>
                    <?php else: ?>
                        <span class="badge badge--secondary">In Development</span>
                    <?php endif; ?>
                </div>
                <h1 id="play-game-title" class="heading-section play-header__title"><?= e($title) ?></h1>
            </div>

            <div class="play-header__actions">
                <?php if ($playable): ?>
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        data-play-mute
                        aria-pressed="false"
                        aria-label="Toggle game sound"
                    >
                        <span data-mute-label>Sound On</span>
                    </button>
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        data-play-pause
                        disabled
                    >
                        Pause
                    </button>
                    <button
                        type="button"
                        class="btn btn--secondary btn--sm"
                        data-play-restart
                        disabled
                    >
                        Restart
                    </button>
                <?php endif; ?>
                <a href="<?= e($detailUrl) ?>" class="btn btn--ghost btn--sm">&larr; Game Details</a>
            </div>
        </div>
    </div>
</section>

<?php if ($playable): ?>
    <section
        class="play-arena-section"
        aria-label="<?= e($title) ?> gameplay area"
        data-game-play-root
        data-game-slug="<?= e($slug) ?>"
        data-game-title="<?= e($title) ?>"
        data-game-engine="<?= e($engine) ?>"
        data-best-score="<?= e((string) $bestScore) ?>"
        data-has-best="<?= $hasBest ? '1' : '0' ?>"
        data-module-url="<?= e($moduleScript) ?>"
    >
        <div class="container play-layout">
            <div class="play-hud" role="region" aria-label="Game scoreboard">
                <div class="surface-card play-hud__item">
                    <span class="play-hud__label">Current Score</span>
                    <span class="play-hud__value pixel-num" data-hud-score>0</span>
                </div>

                <div class="surface-card play-hud__item">
                    <span class="play-hud__label">Your Best</span>
                    <span class="play-hud__value pixel-num" data-hud-best>
                        <?= $hasBest ? e(number_format($bestScore)) : '—' ?>
                    </span>
                </div>

                <div class="surface-card play-hud__item">
                    <span class="play-hud__label">Duration</span>
                    <span class="play-hud__value pixel-num" data-hud-time>00:00</span>
                </div>

                <div class="surface-card play-hud__item play-hud__item--player">
                    <span class="play-hud__label">Player</span>
                    <span class="play-hud__player" data-player-nickname>
                        <?= $activePlayer !== null ? e((string) $activePlayer['nickname']) : 'Guest Player' ?>
                    </span>
                </div>
            </div>

            <div
                id="game-stage"
                class="surface-card play-stage px-frame"
                data-game-stage
                style="--pg-stage-aspect: <?= e($stageAspect) ?>;"
            >
                <div class="play-stage__host" data-game-host>
                    <?= $stageMarkup ?>
                </div>

                <!-- Fullscreen Toggle (shared by all games, handled by game-bridge.js) -->
                <button
                    type="button"
                    class="play-fs-btn"
                    data-play-fullscreen
                    aria-label="Enter fullscreen"
                    aria-pressed="false"
                    title="Enter fullscreen"
                >
                    <svg class="play-fs-icon play-fs-icon--expand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3" />
                    </svg>
                    <svg class="play-fs-icon play-fs-icon--collapse" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3" />
                    </svg>
                </button>

                <!-- Loading Overlay -->
                <div class="play-overlay play-overlay--loading" data-overlay-loading>
                    <div class="play-spinner" aria-hidden="true"></div>
                    <p class="text-sm text-muted">Loading <?= e($title) ?>...</p>
                </div>

                <!-- Ready / Start Overlay -->
                <div class="play-overlay play-overlay--ready" data-overlay-ready hidden>
                    <div class="play-overlay__card">
                        <span class="badge badge--primary"><?= e($categoryName) ?></span>
                        <h2 class="heading-md"><?= e($title) ?></h2>
                        <?php if ($description !== ''): ?>
                            <p class="text-sm text-muted play-overlay__desc"><?= e($description) ?></p>
                        <?php endif; ?>

                        <?php if ($controls !== ''): ?>
                            <div class="play-overlay__controls">
                                <strong>Controls:</strong> <?= e($controls) ?>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert--info play-overlay__identity" data-ready-identity-note>
                            <?php if ($activePlayer !== null): ?>
                                Playing as <strong data-player-nickname><?= e((string) $activePlayer['nickname']) ?></strong>. Your score will be saved automatically when the run ends.
                            <?php else: ?>
                                You will be asked for a quick guest nickname before starting so your high score can be saved.
                            <?php endif; ?>
                        </div>

                        <div class="alert alert--danger play-overlay__error" data-ready-error hidden role="alert"></div>

                        <div class="play-overlay__actions">
                            <button type="button" class="btn btn--primary btn--lg" data-play-start>
                                Start Game
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Paused Overlay -->
                <div class="play-overlay play-overlay--paused" data-overlay-paused hidden>
                    <div class="play-overlay__card play-overlay__card--compact">
                        <span class="badge badge--secondary">Paused</span>
                        <h2 class="heading-md">Game Paused</h2>
                        <p class="text-sm text-muted">Your run timer is paused. Resume when you are ready.</p>
                        <div class="play-overlay__actions">
                            <button type="button" class="btn btn--primary" data-play-resume>Resume</button>
                            <button type="button" class="btn btn--secondary" data-play-restart-overlay>Restart</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="play-info-grid">
                <article class="surface-card play-info-card">
                    <h2 class="heading-card">How to Play</h2>
                    <p class="text-sm text-muted">
                        <?= e($instructions !== '' ? $instructions : 'Score as many points as possible before the run ends.') ?>
                    </p>
                </article>

                <article class="surface-card play-info-card">
                    <h2 class="heading-card">Controls</h2>
                    <p class="text-sm text-muted">
                        <?= e($controls !== '' ? $controls : 'Use keyboard controls on desktop or touch controls on mobile.') ?>
                    </p>
                </article>
            </div>
        </div>

        <!-- Game Over & Score Submission Modal -->
        <div
            class="modal-backdrop"
            id="play-gameover-modal"
            data-play-gameover
            role="dialog"
            aria-modal="true"
            aria-labelledby="gameover-title"
            hidden
        >
            <div class="modal gameover-modal px-frame">
                <div class="gameover-modal__head">
                    <span class="badge badge--secondary">Run Complete</span>
                    <span class="badge badge--accent" data-gameover-new-best hidden>New Personal Best!</span>
                </div>

                <h2 id="gameover-title" class="heading-section gameover-modal__title">Game Over</h2>

                <div class="gameover-stats">
                    <div class="gameover-stat">
                        <span class="gameover-stat__label">Final Score</span>
                        <span class="gameover-stat__value pixel-num" data-gameover-score>0</span>
                    </div>
                    <div class="gameover-stat">
                        <span class="gameover-stat__label">Duration</span>
                        <span class="gameover-stat__value pixel-num" data-gameover-duration>0s</span>
                    </div>
                    <div class="gameover-stat">
                        <span class="gameover-stat__label">Personal Best</span>
                        <span class="gameover-stat__value pixel-num" data-gameover-best>0</span>
                    </div>
                </div>

                <div class="alert alert--info gameover-status" data-gameover-submit-status role="status" aria-live="polite">
                    Saving score...
                </div>

                <div class="gameover-modal__actions">
                    <button type="button" class="btn btn--secondary" data-gameover-retry hidden>
                        Retry Save
                    </button>
                    <button type="button" class="btn btn--primary" data-play-again>
                        Play Again
                    </button>
                    <a href="<?= e($leaderboardUrl) ?>" class="btn btn--secondary">
                        Leaderboard
                    </a>
                    <a href="<?= e($detailUrl) ?>" class="btn btn--ghost">
                        Game Details
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="play-arena-section" aria-label="Game in development">
        <div class="container">
            <div class="empty-state play-coming-soon">
                <span class="badge badge--secondary">Coming in Phase 4</span>
                <h2 class="heading-section"><?= e($title) ?> is in development</h2>
                <p class="text-muted play-coming-soon__desc">
                    This game module has not been published yet. Jump into <strong>Snake Reloaded</strong> right now or explore the game details and catalog.
                </p>
                <div class="play-coming-soon__actions">
                    <a href="<?= e(url('/games/snake-reloaded/play')) ?>" class="btn btn--primary">Play Snake Reloaded</a>
                    <a href="<?= e($detailUrl) ?>" class="btn btn--secondary">Back to Details</a>
                    <a href="<?= e($catalogUrl) ?>" class="btn btn--ghost">Browse Catalog</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>
