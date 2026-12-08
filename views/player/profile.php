<?php

declare(strict_types=1);

/**
 * @var array<string, mixed>|null $player
 * @var array{
 *     total_plays: int,
 *     best_score: int|null,
 *     total_best_score: int,
 *     unique_games: int,
 *     best_game: array<string, mixed>|null
 * } $stats
 * @var array<int, array<string, mixed>> $recentHistory
 * @var array<string, mixed>|null $flash
 */
$playerData = $player ?? null;
$flashData = isset($flash) && is_array($flash) ? $flash : null;

if ($playerData === null) {
    partial('components/player-onboarding', [
        'redirectTo' => '/profile',
        'flash' => $flashData,
        'heading' => 'Who are you, Player?',
        'subheading' => 'Choose a nickname to create your guest profile, track stats, and view your game history.',
    ]);
    return;
}

$playerId = (int) ($playerData['id'] ?? 0);
$nickname = (string) ($playerData['nickname'] ?? 'Player');
$createdAtRaw = (string) ($playerData['created_at'] ?? '');
$joinedTimestamp = $createdAtRaw !== '' ? strtotime($createdAtRaw . ' UTC') : false;
$joinedLabel = $joinedTimestamp !== false ? gmdate('M j, Y', $joinedTimestamp) : 'Today';

$initials = '';
$parts = preg_split('/\s+/u', trim($nickname)) ?: [];
foreach ($parts as $part) {
    if ($part === '') {
        continue;
    }
    $char = function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
    $initials .= function_exists('mb_strtoupper') ? mb_strtoupper($char, 'UTF-8') : strtoupper($char);
    if ((function_exists('mb_strlen') ? mb_strlen($initials, 'UTF-8') : strlen($initials)) >= 2) {
        break;
    }
}
if ($initials === '') {
    $initials = 'P';
}

$profileStats = $stats ?? [
    'total_plays' => 0,
    'best_score' => null,
    'total_best_score' => 0,
    'unique_games' => 0,
    'best_game' => null,
];
$totalPlays = (int) ($profileStats['total_plays'] ?? 0);
$totalBestScore = (int) ($profileStats['total_best_score'] ?? 0);
$uniqueGames = (int) ($profileStats['unique_games'] ?? 0);
$bestGame = is_array($profileStats['best_game'] ?? null) ? $profileStats['best_game'] : null;
$hasHistory = $totalPlays > 0;
$recentList = $recentHistory ?? [];

$flashType = $flashData['type'] ?? '';
$flashMessage = isset($flashData['message']) ? (string) $flashData['message'] : '';
$inputNickname = isset($flashData['old_nickname']) && $flashType === 'error'
    ? (string) $flashData['old_nickname']
    : $nickname;
?>

<section class="player-hero" aria-labelledby="profile-heading">
    <div class="el-decor-layer" aria-hidden="true">
        <span class="el-sprite player-hero__sun el-sprite--drift el-sprite--hide-mobile">
            <?= pg_pixel_svg('light-sun') ?>
        </span>
        <span class="el-sprite player-hero__spark-1 el-sprite--twinkle el-sprite--hide-mobile">
            <?= pg_pixel_svg('light-spark') ?>
        </span>
        <span class="el-sprite player-hero__spark-2 el-sprite--twinkle el-sprite--hide-tablet">
            <?= pg_pixel_svg('light-spark') ?>
        </span>
        <span class="el-sprite player-hero__beam el-sprite--float-slow el-sprite--hide-tablet">
            <?= pg_pixel_svg('light-beam') ?>
        </span>
    </div>
    <div class="container player-hero__container">
        <div class="player-hero__card" data-hero-anim>
            <div class="player-hero__identity">
                <div class="player-avatar px-frame" aria-hidden="true" data-player-avatar><?= e($initials) ?></div>
                <div class="player-hero__copy">
                    <span class="el-badge">
                        <span class="el-badge__dot" aria-hidden="true"></span>
                        <span>Light Realm // Player ID</span>
                    </span>
                    <h1 id="profile-heading" class="heading-section player-hero__name" data-player-nickname><?= e($nickname) ?></h1>
                    <div class="player-hero__meta">
                        <span class="badge badge--primary" data-player-id-badge>Player #<?= e((string) $playerId) ?></span>
                        <span class="badge badge--neutral">Joined <?= e($joinedLabel) ?></span>
                    </div>
                </div>
            </div>

            <div class="player-hero__actions">
                <a href="<?= e(url('/history')) ?>" class="btn btn--secondary">View History</a>
                <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Play Games</a>
            </div>
        </div>

        <nav class="player-subnav" aria-label="Player sections">
            <a href="<?= e(url('/profile')) ?>" class="player-subnav__link is-active" aria-current="page">Profile Overview</a>
            <a href="<?= e(url('/history')) ?>" class="player-subnav__link">Game History</a>
        </nav>
    </div>
</section>

<section class="player-section" aria-labelledby="nickname-settings-heading">
    <div class="container">
        <div class="profile-layout">
            <article class="surface-card profile-panel">
                <div class="profile-panel__head">
                    <div>
                        <span class="eyebrow">Identity Settings</span>
                        <h2 id="nickname-settings-heading" class="heading-card">Manage Nickname</h2>
                    </div>
                    <span class="badge badge--accent">ID #<?= e((string) $playerId) ?> Preserved</span>
                </div>

                <p class="text-sm text-muted">
                    Update your display name anytime. Changing your nickname updates this exact player profile without resetting your stats or scores.
                </p>

                <form
                    method="post"
                    action="<?= e(url('/player/identity')) ?>"
                    class="profile-nickname-form"
                    data-player-identity-form="profile"
                    novalidate
                >
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="redirect_to" value="/profile">

                    <div class="form-field">
                        <label for="profile-nickname-input" class="form-label">Display Nickname</label>
                        <div class="profile-nickname-form__row">
                            <input
                                id="profile-nickname-input"
                                name="nickname"
                                type="text"
                                class="input<?= $flashType === 'error' ? ' is-invalid' : '' ?>"
                                value="<?= e($inputNickname) ?>"
                                placeholder="Enter your nickname"
                                minlength="2"
                                maxlength="24"
                                autocomplete="nickname"
                                required
                                data-nickname-input
                            >
                            <button type="submit" class="btn btn--primary" data-submit-btn>
                                <span data-submit-label>Save Nickname</span>
                            </button>
                        </div>
                        <span class="form-hint">2–24 characters. Letters, numbers, spaces, dots, underscores, or hyphens.</span>
                    </div>

                    <?php if ($flashMessage !== ''): ?>
                        <div
                            class="alert <?= $flashType === 'success' ? 'alert--success' : 'alert--danger' ?>"
                            data-form-feedback
                            role="status"
                            aria-live="polite"
                        >
                            <?= e($flashMessage) ?>
                        </div>
                    <?php else: ?>
                        <div class="alert" data-form-feedback role="status" aria-live="polite" hidden></div>
                    <?php endif; ?>
                </form>
            </article>

            <aside class="surface-card profile-panel profile-panel--info">
                <span class="eyebrow">Guest Session</span>
                <h2 class="heading-card">How Guest Identity Works</h2>
                <ul class="profile-checklist">
                    <li>No email or password needed to play and track stats.</li>
                    <li>Your session is verified by a secure HttpOnly cookie.</li>
                    <li>Two players may share the same nickname — your Player ID stays unique.</li>
                    <li>Clearing browser cookies removes access to this local guest identity.</li>
                </ul>
            </aside>
        </div>
    </div>
</section>

<section class="player-section player-section--soft" aria-labelledby="player-stats-heading">
    <div class="container">
        <div class="player-section__head">
            <div>
                <span class="eyebrow">Performance Summary</span>
                <h2 id="player-stats-heading" class="heading-section">Your Stats</h2>
            </div>
            <?php if ($hasHistory): ?>
                <a href="<?= e(url('/history')) ?>" class="btn btn--ghost btn--sm">Full History &rarr;</a>
            <?php endif; ?>
        </div>

        <?php if ($hasHistory): ?>
            <div class="profile-stats" data-stagger-group>
                <div class="surface-card stat-card profile-stat px-frame" data-stagger-item>
                    <span class="stat-card__label">Total Games Played</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format($totalPlays)) ?></span>
                    <span class="profile-stat__hint">Completed play sessions</span>
                </div>

                <div class="surface-card stat-card profile-stat px-frame" data-stagger-item>
                    <span class="stat-card__label">Total Best Score</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format($totalBestScore)) ?></span>
                    <span class="profile-stat__hint">Sum of personal bests</span>
                </div>

                <div class="surface-card stat-card profile-stat px-frame" data-stagger-item>
                    <span class="stat-card__label">Different Games</span>
                    <span class="stat-card__value pixel-num"><?= e(number_format($uniqueGames)) ?></span>
                    <span class="profile-stat__hint">Unique titles played</span>
                </div>

                <div class="surface-card stat-card profile-stat profile-stat--highlight px-frame" data-stagger-item>
                    <span class="stat-card__label">Top Scoring Game</span>
                    <?php if ($bestGame !== null): ?>
                        <?php if (!empty($bestGame['is_active'])): ?>
                            <a href="<?= e(url('/games/' . rawurlencode((string) $bestGame['slug']))) ?>" class="profile-stat__game-link">
                                <?= e((string) $bestGame['title']) ?>
                            </a>
                        <?php else: ?>
                            <span class="profile-stat__game-name"><?= e((string) $bestGame['title']) ?></span>
                        <?php endif; ?>
                        <span class="profile-stat__hint">Best score: <?= e(number_format((int) $bestGame['best_score'])) ?></span>
                    <?php else: ?>
                        <span class="stat-card__value">&mdash;</span>
                        <span class="profile-stat__hint">No runs yet</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($recentList)): ?>
                <div class="profile-recent">
                    <div class="profile-recent__head">
                        <h3 class="heading-card">Recent Runs</h3>
                        <a href="<?= e(url('/history')) ?>" class="btn btn--ghost btn--sm">See All (<?= e(number_format($totalPlays)) ?>)</a>
                    </div>

                    <div class="surface-card history-table-wrap">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th scope="col">Game</th>
                                    <th scope="col">Score</th>
                                    <th scope="col">Duration</th>
                                    <th scope="col">Played</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentList as $entry): ?>
                                    <?php
                                    $entryTs = strtotime((string) ($entry['created_at'] ?? '') . ' UTC');
                                    $entryDate = $entryTs !== false ? gmdate('M j, Y · H:i', $entryTs) . ' UTC' : '—';
                                    $isActiveGame = (int) ($entry['game_is_active'] ?? 0) === 1;
                                    ?>
                                    <tr>
                                        <td data-label="Game">
                                            <?php if ($isActiveGame): ?>
                                                <a href="<?= e(url('/games/' . rawurlencode((string) $entry['game_slug']))) ?>" class="history-game-link">
                                                    <?= e((string) $entry['game_title']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span><?= e((string) $entry['game_title']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Score" class="history-score pixel-num">
                                            <?= e(number_format((int) ($entry['score'] ?? 0))) ?>
                                        </td>
                                        <td data-label="Duration">
                                            <?= e(format_duration((int) ($entry['duration_seconds'] ?? 0))) ?>
                                        </td>
                                        <td data-label="Played" class="text-muted">
                                            <?= e($entryDate) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state player-empty" data-profile-stats-empty>
                <span class="badge badge--secondary">No Plays Yet</span>
                <h3 class="heading-card">No game history recorded yet</h3>
                <p class="text-muted player-empty__desc">
                    Pick a game from the catalog and finish a run to unlock your personal stats, best scores, and match history.
                </p>
                <div class="player-empty__actions">
                    <a href="<?= e(url('/games')) ?>" class="btn btn--primary">Explore Games</a>
                    <a href="<?= e(url('/history')) ?>" class="btn btn--secondary">View History Page</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
