<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Models\AdminPlayerModel;

class PlayerController extends BaseController
{
    public function index(): void
    {
        $admin = AdminAuth::requireAdmin();

        $search = substr(trim((string) ($_GET['q'] ?? '')), 0, 40);
        $perPage = 20;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));

        $model = new AdminPlayerModel();
        $totalPlayers = $model->countPlayers($search);
        $totalPages = max(1, (int) ceil($totalPlayers / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $players = $totalPlayers > 0
            ? $model->listPlayers($search, $perPage, $offset)
            : [];

        $this->render('admin/players/index', [
            'pageTitle' => 'Manage Players — Admin — ' . app_config('name'),
            'admin' => $admin,
            'players' => $players,
            'totalPlayers' => $totalPlayers,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'activeSearch' => $search,
            'flash' => get_flash('admin_notice'),
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function show(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        $model = new AdminPlayerModel();
        $player = $id > 0 ? $model->findById($id) : null;

        if ($player === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $stats = $model->getPlayerStats($id);
        $scores = $model->getPlayerScores($id, 40);

        $this->render('admin/players/show', [
            'pageTitle' => (string) $player['nickname'] . ' — Player Detail — Admin — ' . app_config('name'),
            'admin' => $admin,
            'player' => $player,
            'stats' => $stats,
            'scores' => $scores,
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }
}
