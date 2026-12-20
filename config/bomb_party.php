<?php

declare(strict_types=1);

/**
 * Bomb Party multiplayer configuration.
 *
 * Values mirror docs/BOMB_PARTY_ARCHITECTURE.md. Public mode is enabled
 * for production; the controlled-test block stays closed.
 */
return [
    'enabled' => true,

    // Closed by default. A server-local override may provision this block
    // for a short, exclusive two-player production test. It must never set
    // the public `enabled` flag at the same time.
    'controlled_test' => [
        'enabled' => false,
        'player_ids' => [],
        'expires_at' => null, // Strict UTC format: YYYY-MM-DDTHH:MM:SSZ
        'max_active_rooms' => 1,
        'max_players_per_room' => 2,
    ],

    'limits' => [
        'max_active_rooms' => 2,
        'max_players_per_room' => 8,
        'min_players_to_start' => 2,
        'max_spectators_per_room' => 8,
    ],

    'room' => [
        'code_length' => 6,
        'lobby_ttl_seconds' => 1800,
        'finished_retention_seconds' => 3600,
        'detail_retention_days' => 7,
    ],

    'poll' => [
        'current_ms' => 2000,
        'waiting_ms' => 4000,
        'lobby_ms' => 4000,
        'lobby_backoff_ms' => [8000, 15000],
        'lobby_backoff_after_seconds' => [60, 180],
        'spectator_ms' => 12000,
        // A finished room keeps a slow poll while the result is shown so a
        // rematch request is noticed; it speeds up to waiting_ms while a
        // rematch window is open. Stops on page hide / leave.
        'result_ms' => 8000,
    ],

    'timer' => [
        // Phase 9E-2: countdown is only applied to turn 1. Every later turn
        // starts in the answering phase immediately (handoff_ms must stay 0).
        'handoff_ms' => 0,
        'countdown_ms' => 5000,
        'fuse_min_ms' => 15000,
        'fuse_max_ms' => 28000,
        // Each consecutive valid answer shortens that player's next fuse by
        // streak_step_ms, never below streak_min_fuse_ms.
        'streak_step_ms' => 1500,
        'streak_min_fuse_ms' => 6000,
        'network_grace_ms' => 500,
    ],

    'lives' => [
        // Central default for every new match/rematch participant.
        'default' => 3,
    ],

    'match' => [
        // Absolute safety cap. Matches can easily run past 15 minutes with
        // 3+ players who keep answering words; when the cap is reached the
        // remaining alive players are ranked (lives, then valid words) and the
        // match finishes with a winner instead of being abandoned.
        'max_match_seconds' => 3600,
    ],

    'rematch' => [
        // How long the host's rematch request stays open for players to ready up.
        'ttl_seconds' => 60,
        // Rematch-ready submissions per minute per player + room.
        'ready_per_minute' => 10,
    ],

    'word' => [
        'min_length' => 3,
        'max_length' => 32,
    ],

    'rate_limits' => [
        'create_per_minute' => 3,
        'join_per_minute' => 10,
        'list_per_minute' => 30,
        'state_per_second' => 1,
        'ready_per_minute' => 10,
        'start_close_per_minute' => 5,
        'word_per_minute' => 30,
        'word_cooldown_seconds' => 1,
    ],

    'cleanup' => [
        'sweep_probability' => 20,
        'max_rooms_per_sweep' => 20,
    ],

    'lexicon' => [
        'max_words' => 400000,
        // Prompt balancing (Phase 9E-2): total candidates and common-word
        // candidates. The dictionary itself is never modified here.
        'min_prompt_word_count' => 30,
        'min_prompt_common_words' => 8,
        'prompt_lengths' => [2, 3],
        'prompt_mix_percent' => [70, 30],
        'acceptance_words' => [
            'makanan',
            'minuman',
            'mainan',
            'bacaan',
            'tulisan',
            'penulis',
            'pembaca',
            'pelajaran',
            'pekerjaan',
            'kebersihan',
            'kebaikan',
            'kendaraan',
            'permainan',
            'bermain',
            'membaca',
            'menulis',
            'berjalan',
            'terbuka',
            'dimakan',
            'pemain',
        ],
    ],
];
