<?php

declare(strict_types=1);

use App\Helpers\Router;

define('PLAYGROUND_START', microtime(true));

require_once __DIR__ . '/app/Helpers/functions.php';
require_once __DIR__ . '/config/database.php';

date_default_timezone_set((string) app_config('timezone', 'UTC'));
start_app_session();

$isDebug = (bool) app_config('debug', false);
ini_set('display_errors', $isDebug ? '1' : '0');
error_reporting(E_ALL);

/* --------------------------------------------------------------------------
   Security Headers (Phase 8a).
   Sent on every response unless already sent (e.g. by an error view that
   started output).  Kept in the front controller so there is exactly one
   place that governs headers for all routes.
   -------------------------------------------------------------------------- */
if (!headers_sent()) {
    // Prevent MIME-type sniffing.
    header('X-Content-Type-Options: nosniff');

    // Allow embedding only from the same origin (admin pages, game iframes).
    header('X-Frame-Options: SAMEORIGIN');

    // Send only the origin on cross-origin navigation.
    header('Referrer-Policy: strict-origin-when-cross-origin');

    // Disable browser features the app does not use.
    header('Permissions-Policy: accelerometer=(), autoplay=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), midi=(), payment=(), usb=()');

    // Content-Security-Policy (enforce mode).
    // All scripts, styles, fonts, images, and audio are self-hosted.
    // Inline SVGs exist in several PHP templates; 'unsafe-inline' for style
    // is required because CSS-inlined SVG strokes use currentColor and
    // dynamic style attributes (e.g. --pg-stage-aspect) are set by PHP.
    // No inline <script> blocks exist; dynamic import() is used for game
    // modules, which is covered by 'self'.
    // Audio is generated via Web Audio API (no external sources).
    // Fonts are served from local ../fonts/*.woff2.
    // No blob:, data:, or external CDN URLs are used.
    header("Content-Security-Policy: " . implode('; ', [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self' 'unsafe-inline'",
        "font-src 'self'",
        "img-src 'self' data:",
        "media-src 'self'",
        "connect-src 'self'",
        "frame-src 'none'",
        "frame-ancestors 'self'",
        "base-uri 'self'",
        "form-action 'self'",
    ]));

    // Remove PHP version from the Server header to reduce fingerprinting.
    header_remove('X-Powered-By');
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = (string) app_config('paths.app') . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

try {
    $router = new Router();

    $routesFile = (string) app_config('paths.routes') . '/web.php';
    if (!is_file($routesFile)) {
        throw new RuntimeException('Routes configuration file is missing.');
    }

    require $routesFile;
    $router->dispatch(request_method(), current_path());
} catch (Throwable $exception) {
    error_log('[Playground] Unhandled exception: ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());

    if (!headers_sent()) {
        http_response_code(500);
    }

    $errorView = (string) app_config('paths.views') . '/errors/500.php';
    if (is_file($errorView)) {
        view('errors/500', [
            'pageTitle' => 'Server Error — ' . app_config('name'),
            'debugMessage' => $isDebug ? $exception->getMessage() : null,
        ]);
    } else {
        echo '500 Internal Server Error';
    }
}
