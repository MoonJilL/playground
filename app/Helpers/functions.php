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
    $query = '';
    $queryPos = strpos($clean, '?');

    if ($queryPos !== false) {
        $query = substr($clean, $queryPos);
        $clean = substr($clean, 0, $queryPos);
    }

    if (strncmp($clean, 'public/assets/', 14) === 0) {
        $relative = $clean;
    } elseif (strncmp($clean, 'assets/', 7) === 0) {
        $relative = 'public/' . $clean;
    } else {
        $relative = 'public/assets/' . $clean;
    }

    $url = url($relative);
    $file = dirname(__DIR__, 2) . '/' . $relative;

    // InfinityFree serves static files with a 30-day Cache-Control. Version
    // URLs by mtime so a deploy is picked up immediately, especially on mobile
    // browsers that keep the old module graph cached.
    if (is_file($file)) {
        $mtime = @filemtime($file);
        if ($mtime !== false && preg_match('/(?:^|[?&])v=/', $query) !== 1) {
            $query .= ($query === '' ? '?' : '&') . 'v=' . $mtime;
        }
    }

    return $url . $query;
}

/**
 * Return the current request time as a UTC DATETIME(3) string.
 *
 * One request uses one time source (`REQUEST_TIME_FLOAT`), so all rows
 * written by that request share a consistent clock.
 */
function request_now_db(): string
{
    $requestTime = isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime(true);
    $date = DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', $requestTime));
    if ($date === false) {
        $date = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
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
 * Return a consistent pixel-art inline SVG icon for a game category slug.
 */
function category_icon_svg(string $slug): string
{
    $icons = [
        // Adventure: pixel compass / treasure shield
        'adventure' => '<svg class="px-svg" width="24" height="24" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="6" y="1" width="4" height="2"/><rect x="4" y="3" width="2" height="2"/><rect x="10" y="3" width="2" height="2"/><rect x="2" y="5" width="2" height="6"/><rect x="12" y="5" width="2" height="6"/><rect x="4" y="11" width="2" height="2"/><rect x="10" y="11" width="2" height="2"/><rect x="6" y="13" width="4" height="2"/><rect x="7" y="5" width="2" height="2" opacity="0.9"/><rect x="6" y="7" width="4" height="2"/><rect x="7" y="9" width="2" height="2" opacity="0.7"/></svg>',
        // Arcade: classic pixel gamepad
        'arcade' => '<svg class="px-svg" width="24" height="24" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="2" y="4" width="12" height="2"/><rect x="1" y="6" width="14" height="5"/><rect x="2" y="11" width="4" height="2"/><rect x="10" y="11" width="4" height="2"/><rect x="4" y="7" width="1" height="3" fill="var(--color-surface)"/><rect x="3" y="8" width="3" height="1" fill="var(--color-surface)"/><rect x="10" y="7" width="2" height="2" fill="var(--color-surface)"/><rect x="12" y="9" width="1" height="1" fill="var(--color-surface)"/></svg>',
        // Puzzle: pixel interlocking gem/brick block
        'puzzle' => '<svg class="px-svg" width="24" height="24" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="5" y="2" width="6" height="2"/><rect x="3" y="4" width="10" height="3"/><rect x="2" y="7" width="12" height="3"/><rect x="4" y="10" width="8" height="2"/><rect x="6" y="12" width="4" height="2"/><rect x="6" y="5" width="2" height="2" fill="var(--color-surface)" opacity="0.85"/></svg>',
        // Action: pixel lightning bolt
        'action' => '<svg class="px-svg" width="24" height="24" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="8" y="1" width="3" height="2"/><rect x="6" y="3" width="4" height="2"/><rect x="4" y="5" width="5" height="2"/><rect x="3" y="7" width="10" height="2"/><rect x="7" y="9" width="4" height="2"/><rect x="6" y="11" width="3" height="2"/><rect x="5" y="13" width="2" height="2"/></svg>',
        // Quiz: pixel question mark block
        'quiz' => '<svg class="px-svg" width="24" height="24" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="2" y="2" width="12" height="12" opacity="0.24"/><rect x="2" y="2" width="12" height="1"/><rect x="2" y="13" width="12" height="1"/><rect x="2" y="2" width="1" height="12"/><rect x="13" y="2" width="1" height="12"/><rect x="5" y="4" width="6" height="2"/><rect x="9" y="6" width="2" height="2"/><rect x="7" y="8" width="2" height="2"/><rect x="7" y="11" width="2" height="1"/></svg>',
    ];

    return $icons[$slug] ?? $icons['arcade'];
}

/**
 * Return crisp pixel-art SVG illustrations and elemental sprites.
 */
function pg_pixel_svg(string $name, string $class = ''): string
{
    $cls = trim('px-svg ' . $class);
    $attr = $cls !== '' ? ' class="' . e($cls) . '"' : '';

    switch ($name) {
        case 'logo-mark':
            return '<svg' . $attr . ' width="22" height="22" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">'
                . '<rect x="3" y="4" width="10" height="2"/>'
                . '<rect x="2" y="6" width="12" height="5"/>'
                . '<rect x="3" y="11" width="3" height="2"/>'
                . '<rect x="10" y="11" width="3" height="2"/>'
                . '<rect x="4" y="7" width="1" height="3" fill="#110A0D"/>'
                . '<rect x="3" y="8" width="3" height="1" fill="#110A0D"/>'
                . '<rect x="10" y="7" width="1" height="1" fill="#110A0D"/>'
                . '<rect x="12" y="9" width="1" height="1" fill="#110A0D"/>'
                . '</svg>';

        case 'fire-flame':
            return '<svg' . $attr . ' width="36" height="42" viewBox="0 0 12 14" aria-hidden="true">'
                . '<rect x="5" y="1" width="2" height="2" fill="#FFC857"/>'
                . '<rect x="4" y="3" width="3" height="2" fill="#FF6B35"/>'
                . '<rect x="7" y="4" width="2" height="2" fill="#E83F36"/>'
                . '<rect x="3" y="5" width="6" height="3" fill="#FF6B35"/>'
                . '<rect x="2" y="7" width="8" height="4" fill="#E83F36"/>'
                . '<rect x="4" y="7" width="4" height="4" fill="#FF6B35"/>'
                . '<rect x="5" y="9" width="2" height="3" fill="#FFC857"/>'
                . '<rect x="3" y="11" width="6" height="2" fill="#FF6B35"/>'
                . '<rect x="4" y="12" width="4" height="1" fill="#FFC857"/>'
                . '</svg>';

        case 'fire-burst':
            return '<svg' . $attr . ' width="32" height="32" viewBox="0 0 12 12" aria-hidden="true">'
                . '<rect x="5" y="0" width="2" height="3" fill="#FFC857"/>'
                . '<rect x="5" y="9" width="2" height="3" fill="#FFC857"/>'
                . '<rect x="0" y="5" width="3" height="2" fill="#FFC857"/>'
                . '<rect x="9" y="5" width="3" height="2" fill="#FFC857"/>'
                . '<rect x="2" y="2" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="8" y="2" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="2" y="8" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="8" y="8" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="4" y="4" width="4" height="4" fill="#E83F36"/>'
                . '<rect x="5" y="5" width="2" height="2" fill="#FFF7F0"/>'
                . '</svg>';

        case 'fire-controller':
            return '<svg' . $attr . ' width="180" height="120" viewBox="0 0 36 24" aria-hidden="true">'
                . '<rect x="16" y="0" width="4" height="2" fill="#FFC857"/>'
                . '<rect x="14" y="2" width="8" height="2" fill="#FF6B35"/>'
                . '<rect x="12" y="4" width="12" height="2" fill="#E83F36"/>'
                . '<rect x="6" y="8" width="24" height="11" fill="#060204"/>'
                . '<rect x="4" y="10" width="28" height="9" fill="#060204"/>'
                . '<rect x="5" y="7" width="26" height="2" fill="#4D2726"/>'
                . '<rect x="3" y="9" width="30" height="8" fill="#2A171D"/>'
                . '<rect x="5" y="8" width="26" height="8" fill="#3B2027"/>'
                . '<rect x="4" y="16" width="7" height="5" fill="#2A171D"/>'
                . '<rect x="25" y="16" width="7" height="5" fill="#2A171D"/>'
                . '<rect x="5" y="17" width="5" height="3" fill="#4D2726"/>'
                . '<rect x="26" y="17" width="5" height="3" fill="#4D2726"/>'
                . '<rect x="8" y="10" width="2" height="6" fill="#FFC857"/>'
                . '<rect x="6" y="12" width="6" height="2" fill="#FFC857"/>'
                . '<rect x="8" y="12" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="14" y="10" width="8" height="4" fill="#110A0D"/>'
                . '<rect x="15" y="11" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="19" y="11" width="2" height="2" fill="#FFC857"/>'
                . '<rect x="15" y="15" width="2" height="1" fill="#D5B1A4"/>'
                . '<rect x="19" y="15" width="2" height="1" fill="#D5B1A4"/>'
                . '<rect x="26" y="10" width="2" height="2" fill="#FFC857"/>'
                . '<rect x="29" y="12" width="2" height="2" fill="#FF6B35"/>'
                . '<rect x="26" y="14" width="2" height="2" fill="#E83F36"/>'
                . '<rect x="23" y="12" width="2" height="2" fill="#FFF6EE"/>'
                . '</svg>';

        case 'water-wave-strip':
            return '<svg' . $attr . ' viewBox="0 0 120 8" preserveAspectRatio="none" aria-hidden="true">'
                . '<path d="M0,4 H8 V2 H16 V4 H24 V6 H32 V4 H40 V2 H48 V4 H56 V6 H64 V4 H72 V2 H80 V4 H88 V6 H96 V4 H104 V2 H112 V4 H120 V8 H0 Z" fill="#0B1B33"/>'
                . '<path d="M0,4 H8 V2 H16 V4 H24 V6 H32 V4 H40 V2 H48 V4 H56 V6 H64 V4 H72 V2 H80 V4 H88 V6 H96 V4 H104 V2 H112 V4 H120 V5 H112 V3 H104 V5 H96 V7 H88 V5 H80 V3 H72 V5 H64 V7 H56 V5 H48 V3 H40 V5 H32 V7 H24 V5 H16 V3 H8 V5 H0 Z" fill="#20D9E8"/>'
                . '</svg>';

        case 'water-droplet':
            return '<svg' . $attr . ' width="28" height="32" viewBox="0 0 12 14" aria-hidden="true">'
                . '<rect x="5" y="1" width="2" height="2" fill="#A5F3FC"/>'
                . '<rect x="4" y="3" width="4" height="2" fill="#20D9E8"/>'
                . '<rect x="3" y="5" width="6" height="3" fill="#2878F0"/>'
                . '<rect x="2" y="7" width="8" height="4" fill="#2878F0"/>'
                . '<rect x="3" y="11" width="6" height="2" fill="#1C5EC7"/>'
                . '<rect x="4" y="12" width="4" height="1" fill="#20D9E8"/>'
                . '<rect x="4" y="6" width="2" height="3" fill="#A5F3FC"/>'
                . '</svg>';

        case 'water-bubbles':
            return '<svg' . $attr . ' width="40" height="40" viewBox="0 0 16 16" aria-hidden="true">'
                . '<rect x="3" y="3" width="4" height="1" fill="#A5F3FC"/>'
                . '<rect x="2" y="4" width="1" height="4" fill="#A5F3FC"/>'
                . '<rect x="7" y="4" width="1" height="4" fill="#20D9E8"/>'
                . '<rect x="3" y="8" width="4" height="1" fill="#2878F0"/>'
                . '<rect x="4" y="5" width="1" height="1" fill="#FFFFFF"/>'
                . '<rect x="10" y="9" width="3" height="1" fill="#A5F3FC"/>'
                . '<rect x="9" y="10" width="1" height="3" fill="#20D9E8"/>'
                . '<rect x="13" y="10" width="1" height="3" fill="#2878F0"/>'
                . '<rect x="10" y="13" width="3" height="1" fill="#2878F0"/>'
                . '</svg>';

        case 'air-wind-strip':
            return '<svg' . $attr . ' viewBox="0 0 120 8" preserveAspectRatio="none" aria-hidden="true">'
                . '<path d="M0,4 H8 V2 H16 V4 H24 V6 H32 V4 H40 V2 H48 V4 H56 V6 H64 V4 H72 V2 H80 V4 H88 V6 H96 V4 H104 V2 H112 V4 H120 V8 H0 Z" fill="#0E0A1D"/>'
                . '<path d="M0,4 H8 V2 H16 V4 H24 V6 H32 V4 H40 V2 H48 V4 H56 V6 H64 V4 H72 V2 H80 V4 H88 V6 H96 V4 H104 V2 H112 V4 H120 V5 H112 V3 H104 V5 H96 V7 H88 V5 H80 V3 H72 V5 H64 V7 H56 V5 H48 V3 H40 V5 H32 V7 H24 V5 H16 V3 H8 V5 H0 Z" fill="#C084FC"/>'
                . '<rect x="6" y="1" width="10" height="1" fill="#E9D5FF"/>'
                . '<rect x="46" y="1" width="12" height="1" fill="#E9D5FF"/>'
                . '<rect x="88" y="1" width="10" height="1" fill="#E9D5FF"/>'
                . '</svg>';

        case 'earth-terrain-strip':
            return '<svg' . $attr . ' viewBox="0 0 120 8" preserveAspectRatio="none" aria-hidden="true">'
                . '<rect x="0" y="4" width="120" height="4" fill="#13281E"/>'
                . '<path d="M0,2 H12 V4 H20 V2 H36 V4 H48 V2 H60 V4 H76 V2 H92 V4 H104 V2 H120 V5 H0 Z" fill="#279B63"/>'
                . '<path d="M0,2 H12 V3 H20 V1 H36 V3 H48 V2 H60 V3 H76 V1 H92 V3 H104 V2 H120 V3 H104 V4 H92 V2 H76 V4 H60 V3 H48 V4 H36 V2 H20 V4 H12 V3 H0 Z" fill="#A3E635"/>'
                . '</svg>';

        case 'earth-trophy':
            return '<svg' . $attr . ' width="40" height="40" viewBox="0 0 16 16" aria-hidden="true">'
                . '<rect x="4" y="2" width="8" height="2" fill="#FDE047"/>'
                . '<rect x="2" y="3" width="2" height="3" fill="#FACC15"/>'
                . '<rect x="12" y="3" width="2" height="3" fill="#FACC15"/>'
                . '<rect x="4" y="4" width="8" height="4" fill="#FACC15"/>'
                . '<rect x="5" y="4" width="2" height="3" fill="#FEF08A"/>'
                . '<rect x="5" y="8" width="6" height="2" fill="#CA8A04"/>'
                . '<rect x="7" y="10" width="2" height="3" fill="#FACC15"/>'
                . '<rect x="4" y="13" width="8" height="2" fill="#A16207"/>'
                . '<rect x="5" y="12" width="6" height="1" fill="#FACC15"/>'
                . '</svg>';

        case 'earth-medal-2':
            return '<svg' . $attr . ' width="32" height="32" viewBox="0 0 16 16" aria-hidden="true">'
                . '<rect x="5" y="1" width="2" height="4" fill="#279B63"/>'
                . '<rect x="9" y="1" width="2" height="4" fill="#A3E635"/>'
                . '<rect x="5" y="5" width="6" height="2" fill="#E2E8F0"/>'
                . '<rect x="4" y="7" width="8" height="5" fill="#CBD5E1"/>'
                . '<rect x="5" y="12" width="6" height="2" fill="#94A3B8"/>'
                . '<rect x="6" y="8" width="4" height="3" fill="#F8FAFC"/>'
                . '</svg>';

        case 'earth-medal-3':
            return '<svg' . $attr . ' width="32" height="32" viewBox="0 0 16 16" aria-hidden="true">'
                . '<rect x="5" y="1" width="2" height="4" fill="#279B63"/>'
                . '<rect x="9" y="1" width="2" height="4" fill="#FACC15"/>'
                . '<rect x="5" y="5" width="6" height="2" fill="#FDBA74"/>'
                . '<rect x="4" y="7" width="8" height="5" fill="#EA580C"/>'
                . '<rect x="5" y="12" width="6" height="2" fill="#9A3412"/>'
                . '<rect x="6" y="8" width="4" height="3" fill="#FED7AA"/>'
                . '</svg>';

        case 'earth-gem':
            return '<svg' . $attr . ' width="28" height="28" viewBox="0 0 14 14" aria-hidden="true">'
                . '<rect x="4" y="1" width="6" height="2" fill="#A3E635"/>'
                . '<rect x="2" y="3" width="10" height="3" fill="#279B63"/>'
                . '<rect x="4" y="3" width="3" height="2" fill="#D9F99D"/>'
                . '<rect x="3" y="6" width="8" height="3" fill="#1E7E4F"/>'
                . '<rect x="5" y="9" width="4" height="2" fill="#279B63"/>'
                . '<rect x="6" y="11" width="2" height="2" fill="#A3E635"/>'
                . '</svg>';

        case 'earth-tree':
            return '<svg' . $attr . ' width="34" height="42" viewBox="0 0 14 18" aria-hidden="true">'
                . '<rect x="6" y="1" width="2" height="2" fill="#A3E635"/>'
                . '<rect x="4" y="3" width="6" height="3" fill="#279B63"/>'
                . '<rect x="3" y="6" width="8" height="3" fill="#A3E635"/>'
                . '<rect x="1" y="9" width="12" height="4" fill="#279B63"/>'
                . '<rect x="5" y="13" width="4" height="4" fill="#78350F"/>'
                . '<rect x="6" y="13" width="1" height="4" fill="#92400E"/>'
                . '</svg>';

        case 'air-cloud':
            return '<svg' . $attr . ' width="56" height="32" viewBox="0 0 20 12" aria-hidden="true">'
                . '<rect x="7" y="2" width="6" height="2" fill="#E9D5FF"/>'
                . '<rect x="4" y="4" width="11" height="2" fill="#E9D5FF"/>'
                . '<rect x="2" y="6" width="16" height="3" fill="#C084FC"/>'
                . '<rect x="3" y="5" width="13" height="2" fill="#E9D5FF"/>'
                . '<rect x="3" y="9" width="14" height="1" fill="#7657E8"/>'
                . '</svg>';

        case 'air-star':
            return '<svg' . $attr . ' width="22" height="22" viewBox="0 0 12 12" aria-hidden="true">'
                . '<rect x="5" y="1" width="2" height="10" fill="#E9D5FF"/>'
                . '<rect x="1" y="5" width="10" height="2" fill="#E9D5FF"/>'
                . '<rect x="4" y="4" width="4" height="4" fill="#C084FC"/>'
                . '<rect x="5" y="5" width="2" height="2" fill="#FFFFFF"/>'
                . '</svg>';

        case 'air-wind':
            return '<svg' . $attr . ' width="54" height="20" viewBox="0 0 24 8" aria-hidden="true">'
                . '<rect x="2" y="1" width="14" height="1" fill="#C084FC"/>'
                . '<rect x="16" y="0" width="4" height="1" fill="#E9D5FF"/>'
                . '<rect x="0" y="4" width="20" height="1" fill="#E9D5FF"/>'
                . '<rect x="20" y="3" width="3" height="1" fill="#C084FC"/>'
                . '<rect x="5" y="7" width="12" height="1" fill="#7657E8"/>'
                . '</svg>';

        case 'light-sun':
            return '<svg' . $attr . ' width="42" height="42" viewBox="0 0 16 16" aria-hidden="true">'
                . '<rect x="7" y="0" width="2" height="2" fill="#FFF0B3"/>'
                . '<rect x="7" y="14" width="2" height="2" fill="#FFF0B3"/>'
                . '<rect x="0" y="7" width="2" height="2" fill="#FFF0B3"/>'
                . '<rect x="14" y="7" width="2" height="2" fill="#FFF0B3"/>'
                . '<rect x="3" y="3" width="2" height="2" fill="#F4B942"/>'
                . '<rect x="11" y="3" width="2" height="2" fill="#F4B942"/>'
                . '<rect x="3" y="11" width="2" height="2" fill="#F4B942"/>'
                . '<rect x="11" y="11" width="2" height="2" fill="#F4B942"/>'
                . '<rect x="5" y="5" width="6" height="6" fill="#F59E0B"/>'
                . '<rect x="6" y="6" width="4" height="4" fill="#F4B942"/>'
                . '<rect x="7" y="7" width="2" height="2" fill="#FFF0B3"/>'
                . '</svg>';

        case 'light-spark':
            return '<svg' . $attr . ' width="22" height="22" viewBox="0 0 12 12" aria-hidden="true">'
                . '<rect x="5" y="1" width="2" height="10" fill="#FFF0B3"/>'
                . '<rect x="1" y="5" width="10" height="2" fill="#FFF0B3"/>'
                . '<rect x="4" y="4" width="4" height="4" fill="#F4B942"/>'
                . '<rect x="5" y="5" width="2" height="2" fill="#FFFFFF"/>'
                . '</svg>';

        case 'light-beam':
            return '<svg' . $attr . ' width="54" height="20" viewBox="0 0 24 8" aria-hidden="true">'
                . '<rect x="2" y="1" width="14" height="1" fill="#F4B942"/>'
                . '<rect x="16" y="0" width="4" height="1" fill="#FFF0B3"/>'
                . '<rect x="0" y="4" width="20" height="1" fill="#FFF0B3"/>'
                . '<rect x="20" y="3" width="3" height="1" fill="#F59E0B"/>'
                . '<rect x="5" y="7" width="12" height="1" fill="#F59E0B"/>'
                . '</svg>';

        default:
            return '';
    }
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
