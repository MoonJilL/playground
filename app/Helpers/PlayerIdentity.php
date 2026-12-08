<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Models\PlayerModel;

class PlayerIdentity
{
    private static bool $resolved = false;

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $player = null;

    /**
     * Resolve the currently authenticated guest player from the HttpOnly cookie.
     * Never creates a player automatically on read.
     *
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        if (self::$resolved) {
            return self::$player;
        }

        self::$resolved = true;
        self::$player = null;

        $cookieName = (string) app_config('cookies.guest_name', 'pg_guest_token');
        $rawToken = $_COOKIE[$cookieName] ?? null;

        if (!is_string($rawToken) || preg_match('/^[a-f0-9]{64}$/i', $rawToken) !== 1) {
            return null;
        }

        $tokenHash = hash('sha256', strtolower($rawToken));
        $model = new PlayerModel();
        $found = $model->findByTokenHash($tokenHash);

        if ($found === null) {
            return null;
        }

        self::$player = $found;

        return self::$player;
    }

    /**
     * Reset request-scoped player cache after identity changes.
     */
    public static function reset(?array $player = null): void
    {
        self::$resolved = $player !== null;
        self::$player = $player;
    }

    /**
     * Validate and normalize a player nickname.
     *
     * @return array{valid: bool, nickname: string, error: ?string}
     */
    public static function validateNickname(string $rawNickname): array
    {
        // Reject raw ASCII control characters before normalizing whitespace.
        if (preg_match('/[\x00-\x1F\x7F]/', $rawNickname) === 1) {
            return [
                'valid' => false,
                'nickname' => '',
                'error' => 'Nickname contains unsupported control characters.',
            ];
        }

        $normalized = trim((string) preg_replace('/\s+/u', ' ', $rawNickname));
        $length = function_exists('mb_strlen')
            ? mb_strlen($normalized, 'UTF-8')
            : strlen($normalized);

        if ($length < 2 || $length > 24) {
            return [
                'valid' => false,
                'nickname' => $normalized,
                'error' => 'Nickname must be between 2 and 24 characters.',
            ];
        }

        if (preg_match('/^[\p{L}\p{N} _.\-]+$/u', $normalized) !== 1) {
            return [
                'valid' => false,
                'nickname' => $normalized,
                'error' => 'Nickname may only contain letters, numbers, spaces, dots, underscores, and hyphens.',
            ];
        }

        $compact = str_replace([' ', '.', '_', '-'], '', $normalized);
        $compactLen = function_exists('mb_strlen')
            ? mb_strlen($compact, 'UTF-8')
            : strlen($compact);

        if ($compactLen < 2) {
            return [
                'valid' => false,
                'nickname' => $normalized,
                'error' => 'Nickname must include at least 2 letters or numbers.',
            ];
        }

        return [
            'valid' => true,
            'nickname' => $normalized,
            'error' => null,
        ];
    }

    /**
     * Generate a cryptographically secure 256-bit guest token.
     */
    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Hash a raw guest token with SHA-256 for storage and lookup.
     */
    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', strtolower($rawToken));
    }

    /**
     * Issue or refresh the HttpOnly guest token cookie.
     */
    public static function issueCookie(string $rawToken): void
    {
        $cookieName = (string) app_config('cookies.guest_name', 'pg_guest_token');
        $lifetime = max(60, (int) app_config('cookies.guest_lifetime', 60 * 60 * 24 * 180));
        $sameSite = (string) app_config('cookies.samesite', 'Lax');

        if (!headers_sent()) {
            setcookie($cookieName, strtolower($rawToken), [
                'expires' => time() + $lifetime,
                'path' => '/',
                'domain' => '',
                'secure' => is_https(),
                'httponly' => true,
                'samesite' => $sameSite,
            ]);
        }

        $_COOKIE[$cookieName] = strtolower($rawToken);
    }
}
