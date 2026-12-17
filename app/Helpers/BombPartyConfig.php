<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/**
 * Read-only access to config/bomb_party.php with invariant validation.
 *
 * Invariants are asserted once per request:
 * - handoff_ms >= poll_waiting_ms + 1000, so a player who just polled still
 *   sees the turn before the fuse starts burning;
 * - fuse_min_ms > 0 and fuse_max_ms >= fuse_min_ms;
 * - network_grace_ms >= 0;
 * - 2 <= min_players_to_start <= max_players_per_room <= 8;
 * - max_active_rooms >= 1 and all poll intervals > 0.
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

            // Local override for development and QA (gitignored, never deployed).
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
     * Throw when the configuration violates a documented invariant.
     *
     * @param array<string, mixed> $config
     */
    public static function assertInvariants(array $config): void
    {
        $handoff = (int) ($config['timer']['handoff_ms'] ?? 0);
        $waitingPoll = (int) ($config['poll']['waiting_ms'] ?? 0);
        $fuseMin = (int) ($config['timer']['fuse_min_ms'] ?? 0);
        $fuseMax = (int) ($config['timer']['fuse_max_ms'] ?? 0);
        $grace = (int) ($config['timer']['network_grace_ms'] ?? -1);

        if ($handoff < $waitingPoll + 1000) {
            throw new RuntimeException('Bomb Party invariant failed: handoff_ms must be >= poll waiting_ms + 1000.');
        }

        if ($fuseMin <= 0 || $fuseMax < $fuseMin) {
            throw new RuntimeException('Bomb Party invariant failed: fuse_max_ms must be >= fuse_min_ms > 0.');
        }

        if ($grace < 0) {
            throw new RuntimeException('Bomb Party invariant failed: network_grace_ms must be >= 0.');
        }

        $minPlayers = (int) ($config['limits']['min_players_to_start'] ?? 0);
        $maxPlayers = (int) ($config['limits']['max_players_per_room'] ?? 0);
        if ($minPlayers < 2 || $maxPlayers > 8 || $minPlayers > $maxPlayers) {
            throw new RuntimeException('Bomb Party invariant failed: require 2 <= min_players_to_start <= max_players_per_room <= 8.');
        }

        if ((int) ($config['limits']['max_active_rooms'] ?? 0) < 1) {
            throw new RuntimeException('Bomb Party invariant failed: max_active_rooms must be >= 1.');
        }

        foreach (['current_ms', 'waiting_ms', 'lobby_ms', 'spectator_ms', 'result_ms'] as $key) {
            if ((int) ($config['poll'][$key] ?? 0) <= 0) {
                throw new RuntimeException('Bomb Party invariant failed: poll.' . $key . ' must be > 0.');
            }
        }
    }
}
