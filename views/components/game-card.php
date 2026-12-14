<?php

declare(strict_types=1);

/**
 * Reusable Pixel-Art Game Card component.
 *
 * Expected variables:
 * @var array<string, mixed> $game
 */
$slug = (string) ($game['slug'] ?? '');
$title = (string) ($game['title'] ?? 'Untitled Game');
$description = (string) ($game['description'] ?? '');
$categoryName = (string) ($game['category_name'] ?? 'Game');
$categorySlug = (string) ($game['category_slug'] ?? '');
$thumbnail = trim((string) ($game['thumbnail'] ?? ''));
$playCount = isset($game['play_count']) ? (int) $game['play_count'] : 0;
$sortOrder = isset($game['sort_order']) ? (int) $game['sort_order'] : 0;
$gameId = isset($game['id']) ? (int) $game['id'] : 0;
$ratingAvg = isset($game['rating_avg']) && $game['rating_avg'] !== null
    ? (float) $game['rating_avg']
    : null;
$ratingCount = isset($game['rating_count']) ? (int) $game['rating_count'] : 0;
$createdTs = !empty($game['created_at']) ? (int) strtotime((string) $game['created_at']) : 0;

$rootPath = (string) app_config('paths.root');
$thumbExists = $thumbnail !== '' && is_file($rootPath . '/' . ltrim($thumbnail, '/'));
$detailUrl = url('/games/' . rawurlencode($slug));
$playUrl = url('/games/' . rawurlencode($slug) . '/play');
?>
<article
    class="card card--interactive game-card px-frame"
    data-animate-card
    data-game-card
    data-game-id="<?= e((string) $gameId) ?>"
    data-title="<?= e(strtolower($title)) ?>"
    data-category="<?= e($categorySlug) ?>"
    data-play-count="<?= e((string) $playCount) ?>"
    data-sort-order="<?= e((string) $sortOrder) ?>"
    data-created-ts="<?= e((string) $createdTs) ?>"
>
    <a href="<?= e($detailUrl) ?>" class="game-card__media px-scanlines" aria-label="View <?= e($title) ?>">
        <span class="badge badge--primary game-card__badge"><?= e($categoryName) ?></span>
        <?php if ($ratingAvg !== null && $ratingCount > 0): ?>
            <span class="game-card__rating">
                <?php partial('components/rating-stars', [
                    'rating' => $ratingAvg,
                    'count' => $ratingCount,
                    'showCount' => true,
                    'size' => 'sm',
                ]); ?>
            </span>
        <?php endif; ?>
        <?php if ($thumbExists): ?>
            <img
                src="<?= e(asset($thumbnail)) ?>"
                alt="<?= e($title) ?> game preview"
                class="game-card__thumb"
                width="800"
                height="500"
                loading="lazy"
            >
        <?php else: ?>
            <div class="game-placeholder" aria-hidden="true">
                <span class="game-placeholder__title"><?= e($title) ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="game-card__body">
        <h3 class="game-card__title">
            <a href="<?= e($detailUrl) ?>"><?= e($title) ?></a>
        </h3>
        <p class="game-card__desc"><?= e($description) ?></p>

        <div class="game-card__footer">
            <?php if ($playCount > 0): ?>
                <span class="badge badge--neutral pixel-num"><?= e((string) $playCount) ?> plays</span>
            <?php else: ?>
                <span class="badge badge--neutral">Instant Play</span>
            <?php endif; ?>
            <a href="<?= e($playUrl) ?>" class="game-card__play">
                <span>Play Now</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</article>
