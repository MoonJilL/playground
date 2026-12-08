<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

class Router
{
    /**
     * @var array<int, array{method: string, pattern: string, regex: string, params: array<int, string>, handler: callable|array}>
     */
    private array $routes = [];

    /**
     * @var callable|array|null
     */
    private $notFoundHandler = null;

    /**
     * Register a GET route.
     *
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function get(string $pattern, $handler): self
    {
        return $this->add('GET', $pattern, $handler);
    }

    /**
     * Register a POST route.
     *
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function post(string $pattern, $handler): self
    {
        return $this->add('POST', $pattern, $handler);
    }

    /**
     * Register a route for an HTTP method.
     *
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function add(string $method, string $pattern, $handler): self
    {
        $normalizedPattern = $this->normalizePath($pattern);
        $params = [];

        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $matches) use (&$params): string {
                $params[] = $matches[1];
                return '([^/]+)';
            },
            $normalizedPattern
        );

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalizedPattern,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
        ];

        return $this;
    }

    /**
     * Set custom 404 handler.
     *
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function setNotFoundHandler($handler): self
    {
        $this->notFoundHandler = $handler;
        return $this;
    }

    /**
     * Dispatch the current HTTP request to a matching route.
     */
    public function dispatch(string $method, string $path): void
    {
        $normalizedMethod = strtoupper($method);
        $lookupMethod = $normalizedMethod === 'HEAD' ? 'GET' : $normalizedMethod;
        $normalizedPath = $this->normalizePath($path);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $lookupMethod) {
                continue;
            }

            if (preg_match($route['regex'], $normalizedPath, $matches) === 1) {
                array_shift($matches);
                $params = [];
                foreach ($route['params'] as $index => $paramName) {
                    $params[$paramName] = isset($matches[$index]) ? urldecode($matches[$index]) : '';
                }

                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        if ($this->notFoundHandler !== null) {
            $this->invokeHandler($this->notFoundHandler, ['path' => $normalizedPath]);
            return;
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    /**
     * Invoke a controller/method pair or callable handler.
     *
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $params
     */
    private function invokeHandler($handler, array $params): void
    {
        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            if (!class_exists($class)) {
                throw new RuntimeException('Controller class not found: ' . $class);
            }

            $instance = new $class();
            if (!method_exists($instance, $method)) {
                throw new RuntimeException('Controller method not found: ' . $class . '::' . $method);
            }

            $instance->$method($params);
            return;
        }

        if (is_callable($handler)) {
            $handler($params);
            return;
        }

        throw new RuntimeException('Invalid route handler.');
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }
}
