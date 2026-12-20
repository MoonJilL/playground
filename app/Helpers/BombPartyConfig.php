<?php

declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Read-only access to config/bomb_party.php with invariant validation.
 *
 * Invariants are asserted once per request:
 * - handoff_ms must stay 0: turns after the first start in the answering
 *   phase immediately (ready_at = created_at);
 * - countdown_ms >= 0 (first-turn countdown before the fuse starts);
 * - fuse_min_ms > 0 and fuse_max_ms >= fuse_min_ms;
 * - streak_step_ms >= 0 and 0 < streak_min_fuse_ms <= fuse_min_ms;
 * - network_grace_ms >= 0;
 * - lives.default is an integer between 1 and 10;
 * - 2 <= min_players_to_start <= max_players_per_room <= 8;
 * - max_active_rooms >= 1 and all poll intervals > 0;
 * - lexicon thresholds are non-negative.
 */
final class BombPartyConfig
{
    /**
     * @var array<string, mixed>|null
     */
    private static ?array $config = null;

    /**
     * Return the whole configuration after asserting invariants.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$config === null) {
            $file = (string) app_config('paths.config') . '/bomb_party.php';
            $loaded = is_file($file) ? require $file : [];
            if (!is_array($loaded)) {
                throw new RuntimeException('Bomb Party configuration must return an array.');
            }

            // Server-local override for development, QA, and an explicitly
            // provisioned controlled production test (gitignored).
            $localFile = dirname($file) . '/bomb_party.local.php';
            if (is_file($localFile)) {
                $local = require $localFile;
                if (is_array($local)) {
                    $loaded = array_replace_recursive($loaded, $local);
                }
            }

            self::assertInvariants($loaded);
            self::$config = $loaded;
        }

        return self::$config;
    }

    /**
     * Read a configuration value using dot notation.
     *
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $value = self::all();

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Whether the feature flag is enabled.
     */
    public static function enabled(): bool
    {
        return self::get('enabled', false) === true;
    }

    /**
     * Whether the exclusive controlled-test block is configured.
     */
    public static function controlledTestEnabled(): bool
    {
        return self::get('controlled_test.enabled', false) === true;
    }

    /**
     * Verified player IDs allowed to use controlled-test mode.
     *
     * @return array<int, int>
     */
    public static function controlledTestPlayerIds(): array
    {
        $ids = self::get('controlled_test.player_ids', []);
        if (!is_array($ids)) {
            return [];
        }

        return array_values(array_map('intval', $ids));
    }

    /**
     * UTC expiry for controlled-test mode, or null when unavailable.
     */
    public static function controlledTestExpiresAt(): ?DateTimeImmutable
    {
        $raw = self::get('controlled_test.expires_at');
        if (!is_string($raw)) {
            return null;
        }

        return self::parseControlledTestExpiry($raw);
    }

    /**
     * Effective active-room cap for the current access mode.
     */
    public static function activeRoomLimit(): int
    {
        if (self::controlledTestEnabled()) {
            return max(1, (int) self::get('controlled_test.max_active_rooms', 1));
        }

        return max(1, (int) self::get('limits.max_active_rooms', 2));
    }

    /**
     * Effective player cap for a newly created room.
     */
    public static function activeMaxPlayersPerRoom(): int
    {
        if (self::controlledTestEnabled()) {
            return max(2, (int) self::get('controlled_test.max_players_per_room', 2));
        }

        return max(2, (int) self::get('limits.max_players_per_room', 8));
    }

    /**
     * Starting lives for every match participant (central configuration).
     */
    public static function startingLives(): int
    {
        $value = (int) self::get('lives.default', 3);

        return $value >= 1 ? $value : 3;
    }

    /**
     * Parse the strict UTC controlled-test expiry format.
     */
    private static function parseControlledTestExpiry(string $raw): ?DateTimeImmutable
    {
        $raw = trim($raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $raw) !== 1) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i:s\Z',
            $raw,
            new DateTimeZone('UTC')
        );
        if (!$date instanceof DateTimeImmutable) {
            return null;
        }

        $errors = DateTimeImmutable::getLastErrors();
        if (is_array($errors) && ((int) ($errors['warning_count'] ?? 0) > 0 || (int) ($errors['error_count'] ?? 0) > 0)) {
            return null;
        }

        return $date;
    }

    /**
     * Throw when the configuration violates a documented invariant.
     *
     * @param array<string, mixed> $config
     */
    public static function assertInvariants(array $config): void
    {
        $handoff = (int) ($config['timer']['handoff_ms'] ?? -1);
        $countdown = (int) ($config['timer']['countdown_ms'] ?? -1);
        $fuseMin = (int) ($config['timer']['fuse_min_ms'] ?? 0);
        $fuseMax = (int) ($config['timer']['fuse_max_ms'] ?? 0);
        $streakStep = (int) ($config['timer']['streak_step_ms'] ?? -1);
        $streakMin = (int) ($config['timer']['streak_min_fuse_ms'] ?? 0);
        $grace = (int) ($config['timer']['network_grace_ms'] ?? -1);
        $lives = (int) ($config['lives']['default'] ?? 0);

        if ($handoff !== 0) {
            throw new RuntimeException(
                'Bomb Party invariant failed: handoff_ms must be 0 (later turns start in the answering phase immediately).'
            );
        }

        if ($countdown < 0) {
            throw new RuntimeException('Bomb Party invariant failed: countdown_ms must be >= 0.');
        }

        if ($fuseMin <= 0 || $fuseMax < $fuseMin) {
            throw new RuntimeException('Bomb Party invariant failed: fuse_max_ms must be >= fuse_min_ms > 0.');
        }

        if ($streakStep < 0 || $streakMin <= 0 || $streakMin > $fuseMin) {
            throw new RuntimeException(
                'Bomb Party invariant failed: streak_step_ms must be >= 0 and 0 < streak_min_fuse_ms <= fuse_min_ms.'
            );
        }

        if ($grace < 0) {
            throw new RuntimeException('Bomb Party invariant failed: network_grace_ms must be >= 0.');
        }

        if ($lives < 1 || $lives > 10) {
            throw new RuntimeException('Bomb Party invariant failed: lives.default must be between 1 and 10.');
        }

        $minPromptWords = (int) ($config['lexicon']['min_prompt_word_count'] ?? -1);
        $minPromptCommon = (int) ($config['lexicon']['min_prompt_common_words'] ?? -1);
        if ($minPromptWords < 1 || $minPromptCommon < 0) {
            throw new RuntimeException(
                'Bomb Party invariant failed: lexicon prompt thresholds must be non-negative (min words >= 1).'
            );
        }

        $minPlayers = (int) ($config['limits']['min_players_to_start'] ?? 0);
        $maxPlayers = (int) ($config['limits']['max_players_per_room'] ?? 0);
        if ($minPlayers < 2 || $maxPlayers > 8 || $minPlayers > $maxPlayers) {
            throw new RuntimeException('Bomb Party invariant failed: require 2 <= min_players_to_start <= max_players_per_room <= 8.');
        }

        if ((int) ($config['limits']['max_active_rooms'] ?? 0) < 1) {
            throw new RuntimeException('Bomb Party invariant failed: max_active_rooms must be >= 1.');
        }

        $controlledEnabled = ($config['controlled_test']['enabled'] ?? false) === true;
        if ($controlledEnabled) {
            if (($config['enabled'] ?? false) === true) {
                throw new RuntimeException(
                    'Bomb Party invariant failed: controlled_test and public enabled mode cannot coexist.'
                );
            }

            $playerIds = $config['controlled_test']['player_ids'] ?? null;
            if (!is_array($playerIds) || count($playerIds) !== 2) {
                throw new RuntimeException(
                    'Bomb Party invariant failed: controlled_test.player_ids must contain exactly two IDs.'
                );
            }

            $normalizedIds = [];
            foreach ($playerIds as $playerId) {
                if (is_string($playerId) && preg_match('/^\d{1,10}$/', $playerId) === 1) {
                    $playerId = (int) $playerId;
                }
                if (!is_int($playerId) || $playerId <= 0) {
                    throw new RuntimeException(
                        'Bomb Party invariant failed: controlled_test.player_ids must be positive integers.'
                    );
                }
                $normalizedIds[] = $playerId;
            }

            if (count(array_unique($normalizedIds)) !== 2) {
                throw new RuntimeException(
                    'Bomb Party invariant failed: controlled_test.player_ids must be unique.'
                );
            }

            $expiresAt = $config['controlled_test']['expires_at'] ?? null;
            if (!is_string($expiresAt) || self::parseControlledTestExpiry($expiresAt) === null) {
                throw new RuntimeException(
                    'Bomb Party invariant failed: controlled_test.expires_at must use YYYY-MM-DDTHH:MM:SSZ UTC.'
                );
            }

            $controlledRooms = (int) ($config['controlled_test']['max_active_rooms'] ?? 0);
            if ($controlledRooms !== 1) {
                throw new RuntimeException(
                    'Bomb Party invariant failed: controlled_test.max_active_rooms must be exactly 1.'
                );
            }

            $controlledPlayers = (int) ($config['controlled_test']['max_players_per_room'] ?? 0);
            if ($controlledPlayers !== 2 || $controlledPlayers > $maxPlayers) {
                throw new RuntimeException(
                    'Bomb Party invariant failed: controlled_test.max_players_per_room must be exactly 2.'
                );
            }
        }

        foreach (['current_ms', 'waiting_ms', 'lobby_ms', 'spectator_ms', 'result_ms'] as $key) {
            if ((int) ($config['poll'][$key] ?? 0) <= 0) {
                throw new RuntimeException('Bomb Party invariant failed: poll.' . $key . ' must be > 0.');
            }
        }
    }
}
