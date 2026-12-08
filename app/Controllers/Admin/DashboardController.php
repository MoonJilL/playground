<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Models\AdminModel;

class DashboardController extends BaseController
{
    public function index(): void
    {
        $admin = AdminAuth::requireAdmin();

        $model = new AdminModel();
        $data = $model->getDashboardData();

        $this->render('admin/dashboard/index', [
            'pageTitle' => 'Admin Dashboard — ' . app_config('name'),
            'admin' => $admin,
            'stats' => $data['stats'],
            'popularGames' => $data['popular_games'],
            'recentScores' => $data['recent_scores'],
            'recentAuditLogs' => $data['recent_audit_logs'],
            'flash' => get_flash('admin_notice'),
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }
}
