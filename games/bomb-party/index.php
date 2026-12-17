<?php

declare(strict_types=1);

/**
 * Bomb Party is a multiplayer module: no Game Bridge, no score submission.
 * The lobby view is rendered by BombPartyController.
 */
return [
    'engine' => 'multiplayer',
    'view' => 'games/bomb-party',
    'module_script' => 'games/bomb-party/game.js',
    'module_style' => 'games/bomb-party/game.css',
    'use_gsap' => true,
    'use_phaser' => false,
];
