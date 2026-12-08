<?php

declare(strict_types=1);

/**
 * Per-game server-side runtime and score plausibility limits (MVP basic anti-cheat).
 *
 * Keys are game slugs. Any score submission outside these bounds is rejected
 * by `POST /api/scores`.
 */
return [
    'snake-reloaded' => [
        'min_duration' => 1,
        'max_score' => 100000,
        'max_score_per_second' => 150,
    ],
    'brain-battle' => [
        'min_duration' => 1,
        'max_score' => 50000,
        'max_score_per_second' => 2000,
    ],
    'pixel-jumper' => [
        'min_duration' => 1,
        'max_score' => 250000,
        'max_score_per_second' => 300,
    ],
    'space-defender' => [
        'min_duration' => 1,
        'max_score' => 500000,
        'max_score_per_second' => 600,
    ],
    'gem-match' => [
        'min_duration' => 1,
        'max_score' => 250000,
        'max_score_per_second' => 1000,
    ],
    'dungeon-escape' => [
        'min_duration' => 1,
        'max_score' => 200000,
        'max_score_per_second' => 400,
    ],
];
