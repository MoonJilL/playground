<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * File-based sliding-window rate limiter with optional cooldown.
 *
 * Uses the same storage approach as the score submission limiter in
 * ScoreApiController: one JSON file per bucket in the system temp directory.
 * No database writes and no background process.
 */
final class RateLimiter
{
    /**
     * Consume one slot from a bucket.
     *
     * @return array{allowed: bool, retry_after: int}
     */
    public static function consume(string $bucketKey, int $maxRequests, int $windowSeconds, int $cooldownSeconds = 0): array
    {
        $file = self::file($bucketKey);
        $now = time();
        $cutoff = $now - $windowSeconds;

        $timestamps = [];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $value) {
                    if ((is_int($value) || is_numeric($value)) && (int) $value > $cutoff) {
                        $timestamps[] = (int) $value;
                    }
                }
            }
        }

        if ($cooldownSeconds > 0 && $timestamps !== []) {
            $latest = max($timestamps);
            $elapsed = $now - $latest;
            if ($elapsed < $cooldownSeconds) {
                return ['allowed' => false, 'retry_after' => max(1, $cooldownSeconds - $elapsed)];
            }
        }

        if (count($timestamps) >= $maxRequests) {
            $oldest = min($timestamps);
            return ['allowed' => false, 'retry_after' => max(1, $windowSeconds - ($now - $oldest))];
        }

        $timestamps[] = $now;
        @file_put_contents($file, json_encode($timestamps), LOCK_EX);

        return ['allowed' => true, 'retry_after' => 0];
    }

    /**
     * Delete limiter files for the given bucket prefixes (QA cleanup).
     *
     * @param array<int, string> $prefixes
     */
    public static function clearBuckets(array $prefixes): void
    {
        $dir = rtrim(sys_get_temp_dir(), '/\\');
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            $name = basename($file);
            foreach ($prefixes as $prefix) {
                if (strncmp($name, preg_replace('/[^a-zA-Z0-9._-]/', '_', $prefix), strlen($prefix)) === 0) {
                    @unlink($file);
                    break;
                }
            }
        }
    }

    private static function file(string $bucketKey): string
    {
        return rtrim(sys_get_temp_dir(), '/\\')
            . '/'
            . preg_replace('/[^a-zA-Z0-9._-]/', '_', $bucketKey)
            . '.json';
    }
}
