<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Central Bomb Party access policy.
 *
 * Public and controlled-test modes are mutually exclusive. Controlled-test
 * access is intentionally limited to identities resolved from the HttpOnly
 * guest cookie and listed in the server-local, expiring allowlist.
 */
final class BombPartyAccess
{
    public const MODE_DISABLED = 'disabled';
    public const MODE_PUBLIC = 'public';
    public const MODE_CONTROLLED_TEST = 'controlled_test';

    /**
     * Resolve the effective access mode without trusting browser input.
     */
    public static function mode(): string
    {
        if (BombPartyConfig::controlledTestEnabled()) {
            return self::MODE_CONTROLLED_TEST;
        }

        if (BombPartyConfig::enabled()) {
            return self::MODE_PUBLIC;
        }

        return self::MODE_DISABLED;
    }

    /**
     * Whether the server-resolved guest may use Bomb Party now.
     *
     * Public mode accepts any valid guest identity. Controlled-test mode
     * requires an unexpired window and an allowlisted player ID.
     *
     * @param array<string, mixed>|null $player
     */
    public static function allowsPlayer(?array $player): bool
    {
        $mode = self::mode();
        if ($mode === self::MODE_PUBLIC) {
            return true;
        }

        if ($mode !== self::MODE_CONTROLLED_TEST || !self::controlledTestWindowIsActive()) {
            return false;
        }

        if ($player === null) {
            return false;
        }

        $playerId = (int) ($player['id'] ?? 0);

        return in_array($playerId, BombPartyConfig::controlledTestPlayerIds(), true);
    }

    /**
     * Whether the current request may load the inactive Bomb Party game row.
     *
     * @param array<string, mixed>|null $player
     */
    public static function allowsInactiveGame(?array $player): bool
    {
        return self::mode() === self::MODE_CONTROLLED_TEST && self::allowsPlayer($player);
    }

    /**
     * Whether the controlled-test expiry is still in the future.
     */
    public static function controlledTestWindowIsActive(): bool
    {
        if (!BombPartyConfig::controlledTestEnabled()) {
            return false;
        }

        $expiresAt = BombPartyConfig::controlledTestExpiresAt();

        return $expiresAt !== null && $expiresAt->getTimestamp() > time();
    }

    /**
     * Effective active-room cap for the current mode.
     */
    public static function maxActiveRooms(): int
    {
        return BombPartyConfig::activeRoomLimit();
    }

    /**
     * Effective player cap for a newly created room.
     */
    public static function maxPlayersPerRoom(): int
    {
        return BombPartyConfig::activeMaxPlayersPerRoom();
    }
}
