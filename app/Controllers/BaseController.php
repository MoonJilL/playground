<?php

declare(strict_types=1);

namespace App\Controllers;

abstract class BaseController
{
    /**
     * Render a view within the shared layout.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        view($template, $data, $layout);
    }

    /**
     * Render the 404 Not Found page with HTTP 404 status.
     *
     * @param array<string, string> $params
     */
    public function notFound(array $params = []): void
    {
        http_response_code(404);
        $this->render('errors/404', [
            'pageTitle' => 'Page Not Found — ' . app_config('name'),
            'requestedPath' => $params['path'] ?? current_path(),
        ]);
    }
}
