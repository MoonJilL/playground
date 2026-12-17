<?php

declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Shared time helpers for Bomb Party.
 *
 * Every timestamp handled by the match engine uses the same fixed format
 * (`Y-m-d H:i:s.v`, UTC) so values can be compared as strings and stay
 * consistent with the DATETIME(3) columns.
 *
 * One request uses one time source (`REQUEST_TIME_FLOAT`), so all rows
 * written by that request share a consistent clock.
 */
final class BombPartyClock
{
    public const FORMAT = 'Y-m-d H:i:s.v';

    private const UTC = 'UTC';

    /**
     * Current request time as a UTC DATETIME(3) string.
     */
    public static function now(): string
    {
        $requestTime = isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime(true);
        $date = DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', $requestTime));
        if ($date === false) {
            $date = new DateTimeImmutable('now', new DateTimeZone(self::UTC));
        }

        return $date->setTimezone(new DateTimeZone(self::UTC))->format(self::FORMAT);
    }

    /**
     * Add milliseconds to a UTC DATETIME(3) string.
     */
    public static function addMilliseconds(string $time, int $milliseconds): string
    {
        $date = self::parse($time);

        return $date->modify(sprintf('%+d milliseconds', $milliseconds))->format(self::FORMAT);
    }

    /**
     * Add seconds to a UTC DATETIME(3) string.
     */
    public static function addSeconds(string $time, int $seconds): string
    {
        $date = self::parse($time);

        return $date->modify(($seconds >= 0 ? '+' : '') . $seconds . ' seconds')->format(self::FORMAT);
    }

    /**
     * Convert a UTC DATETIME(3) string to an ISO-8601 UTC representation.
     */
    public static function toIso(string $time): string
    {
        return self::parse($time)->format('Y-m-d\TH:i:s.v\Z');
    }

    /**
     * Milliseconds between two UTC DATETIME(3) strings (never negative).
     */
    public static function millisecondsBetween(string $from, string $to): int
    {
        $start = self::parse($from)->format('U.v');
        $end = self::parse($to)->format('U.v');

        return (int) round(((float) $end - (float) $start) * 1000);
    }

    /**
     * Whether $left is strictly earlier than $right.
     */
    public static function isBefore(string $left, string $right): bool
    {
        return $left < $right;
    }

    /**
     * Whole seconds between two UTC DATETIME(3) strings (never negative).
     */
    public static function secondsBetween(string $from, string $to): int
    {
        $fromTime = strtotime(substr($from, 0, 19));
        $toTime = strtotime(substr($to, 0, 19));

        if ($fromTime === false || $toTime === false) {
            return 0;
        }

        return max(0, $toTime - $fromTime);
    }

    /**
     * Monotonic guard: never schedule a turn before the previous one plus 1 ms.
     */
    public static function monotonicAfter(string $now, ?string $previousCreatedAt): string
    {
        if ($previousCreatedAt === null || $previousCreatedAt === '') {
            return $now;
        }

        $next = self::addMilliseconds($previousCreatedAt, 1);

        return $next > $now ? $next : $now;
    }

    private static function parse(string $time): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat(self::FORMAT, $time, new DateTimeZone(self::UTC));
        if ($date === false) {
            $date = new DateTimeImmutable($time, new DateTimeZone(self::UTC));
        }

        return $date;
    }
}
