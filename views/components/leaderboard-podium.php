<?php

declare(strict_types=1);

/**
 * Top-Three Championship Podium — ELEMENT 3: EARTH THEME
 *
 * @var array<int, array<string, mixed>> $podiumEntries
 * @var string $mode 'global'|'game'
 * @var int $currentPlayerId
 * @var string $ctaUrl
 */
$entries = array_values($podiumEntries ?? []);
$lbMode = ($mode ?? 'global') === 'game' ? 'game' : 'global';
$viewerId = (int) ($currentPlayerId ?? 0);
$claimUrl = $ctaUrl ?? url('/games');

$initialsOf = static function (string $nickname): string {
    $parts = preg_split('/\s+/u', trim($nickname)) ?: [];
    $initials = '';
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
    return $initials !== '' ? $initials : 'P';
};

$tierLabels = [
    1 => '1st Place',
    2 => '2nd Place',
    3 => '3rd Place',
];

$tierSprites = [
    1 => 'earth-trophy',
    2 => 'earth-medal-2',
    3 => 'earth-medal-3',
];
?>
<div class="lb-podium" role="list" aria-label="Top three players" data-stagger-group>
    <?php for ($rank = 1; $rank <= 3; $rank++): ?>
        <?php $entry = $entries[$rank - 1] ?? null; ?>
        <?php $sprite = function_exists('pg_pixel_svg') ? pg_pixel_svg($tierSprites[$rank], 'lb-podium-card__crest') : ''; ?>
        <?php if (is_array($entry)): ?>
            <?php
            $pId = (int) ($entry['player_id'] ?? 0);
            $nickname = (string) ($entry['nickname'] ?? 'Player');
            $isViewer = $viewerId > 0 && $pId === $viewerId;
            $scoreVal = $lbMode === 'game'
                ? (int) ($entry['best_score'] ?? 0)
                : (int) ($entry['total_best_score'] ?? 0);

            if ($lbMode === 'game') {
                $plays = (int) ($entry['play_count'] ?? 0);
                $ts = strtotime((string) ($entry['achieved_at'] ?? '') . ' UTC');
                $dateStr = $ts !== false ? gmdate('M j, Y', $ts) : '—';
                $metaLine = $plays . ' ' . ($plays === 1 ? 'run' : 'runs') . ' · ' . $dateStr;
            } else {
                $gamesPlayed = (int) ($entry['games_played'] ?? 0);
                $totalPlays = (int) ($entry['total_plays'] ?? 0);
                $metaLine = $gamesPlayed . ' ' . ($gamesPlayed === 1 ? 'game' : 'games')
                    . ' · ' . $totalPlays . ' ' . ($totalPlays === 1 ? 'run' : 'runs');
            }
            ?>
            <article
                class="surface-card lb-podium-card lb-podium-card--rank-<?= e((string) $rank) ?> px-frame<?= $isViewer ? ' is-viewer' : '' ?>"
                role="listitem"
                data-podium-rank="<?= e((string) $rank) ?>"
                data-stagger-item
            >
                <div class="lb-podium-card__top">
                    <span class="lb-rank-pill lb-rank-pill--<?= e((string) $rank) ?>">
                        #<?= e((string) $rank) ?> <?= e($tierLabels[$rank]) ?>
                    </span>
                    <?php if ($isViewer): ?>
                        <span class="badge badge--accent">You</span>
                    <?php endif; ?>
                </div>

                <?php if ($sprite !== ''): ?>
                    <div class="lb-podium-card__crest-wrap" aria-hidden="true"><?= $sprite ?></div>
                <?php endif; ?>

                <div class="lb-podium-card__avatar" aria-hidden="true">
                    <?= e($initialsOf($nickname)) ?>
                </div>

                <h3 class="lb-podium-card__name"><?= e($nickname) ?></h3>

                <div class="lb-podium-card__score-wrap">
                    <span class="lb-podium-card__score-label">
                        <?= $lbMode === 'game' ? 'Best Score' : 'Total Best Score' ?>
                    </span>
                    <span class="lb-podium-card__score pixel-num"><?= e(number_format($scoreVal)) ?></span>
                </div>

                <p class="lb-podium-card__meta"><?= e($metaLine) ?></p>
            </article>
        <?php else: ?>
            <article
                class="surface-card lb-podium-card lb-podium-card--rank-<?= e((string) $rank) ?> lb-podium-card--open"
                role="listitem"
                data-podium-open="<?= e((string) $rank) ?>"
                data-stagger-item
            >
                <div class="lb-podium-card__top">
                    <span class="lb-rank-pill lb-rank-pill--<?= e((string) $rank) ?>">
                        #<?= e((string) $rank) ?> <?= e($tierLabels[$rank]) ?>
                    </span>
                </div>

                <?php if ($sprite !== ''): ?>
                    <div class="lb-podium-card__crest-wrap" aria-hidden="true"><?= $sprite ?></div>
                <?php endif; ?>

                <div class="lb-podium-card__avatar lb-podium-card__avatar--open" aria-hidden="true">?</div>

                <h3 class="lb-podium-card__name lb-podium-card__name--open">Open Spot</h3>
                <p class="lb-podium-card__meta">No player in #<?= e((string) $rank) ?> yet.</p>

                <a href="<?= e($claimUrl) ?>" class="btn btn--secondary btn--sm">Play to Claim</a>
            </article>
        <?php endif; ?>
    <?php endfor; ?>
</div>
