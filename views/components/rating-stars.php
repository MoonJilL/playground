<?php

declare(strict_types=1);

/**
 * Reusable accessible rating display.
 *
 * Expected variables:
 * @var float|int|string|null $rating
 * @var int|string|null $count
 * @var bool|null $showCount
 * @var bool|null $showValue
 * @var string|null $size
 */
$ratingValue = isset($rating) && $rating !== null && is_numeric($rating)
    ? max(0.0, min(5.0, (float) $rating))
    : null;
$reviewCount = isset($count) ? max(0, (int) $count) : 0;
$displayCount = isset($showCount) ? (bool) $showCount : true;
$displayValue = isset($showValue) ? (bool) $showValue : true;
$ratingSize = isset($size) ? strtolower(trim((string) $size)) : 'md';
if (!in_array($ratingSize, ['sm', 'md', 'lg'], true)) {
    $ratingSize = 'md';
}

if ($ratingValue === null) {
    return;
}

$ratingLabel = number_format($ratingValue, 1) . ' out of 5 stars';
if ($reviewCount > 0) {
    $ratingLabel .= ' from ' . $reviewCount . ' review' . ($reviewCount === 1 ? '' : 's');
}
?>
<span class="rating rating--<?= e($ratingSize) ?>" role="img" aria-label="<?= e($ratingLabel) ?>">
    <span class="rating__stars" aria-hidden="true">
        <?php for ($star = 1; $star <= 5; $star++): ?>
            <?php
            $fill = $ratingValue - ($star - 1);
            $starClass = $fill >= 1 ? ' is-full' : ($fill >= 0.5 ? ' is-half' : '');
            ?>
            <span class="rating__star<?= $starClass ?>">&#9733;</span>
        <?php endfor; ?>
    </span>
    <?php if ($displayValue): ?>
        <span class="rating__value" aria-hidden="true"><?= e(number_format($ratingValue, 1)) ?></span>
    <?php endif; ?>
    <?php if ($displayCount && $reviewCount > 0): ?>
        <span class="rating__count" aria-hidden="true">(<?= e((string) $reviewCount) ?>)</span>
    <?php endif; ?>
</span>
