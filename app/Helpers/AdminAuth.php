<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Models\AdminModel;

class AdminAuth
{
    public const ROLE_NAME = 'CEO';
    private const RATE_LIMIT_MAX_ATTEMPTS = 5;
    private const RATE_LIMIT_WINDOW_SECONDS = 900; // 15 minutes

    private static bool $resolved = false;

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $admin = null;

    /**
     * Resolve the currently authenticated CEO admin from the HttpOnly admin session cookie.
     *
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        if (self::$resolved) {
            return self::$admin;
        }

        self::$resolved = true;
        self::$admin = null;

        $cookieName = (string) app_config('cookies.admin_name', 'pg_admin_session');
        $rawToken = $_COOKIE[$cookieName] ?? null;

        if (!is_string($rawToken) || preg_match('/^[a-f0-9]{64}$/i', $rawToken) !== 1) {
            return null;
        }

        $tokenHash = hash('sha256', strtolower($rawToken));
        $model = new AdminModel();
        $session = $model->findActiveSessionByTokenHash($tokenHash);

        if ($session === null) {
            self::expireCookie();
            return null;
        }

        $model->touchSession((int) $session['session_id']);

        self::$admin = [
            'id' => (int) $session['admin_id'],
            'session_id' => (int) $session['session_id'],
            'username' => (string) $session['username'],
            'display_name' => (string) $session['display_name'],
            'role' => self::ROLE_NAME,
            'expires_at' => (string) $session['expires_at'],
        ];

        return self::$admin;
    }

    /**
     * Require an authenticated admin; redirects unauthenticated requests to `/admin/login`.
     *
     * @return array<string, mixed>
     */
    public static function requireAdmin(): array
    {
        $admin = self::current();
        if ($admin !== null) {
            return $admin;
        }

        $wantsJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

        if ($wantsJson) {
            json_response(['ok' => false, 'error' => 'Admin authentication required.'], 401);
        }

        redirect('/admin/login');
        exit;
    }

    /**
     * Establish an authenticated admin session, regenerate PHP session ID, and issue HttpOnly cookie.
     *
     * @param array<string, mixed> $adminRow
     */
    public static function login(array $adminRow): void
    {
        start_app_session();
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            session_regenerate_id(true);
        }
        unset($_SESSION['pg_csrf_token']);
        csrf_token();

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $lifetime = max(300, (int) app_config('cookies.admin_lifetime', 60 * 60 * 8));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $lifetime);

        $model = new AdminModel();
        $model->createSession((int) $adminRow['id'], $tokenHash, $expiresAt);

        $cookieName = (string) app_config('cookies.admin_name', 'pg_admin_session');
        $sameSite = (string) app_config('cookies.samesite', 'Lax');

        if (!headers_sent()) {
            setcookie($cookieName, $rawToken, [
                'expires' => time() + $lifetime,
                'path' => '/',
                'domain' => '',
                'secure' => is_https(),
                'httponly' => true,
                'samesite' => $sameSite,
            ]);
        }
        $_COOKIE[$cookieName] = $rawToken;

        self::$resolved = true;
        self::$admin = [
            'id' => (int) $adminRow['id'],
            'username' => (string) $adminRow['username'],
            'display_name' => (string) $adminRow['display_name'],
            'role' => self::ROLE_NAME,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Invalidate server session, clear cookie, and rotate PHP session ID.
     */
    public static function logout(): void
    {
        $cookieName = (string) app_config('cookies.admin_name', 'pg_admin_session');
        $rawToken = $_COOKIE[$cookieName] ?? null;

        if (is_string($rawToken) && preg_match('/^[a-f0-9]{64}$/i', $rawToken) === 1) {
            $model = new AdminModel();
            $model->deleteSessionByTokenHash(hash('sha256', strtolower($rawToken)));
        }

        self::expireCookie();
        self::$resolved = true;
        self::$admin = null;

        start_app_session();
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            session_regenerate_id(true);
        }
        unset($_SESSION['pg_csrf_token']);
        csrf_token();
    }

    public static function expireCookie(): void
    {
        $cookieName = (string) app_config('cookies.admin_name', 'pg_admin_session');
        $sameSite = (string) app_config('cookies.samesite', 'Lax');

        if (!headers_sent()) {
            setcookie($cookieName, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => is_https(),
                'httponly' => true,
                'samesite' => $sameSite,
            ]);
        }

        unset($_COOKIE[$cookieName]);
    }

    /**
     * One-time setup is enabled ONLY when zero admins exist AND a setup token is configured.
     */
    public static function hasNoAdmins(): bool
    {
        $model = new AdminModel();
        return $model->countAdmins() === 0;
    }

    public static function configuredSetupTokenHash(): string
    {
        $envName = (string) app_config('admin_setup.token_env', 'PLAYGROUND_ADMIN_SETUP_TOKEN');
        $envVal = getenv($envName);
        if (is_string($envVal) && trim($envVal) !== '') {
            return hash('sha256', trim($envVal));
        }

        $localFile = (string) app_config('admin_setup.local_file', '');
        if ($localFile !== '' && is_file($localFile)) {
            $cfg = require $localFile;
            if (is_array($cfg)) {
                if (!empty($cfg['token_hash']) && is_string($cfg['token_hash'])
                    && preg_match('/^[a-f0-9]{64}$/i', trim($cfg['token_hash'])) === 1
                ) {
                    return strtolower(trim($cfg['token_hash']));
                }
                if (!empty($cfg['token']) && is_string($cfg['token']) && trim($cfg['token']) !== '') {
                    return hash('sha256', trim($cfg['token']));
                }
            }
        }

        return '';
    }

    public static function isSetupAvailable(): bool
    {
        return self::hasNoAdmins() && self::configuredSetupTokenHash() !== '';
    }

    public static function verifySetupToken(string $submittedToken): bool
    {
        $expectedHash = self::configuredSetupTokenHash();
        if ($expectedHash === '' || trim($submittedToken) === '') {
            return false;
        }

        $submittedHash = hash('sha256', trim($submittedToken));
        return hash_equals($expectedHash, $submittedHash);
    }

    public static function consumeSetupTokenFile(): void
    {
        $localFile = (string) app_config('admin_setup.local_file', '');
        if ($localFile !== '' && is_file($localFile) && is_writable($localFile)) {
            @unlink($localFile);
        }
    }

    public static function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        return $ip !== '' ? $ip : '127.0.0.1';
    }

    /**
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public static function checkLoginRateLimit(?string $ip = null): array
    {
        $clientIp = $ip ?? self::clientIp();
        $attempts = self::readRateLimitAttempts($clientIp);
        $now = time();
        $cutoff = $now - self::RATE_LIMIT_WINDOW_SECONDS;

        $recent = array_values(array_filter($attempts, static fn (int $ts): bool => $ts > $cutoff));
        if (count($recent) >= self::RATE_LIMIT_MAX_ATTEMPTS) {
            $oldest = min($recent);
            $retryAfter = max(1, ($oldest + self::RATE_LIMIT_WINDOW_SECONDS) - $now);
            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => $retryAfter,
            ];
        }

        return [
            'allowed' => true,
            'remaining' => self::RATE_LIMIT_MAX_ATTEMPTS - count($recent),
            'retry_after' => 0,
        ];
    }

    public static function recordFailedLogin(?string $ip = null): void
    {
        $clientIp = $ip ?? self::clientIp();
        $now = time();
        $cutoff = $now - self::RATE_LIMIT_WINDOW_SECONDS;

        $attempts = array_values(array_filter(
            self::readRateLimitAttempts($clientIp),
            static fn (int $ts): bool => $ts > $cutoff
        ));
        $attempts[] = $now;

        self::writeRateLimitAttempts($clientIp, $attempts);
    }

    public static function clearLoginRateLimit(?string $ip = null): void
    {
        $file = self::rateLimitFile($ip ?? self::clientIp());
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function rateLimitFile(string $ip): string
    {
        return rtrim(sys_get_temp_dir(), '/\\') . '/pg_admin_rl_' . sha1($ip) . '.json';
    }

    /**
     * @return array<int, int>
     */
    private static function readRateLimitAttempts(string $ip): array
    {
        $file = self::rateLimitFile($ip);
        if (!is_file($file)) {
            return [];
        }

        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $val) {
            if (is_int($val) || is_numeric($val)) {
                $result[] = (int) $val;
            }
        }

        return $result;
    }

    /**
     * @param array<int, int> $attempts
     */
    private static function writeRateLimitAttempts(string $ip, array $attempts): void
    {
        $file = self::rateLimitFile($ip);
        @file_put_contents($file, json_encode($attempts), LOCK_EX);
    }
}
