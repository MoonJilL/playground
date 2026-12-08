<?php

declare(strict_types=1);

/**
 * Retrieve application configuration value using dot notation.
 *
 * @param string|null $key
 * @param mixed $default
 * @return mixed
 */
function app_config(?string $key = null, $default = null)
{
    static $config = null;

    if ($config === null) {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
    }

    if ($key === null || $key === '') {
        return $config;
    }

    $segments = explode('.', $key);
    $value = $config;

    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/**
 * Escape HTML output safely to prevent XSS.
 *
 * @param mixed $value
 */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return detected base path (e.g. '/playground' or '').
 */
function base_path(): string
{
    return (string) app_config('base_path', '');
}

/**
 * Build an application URL respecting the base path.
 */
function url(string $path = ''): string
{
    $base = base_path();
    $trimmed = ltrim($path, '/');

    if ($trimmed === '') {
        return $base !== '' ? $base . '/' : '/';
    }

    return ($base !== '' ? $base : '') . '/' . $trimmed;
}

/**
 * Build a public asset URL under `public/assets/`.
 * Accepts both 'css/tokens.css' and 'public/assets/images/...' formats.
 */
function asset(string $path): string
{
    $clean = ltrim($path, '/');

    if (strncmp($clean, 'public/assets/', 14) === 0) {
        return url($clean);
    }

    if (strncmp($clean, 'assets/', 7) === 0) {
        return url('public/' . $clean);
    }

    return url('public/assets/' . $clean);
}

/**
 * Detect whether the current request is over HTTPS.
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'
    ) {
        return true;
    }

    return false;
}

/**
 * Get the normalized HTTP method for the current request.
 */
function request_method(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

/**
 * Resolve normalized request path relative to base_path().
 */
function current_path(): string
{
    $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $uriPath = is_string($uriPath) ? $uriPath : '/';

    $base = base_path();
    if ($base !== '' && strncmp($uriPath, $base, strlen($base)) === 0) {
        $uriPath = substr($uriPath, strlen($base));
        if ($uriPath === '' || $uriPath === false) {
            $uriPath = '/';
        }
    }

    $normalized = '/' . trim($uriPath, '/');
    if ($normalized === '/index.php') {
        return '/';
    }

    return $normalized === '//' ? '/' : $normalized;
}

/**
 * Check if the current request path matches a given path or prefix.
 */
function is_active_path(string $path, bool $exact = false): bool
{
    $current = current_path();
    $target = '/' . trim($path, '/');

    if ($exact || $target === '/') {
        return $current === $target;
    }

    return $current === $target || strncmp($current, $target . '/', strlen($target) + 1) === 0;
}

/**
 * Render a PHP view template optionally wrapped inside a layout.
 *
 * @param array<string, mixed> $data
 */
function view(string $template, array $data = [], ?string $layout = 'layouts/main'): void
{
    $viewsRoot = (string) app_config('paths.views');
    $safeTemplate = ltrim(str_replace(['..', '\\'], ['', '/'], $template), '/');
    $templateFile = $viewsRoot . '/' . $safeTemplate . '.php';

    if (!is_file($templateFile)) {
        throw new RuntimeException('View template not found: ' . $safeTemplate);
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require $templateFile;
    $content = (string) ob_get_clean();

    if ($layout === null || $layout === '') {
        echo $content;
        return;
    }

    $safeLayout = ltrim(str_replace(['..', '\\'], ['', '/'], $layout), '/');
    $layoutFile = $viewsRoot . '/' . $safeLayout . '.php';

    if (!is_file($layoutFile)) {
        throw new RuntimeException('Layout template not found: ' . $safeLayout);
    }

    require $layoutFile;
}

/**
 * Render a partial component view with scoped data.
 *
 * @param array<string, mixed> $data
 */
function partial(string $template, array $data = []): void
{
    view($template, $data, null);
}

/**
 * Send a JSON response and terminate execution.
 *
 * @param array<string, mixed> $payload
 */
function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Redirect to an internal application path and terminate execution.
 */
function redirect(string $path, int $status = 302): void
{
    $target = strncmp($path, 'http://', 7) === 0 || strncmp($path, 'https://', 8) === 0
        ? $path
        : url($path);

    header('Location: ' . $target, true, $status);
    exit;
}

/**
 * Start a hardened PHP session once per web request.
 */
function start_app_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_NONE || headers_sent()) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('pg_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => (string) app_config('cookies.samesite', 'Lax'),
    ]);

    session_start();
}

/**
 * Get or generate the per-session CSRF token.
 */
function csrf_token(): string
{
    start_app_session();

    if (empty($_SESSION['pg_csrf_token']) || !is_string($_SESSION['pg_csrf_token'])) {
        $_SESSION['pg_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['pg_csrf_token'];
}

/**
 * Verify a submitted CSRF token in constant time.
 */
function verify_csrf_token(?string $token): bool
{
    start_app_session();

    if (!is_string($token) || $token === '') {
        return false;
    }

    $sessionToken = $_SESSION['pg_csrf_token'] ?? null;
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

/**
 * Store a one-time flash message in PHP session.
 *
 * @param array<string, mixed> $payload
 */
function set_flash(string $key, array $payload): void
{
    start_app_session();

    if (!isset($_SESSION['pg_flash']) || !is_array($_SESSION['pg_flash'])) {
        $_SESSION['pg_flash'] = [];
    }

    $_SESSION['pg_flash'][$key] = $payload;
}

/**
 * Retrieve and clear a one-time flash message from PHP session.
 *
 * @return array<string, mixed>|null
 */
function get_flash(string $key): ?array
{
    start_app_session();

    if (!isset($_SESSION['pg_flash'][$key]) || !is_array($_SESSION['pg_flash'][$key])) {
        return null;
    }

    $payload = $_SESSION['pg_flash'][$key];
    unset($_SESSION['pg_flash'][$key]);

    return $payload;
}

/**
 * Format duration in seconds into a readable short label.
 */
function format_duration(int $seconds): string
{
    $total = max(0, $seconds);
    $hours = intdiv($total, 3600);
    $minutes = intdiv($total % 3600, 60);
    $secs = $total % 60;

    if ($hours > 0) {
        return sprintf('%dh %02dm', $hours, $minutes);
    }

    if ($minutes > 0) {
        return sprintf('%dm %02ds', $minutes, $secs);
    }

    return $secs . 's';
}

/**
 * Return a consistent inline SVG icon for a game category slug.
 */
function category_icon_svg(string $slug): string
{
    $icons = [
        'adventure' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>',
        'arcade' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="6"/><line x1="6" y1="12" x2="10" y2="12"/><line x1="8" y1="10" x2="8" y2="14"/><circle cx="15" cy="11" r="1"/><circle cx="17.5" cy="13" r="1"/></svg>',
        'puzzle' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802.48-.968.925-.202.541-.32 1.097-.32 1.484 0 .647.522 1.17 1.169 1.17.647 0 1.17.522 1.17 1.17v.66H4v-5.12a1.17 1.17 0 0 1 1.17-1.17c.387 0 .943-.118 1.484-.32.445-.166.995-.498.925-.968a.98.98 0 0 1 .276-.837l1.611-1.611a2.41 2.41 0 0 1 3.408 0l1.568 1.568c.23.23.556.338.878.289.6-.09 1.186-.32 1.68-.69V4h4.439v3.85z"/></svg>',
        'action' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        'quiz' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    ];

    return $icons[$slug] ?? $icons['arcade'];
}

/**
 * Safely resolve a relative game entry path under the protected `games/` directory.
 * Returns the canonical absolute file path if valid and readable, or null otherwise.
 */
function resolve_game_entry(string $relativePath): ?string
{
    $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
    if ($clean === '' || strpos($clean, '..') !== false) {
        return null;
    }

    if (preg_match('/^games\/[a-z0-9][a-z0-9\-\/]*\.php$/i', $clean) !== 1) {
        return null;
    }

    $rootReal = realpath((string) app_config('paths.root'));
    $gamesReal = realpath((string) app_config('paths.games'));
    if ($rootReal === false || $gamesReal === false) {
        return null;
    }

    $candidate = realpath($rootReal . '/' . $clean);
    if ($candidate === false || !is_file($candidate)) {
        return null;
    }

    $gamesPrefix = rtrim($gamesReal, '/\\') . DIRECTORY_SEPARATOR;
    if (strncmp($candidate, $gamesPrefix, strlen($gamesPrefix)) !== 0) {
        return null;
    }

    return $candidate;
}
