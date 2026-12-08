<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\AdminAuth;
use App\Models\AdminGameModel;
use App\Models\AdminModel;
use App\Models\AdminScoreModel;

class ScoreController extends BaseController
{
    public function index(): void
    {
        $admin = AdminAuth::requireAdmin();

        $rawGameId = isset($_GET['game_id']) ? (int) $_GET['game_id'] : 0;
        $gameId = $rawGameId > 0 ? $rawGameId : null;
        $nickname = substr(trim((string) ($_GET['q'] ?? '')), 0, 40);

        $perPage = 25;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));

        $scoreModel = new AdminScoreModel();
        $gameModel = new AdminGameModel();
        $adminModel = new AdminModel();

        $totalScores = $scoreModel->countScores($gameId, $nickname);
        $totalPages = max(1, (int) ceil($totalScores / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $scores = $totalScores > 0
            ? $scoreModel->listScores($gameId, $nickname, $perPage, $offset)
            : [];

        $games = $gameModel->listGames();
        $scoreAuditLogs = $adminModel->getRecentAuditLogs(10, 'score');

        $this->render('admin/scores/index', [
            'pageTitle' => 'Manage Scores — Admin — ' . app_config('name'),
            'admin' => $admin,
            'scores' => $scores,
            'games' => $games,
            'scoreAuditLogs' => $scoreAuditLogs,
            'totalScores' => $totalScores,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'activeGameId' => $gameId ?? 0,
            'activeSearch' => $nickname,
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

        $scoreModel = new AdminScoreModel();
        $score = $id > 0 ? $scoreModel->findById($id) : null;

        if ($score === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $adminModel = new AdminModel();
        $recentScoreAudits = array_values(array_filter(
            $adminModel->getRecentAuditLogs(25, 'score'),
            static fn (array $log): bool => (int) ($log['entity_id'] ?? 0) === $id
        ));

        $this->render('admin/scores/show', [
            'pageTitle' => 'Score #' . $id . ' — Admin — ' . app_config('name'),
            'admin' => $admin,
            'score' => $score,
            'auditLogs' => $recentScoreAudits,
            'flash' => get_flash('admin_notice'),
            'pageStyles' => ['css/pages/admin.css'],
            'pageScripts' => ['js/pages/admin.js'],
        ], 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function moderate(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            http_response_code(403);
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Security check failed.']);
            redirect($id > 0 ? '/admin/scores/' . $id : '/admin/scores');
        }

        $rawScore = trim((string) ($_POST['score'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));

        if ($rawScore === '' || ctype_digit($rawScore) === false) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Moderated score must be a non-negative integer.']);
            redirect('/admin/scores/' . $id);
        }

        $newScore = (int) $rawScore;
        if ($newScore < 0 || $newScore > 1000000000) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Moderated score value is out of range.']);
            redirect('/admin/scores/' . $id);
        }

        $reasonLen = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
        if ($reasonLen < 3 || $reasonLen > 200) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Moderation reason is required (3–200 characters) for audit logging.']);
            redirect('/admin/scores/' . $id);
        }

        $model = new AdminScoreModel();
        if (!$model->moderateScore($id, $newScore, (int) $admin['id'], $reason)) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Score #%d moderated to %s and logged in audit trail.', $id, number_format($newScore)),
        ]);

        redirect('/admin/scores/' . $id);
    }

    /**
     * @param array<string, string> $params
     */
    public function destroy(array $params = []): void
    {
        $admin = AdminAuth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if (!verify_csrf_token(isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null)) {
            http_response_code(403);
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Security check failed.']);
            redirect('/admin/scores');
        }

        $reason = trim((string) ($_POST['reason'] ?? 'Invalid score removed by CEO'));
        if ($reason === '') {
            $reason = 'Invalid score removed by CEO';
        }
        $reason = function_exists('mb_substr') ? mb_substr($reason, 0, 200, 'UTF-8') : substr($reason, 0, 200);

        $model = new AdminScoreModel();
        if (!$model->deleteScore($id, (int) $admin['id'], $reason)) {
            set_flash('admin_notice', ['type' => 'error', 'message' => 'Score record not found.']);
            redirect('/admin/scores');
        }

        set_flash('admin_notice', [
            'type' => 'success',
            'message' => sprintf('Score #%d deleted and logged in audit trail.', $id),
        ]);

        redirect('/admin/scores');
    }
}
