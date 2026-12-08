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
