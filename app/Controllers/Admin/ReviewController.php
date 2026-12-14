<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Models\AdminGameModel;
use App\Models\AdminModel;
use App\Models\AdminReviewModel;

class ReviewController extends BaseController
{
    public function index(): void
    {
        $admin = AdminAuth::requireAdmin();

        $rawGameId = isset($_GET['game_id']) ? (int) $_GET['game_id'] : 0;
        $gameId = $rawGameId > 0 ? $rawGameId : null;

        $rawStatus = strtolower(trim((string) ($_GET['status'] ?? 'all')));
        $allowedStatuses = ['all', 'visible', 'hidden'];
        $status = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'all';

        $search = substr(trim((string) ($_GET['q'] ?? '')), 0, 80);

        $perPage = 25;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));

        $reviewModel = new AdminReviewModel();
        $gameModel = new AdminGameModel();
        $adminModel = new AdminModel();

        $totalReviews = $reviewModel->countReviews($gameId, $status, $search);
        $totalPages = max(1, (int) ceil($totalReviews / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $reviews = $totalReviews > 0
            ? $reviewModel->listReviews($gameId, $status, $search, $perPage, $offset)
            : [];

        $games = $gameModel->listGames();
        $reviewAuditLogs = $adminModel->getRecentAuditLogs(10, 'review');

        $this->render('admin/reviews/index', [
            'pageTitle' => 'Manage Reviews — Admin — ' . app_config('name'),
            'admin' => $admin,
            'reviews' => $reviews,
            'games' => $games,
            'reviewAuditLogs' => $reviewAuditLogs,
            'totalReviews' => $totalReviews,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'activeGameId' => $gameId ?? 0,
            'activeStatus' => $status,
            'activeSearch' => $search,
            'flash' => get_flash('admin_notice'),
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function hide(array $params = []): void
    {
        $this->moderate($params, false);
    }

    /**
     * @param array<string, string> $params
     */
    public function restore(array $params = []): void
    {
        $this->moderate($params, true);
    }

    /**
     * @param array<string, string> $params
     */
    public function destroy(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if (!$this->verifyCsrf()) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Security check failed.']);
            redirect('/admin/reviews');
        }

        $reason = $this->readReason();
        if ($reason === null) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => 'Moderation reason is required (3–200 characters) for audit logging.',
            ]);
            redirect('/admin/reviews');
        }

        $model = new AdminReviewModel();
        if (!$model->delete($id, (int) $admin['id'], $reason)) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Review record not found.']);
            redirect('/admin/reviews');
        }

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Review #%d deleted and logged in the audit trail.', $id),
        ]);
        redirect('/admin/reviews');
    }

    /**
     * @param array<string, string> $params
     */
    private function moderate(array $params, bool $visible): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if (!$this->verifyCsrf()) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Security check failed.']);
            redirect('/admin/reviews');
        }

        $reason = $this->readReason();
        if (!$visible && $reason === null) {
            set_flash('admin_notice', [
                'type' => 'error',
                'message' => 'A hide reason is required (3–200 characters) for audit logging.',
            ]);
            redirect('/admin/reviews');
        }

        if ($visible && $reason === null) {
            $reason = 'Restored from reviews moderation list';
        }

        $model = new AdminReviewModel();
        $success = $visible
            ? $model->restore($id, (int) $admin['id'], $reason)
            : $model->hide($id, (int) $admin['id'], $reason);

        if (!$success) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Review record not found.']);
            redirect('/admin/reviews');
        }

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => $visible
                ? sprintf('Review #%d restored and logged in the audit trail.', $id)
                : sprintf('Review #%d hidden and logged in the audit trail.', $id),
        ]);
        redirect('/admin/reviews');
    }

    private function verifyCsrf(): bool
    {
        $token = isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null;
        return verify_csrf_token($token);
    }

    private function readReason(): ?string
    {
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $length = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);

        if ($length < 3 || $length > 200) {
            return null;
        }

        return $reason;
    }
}
