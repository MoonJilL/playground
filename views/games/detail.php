<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $game
 * @var array{total_plays: int, high_score: int|null, total_players: int} $stats
 * @var array<int, array<string, mixed>> $relatedGames
 * @var array{rating_avg: float|null, rating_count: int} $ratingSummary
 * @var array<int, array<string, mixed>> $reviews
 * @var int $reviewsTotal
 * @var int $reviewsCurrentPage
 * @var int $reviewsTotalPages
 * @var array<string, mixed>|null $currentPlayer
 * @var array<string, mixed>|null $currentPlayerReview
 * @var array<string, mixed>|null $reviewNotice
 * @var array{rating: int, review_text: string} $reviewFormData
 * @var array<string, string> $reviewErrors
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

$ratingValue = $ratingSummary['rating_avg'] ?? null;
$ratingCount = (int) ($ratingSummary['rating_count'] ?? 0);
$hasRatings = $ratingValue !== null && $ratingCount > 0;

$reviewPlayer = $currentPlayer ?? null;
$ownReview = $currentPlayerReview ?? null;
$ownReviewId = $ownReview !== null ? (int) ($ownReview['id'] ?? 0) : 0;
$ownReviewHidden = $ownReview !== null && (int) ($ownReview['is_visible'] ?? 1) === 0;
$reviewFormAction = $ownReviewId > 0
    ? url('/games/' . rawurlencode($slug) . '/reviews/' . $ownReviewId)
    : url('/games/' . rawurlencode($slug) . '/reviews');
$reviewRating = max(0, min(5, (int) ($reviewFormData['rating'] ?? 0)));
$reviewText = (string) ($reviewFormData['review_text'] ?? '');
$reviewTextLength = function_exists('mb_strlen')
    ? mb_strlen($reviewText, 'UTF-8')
    : strlen($reviewText);
$reviewErrors = isset($reviewErrors) && is_array($reviewErrors) ? $reviewErrors : [];
$reviewNoticeData = is_array($reviewNotice ?? null) ? $reviewNotice : null;
$reviewNoticeType = (string) ($reviewNoticeData['type'] ?? 'info');
$reviewNoticeClass = in_array($reviewNoticeType, ['success', 'info', 'warning'], true)
    ? 'alert--' . $reviewNoticeType
    : 'alert--danger';
$reviewList = is_array($reviews ?? null) ? $reviews : [];
$reviewsPage = max(1, (int) ($reviewsCurrentPage ?? 1));
$reviewsPages = max(1, (int) ($reviewsTotalPages ?? 1));
$reviewsCount = max(0, (int) ($reviewsTotal ?? 0));
$buildReviewsPageUrl = static function (int $targetPage) use ($slug): string {
    $pageUrl = url('/games/' . rawurlencode($slug));
    if ($targetPage > 1) {
        $pageUrl .= '?reviews_page=' . $targetPage;
    }
    return $pageUrl . '#reviews';
};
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

                <div class="detail-rating">
                    <?php if ($hasRatings): ?>
                        <?php partial('components/rating-stars', [
                            'rating' => $ratingValue,
                            'count' => $ratingCount,
                            'showCount' => false,
                            'size' => 'md',
                        ]); ?>
                        <a href="#reviews" class="detail-rating__link">
                            <?= e(number_format($ratingCount)) ?> <?= $ratingCount === 1 ? 'review' : 'reviews' ?>
                        </a>
                    <?php else: ?>
                        <a href="#reviews" class="detail-rating__empty">
                            <span aria-hidden="true">&#9733;</span>
                            No reviews yet &mdash; write the first
                        </a>
                    <?php endif; ?>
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

<section class="detail-section reviews-section" id="reviews" aria-labelledby="reviews-heading">
    <div class="container">
        <div class="detail-section__head">
            <div>
                <span class="eyebrow">Community</span>
                <h2 id="reviews-heading" class="heading-section detail-section__title">
                    Ratings &amp; Reviews
                </h2>
            </div>
            <p class="text-sm text-muted detail-section__note">
                <?= $reviewsCount > 0
                    ? e(number_format($reviewsCount)) . ' visible ' . ($reviewsCount === 1 ? 'review' : 'reviews')
                    : 'Be the first player to rate this game.' ?>
            </p>
        </div>

        <?php if ($reviewNoticeData !== null && !empty($reviewNoticeData['message'])): ?>
            <div class="alert <?= e($reviewNoticeClass) ?> reviews-notice" role="status">
                <?= e((string) $reviewNoticeData['message']) ?>
            </div>
        <?php endif; ?>

        <div class="reviews-layout">
            <aside class="surface-card reviews-summary" aria-label="Rating summary">
                <span class="eyebrow">Player Rating</span>
                <div class="reviews-summary__score">
                    <strong class="reviews-summary__average">
                        <?= $hasRatings ? e(number_format((float) $ratingValue, 1)) : '&mdash;' ?>
                    </strong>
                    <span class="reviews-summary__max">/ 5</span>
                </div>

                <?php if ($hasRatings): ?>
                    <?php partial('components/rating-stars', [
                        'rating' => $ratingValue,
                        'count' => $ratingCount,
                        'showCount' => false,
                        'showValue' => false,
                        'size' => 'lg',
                    ]); ?>
                    <p class="text-sm text-muted">
                        Based on <?= e(number_format($ratingCount)) ?>
                        visible <?= $ratingCount === 1 ? 'review' : 'reviews' ?>.
                    </p>
                <?php else: ?>
                    <p class="text-sm text-muted">No ratings have been published for this game yet.</p>
                <?php endif; ?>

                <a href="#review-form" class="btn btn--secondary btn--sm reviews-summary__cta">
                    <?= $reviewPlayer !== null ? ($ownReview !== null ? 'Edit your review' : 'Write a review') : 'Set a nickname to review' ?>
                </a>
            </aside>

            <div class="reviews-form-column">
                <?php if ($reviewPlayer === null): ?>
                    <div class="surface-card reviews-cta" id="review-form">
                        <span class="badge badge--secondary">Guest Identity Required</span>
                        <h3 class="heading-card">Set a nickname to leave a review</h3>
                        <p class="text-sm text-muted">
                            Your guest identity keeps one review per game and lets you edit or delete it later.
                            No email or password is required.
                        </p>
                        <button type="button" class="btn btn--primary" data-open-nickname-modal>
                            Set Nickname
                        </button>
                    </div>
                <?php else: ?>
                    <form
                        method="post"
                        action="<?= e($reviewFormAction) ?>"
                        class="surface-card review-form"
                        id="review-form"
                        data-review-form
                    >
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

                        <div class="review-form__head">
                            <div>
                                <span class="eyebrow"><?= $ownReview !== null ? 'Your Review' : 'Write a Review' ?></span>
                                <h3 class="heading-card">
                                    <?= $ownReview !== null ? 'Update your rating' : 'Rate ' . e($title) ?>
                                </h3>
                            </div>
                            <?php if ($ownReview !== null): ?>
                                <span class="badge badge--<?= $ownReviewHidden ? 'danger' : 'accent' ?>">
                                    <?= $ownReviewHidden ? 'Hidden by moderation' : 'Published' ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if ($ownReviewHidden): ?>
                            <div class="alert alert--warning review-form__notice" role="status">
                                This review is hidden by moderation. Only you and administrators can see it.
                                Editing it will not restore its public visibility.
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($reviewErrors['general'])): ?>
                            <p class="form-error" role="alert"><?= e($reviewErrors['general']) ?></p>
                        <?php endif; ?>

                        <fieldset class="form-field review-rating-field">
                            <legend class="form-label">Your rating</legend>
                            <div class="rating-input" data-review-rating-input>
                                <?php for ($star = 5; $star >= 1; $star--): ?>
                                    <input
                                        type="radio"
                                        id="review-rating-<?= e((string) $star) ?>"
                                        name="rating"
                                        value="<?= e((string) $star) ?>"
                                        <?= $reviewRating === $star ? 'checked' : '' ?>
                                        required
                                    >
                                    <label for="review-rating-<?= e((string) $star) ?>">
                                        <span class="rating-input__star" aria-hidden="true">&#9733;</span>
                                        <span class="sr-only"><?= e((string) $star) ?> star<?= $star === 1 ? '' : 's' ?></span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                            <span class="form-hint">Choose 1 to 5 stars. Your rating is required.</span>
                            <?php if (!empty($reviewErrors['rating'])): ?>
                                <span class="form-error" id="review-rating-error"><?= e($reviewErrors['rating']) ?></span>
                            <?php endif; ?>
                        </fieldset>

                        <div class="form-field">
                            <label for="review-text" class="form-label">
                                Review <span class="text-muted">(optional)</span>
                            </label>
                            <textarea
                                id="review-text"
                                name="review_text"
                                class="textarea"
                                rows="4"
                                maxlength="500"
                                placeholder="Share a short thought about the game..."
                                data-review-text
                                <?= !empty($reviewErrors['review_text']) ? 'aria-invalid="true" aria-describedby="review-text-error"' : '' ?>
                            ><?= e($reviewText) ?></textarea>
                            <div class="review-form__meta">
                                <span class="form-hint">Plain text only. Reviews are public.</span>
                                <span class="form-hint" data-review-counter>
                                    <?= e((string) $reviewTextLength) ?> / 500
                                </span>
                            </div>
                            <?php if (!empty($reviewErrors['review_text'])): ?>
                                <span class="form-error" id="review-text-error"><?= e($reviewErrors['review_text']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="review-form__actions">
                            <button type="submit" class="btn btn--primary" data-submit-btn>
                                <?= $ownReview !== null ? 'Update Review' : 'Publish Review' ?>
                            </button>
                            <span class="text-caption text-muted">
                                <?= $ownReview !== null ? 'Your existing review will be updated.' : 'One review per player per game.' ?>
                            </span>
                        </div>
                    </form>

                    <?php if ($ownReview !== null && $ownReviewId > 0): ?>
                        <form
                            method="post"
                            action="<?= e(url('/games/' . rawurlencode($slug) . '/reviews/' . $ownReviewId . '/delete')) ?>"
                            class="review-delete"
                            data-review-delete-form
                        >
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <button type="submit" class="btn btn--ghost btn--sm">Delete my review</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="reviews-list-head">
            <div>
                <span class="eyebrow">Latest</span>
                <h3 class="heading-card">Player Reviews</h3>
            </div>
            <span class="badge badge--neutral"><?= e(number_format($reviewsCount)) ?> total</span>
        </div>

        <?php if (!empty($reviewList)): ?>
            <div class="reviews-list">
                <?php foreach ($reviewList as $review): ?>
                    <?php
                    $reviewRowId = (int) ($review['id'] ?? 0);
                    $reviewName = trim((string) ($review['player_nickname'] ?? 'Player'));
                    if ($reviewName === '') {
                        $reviewName = 'Player';
                    }
                    $reviewRatingValue = (float) ($review['rating'] ?? 0);
                    $reviewBody = trim((string) ($review['review_text'] ?? ''));
                    $reviewCreatedTs = strtotime((string) ($review['created_at'] ?? '') . ' UTC');
                    $reviewUpdatedTs = strtotime((string) ($review['updated_at'] ?? '') . ' UTC');
                    $reviewDateLabel = $reviewCreatedTs !== false ? gmdate('M j, Y', $reviewCreatedTs) : 'Unknown date';
                    $reviewDateTime = $reviewCreatedTs !== false ? gmdate('c', $reviewCreatedTs) : '';
                    $reviewWasEdited = $reviewCreatedTs !== false
                        && $reviewUpdatedTs !== false
                        && $reviewUpdatedTs > $reviewCreatedTs + 1;
                    $reviewIsOwn = $reviewPlayer !== null
                        && (int) ($reviewPlayer['id'] ?? 0) === (int) ($review['player_id'] ?? 0);
                    $reviewInitial = function_exists('mb_substr')
                        ? mb_substr($reviewName, 0, 1, 'UTF-8')
                        : substr($reviewName, 0, 1);
                    ?>
                    <article class="surface-card review-item" data-review-id="<?= e((string) $reviewRowId) ?>">
                        <div class="review-item__head">
                            <span class="review-item__avatar" aria-hidden="true"><?= e(strtoupper($reviewInitial)) ?></span>
                            <div class="review-item__identity">
                                <h4 class="review-item__name">
                                    <?= e($reviewName) ?>
                                    <?php if ($reviewIsOwn): ?>
                                        <span class="badge badge--accent">Your review</span>
                                    <?php endif; ?>
                                </h4>
                                <div class="review-item__meta">
                                    <?php partial('components/rating-stars', [
                                        'rating' => $reviewRatingValue,
                                        'count' => 0,
                                        'showCount' => false,
                                        'size' => 'sm',
                                    ]); ?>
                                    <time datetime="<?= e($reviewDateTime) ?>"><?= e($reviewDateLabel) ?></time>
                                    <?php if ($reviewWasEdited): ?>
                                        <span class="badge badge--neutral">Edited</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($reviewBody !== ''): ?>
                            <p class="review-item__text"><?= nl2br(e($reviewBody)) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($reviewsPages > 1): ?>
                <nav class="reviews-pagination" aria-label="Reviews pagination">
                    <?php if ($reviewsPage > 1): ?>
                        <a href="<?= e($buildReviewsPageUrl($reviewsPage - 1)) ?>" class="btn btn--secondary btn--sm">&larr; Newer</a>
                    <?php endif; ?>
                    <span class="text-sm text-muted">
                        Page <?= e((string) $reviewsPage) ?> of <?= e((string) $reviewsPages) ?>
                    </span>
                    <?php if ($reviewsPage < $reviewsPages): ?>
                        <a href="<?= e($buildReviewsPageUrl($reviewsPage + 1)) ?>" class="btn btn--secondary btn--sm">Older &rarr;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state reviews-empty">
                <span class="badge badge--secondary">No Reviews Yet</span>
                <h3 class="heading-card">This game is waiting for its first review</h3>
                <p class="text-muted">
                    <?= $reviewPlayer !== null
                        ? 'Share your rating and help the next player decide.'
                        : 'Set a nickname to leave the first rating and review.' ?>
                </p>
                <a href="#review-form" class="btn btn--primary">
                    <?= $reviewPlayer !== null ? 'Write the first review' : 'Set a nickname' ?>
                </a>
            </div>
        <?php endif; ?>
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
