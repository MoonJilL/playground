<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\PlayerIdentity;
use App\Models\PlayerModel;

class PlayerController extends BaseController
{
    /**
     * Render the Player Profile page (`GET /profile`).
     */
    public function profile(): void
    {
        $player = PlayerIdentity::current();
        $stats = [
            'total_plays' => 0,
            'best_score' => null,
            'total_best_score' => 0,
            'unique_games' => 0,
            'best_game' => null,
        ];
        $recentHistory = [];

        if ($player !== null) {
            $playerId = (int) $player['id'];
            $playerModel = new PlayerModel();
            $playerModel->touchLastSeen($playerId);
            $stats = $playerModel->getProfileStats($playerId);
            $recentHistory = $playerModel->getPlayerHistory($playerId, 5, 0);
        }

        $this->render('player/profile', [
            'elementTheme' => 'light',
            'useGsap' => true,
            'pageTitle' => ($player !== null ? (string) $player['nickname'] . ' — Profile' : 'Player Profile') . ' — ' . app_config('name'),
            'metaDescription' => 'Manage your Playground guest nickname, view your personal gaming stats, and check your best scores.',
            'player' => $player,
            'stats' => $stats,
            'recentHistory' => $recentHistory,
            'flash' => get_flash('player_identity'),
            'pageStyles' => ['css/pages/player.css'],
            'pageScripts' => ['js/pages/player.js'],
        ]);
    }

    /**
     * Render the Player Game History page (`GET /history`).
     */
    public function history(): void
    {
        $player = PlayerIdentity::current();
        $perPage = 12;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));

        $totalEntries = 0;
        $totalPages = 1;
        $currentPage = 1;
        $history = [];

        if ($player !== null) {
            $playerId = (int) $player['id'];
            $playerModel = new PlayerModel();
            $playerModel->touchLastSeen($playerId);

            $totalEntries = $playerModel->countPlayerHistory($playerId);
            $totalPages = max(1, (int) ceil($totalEntries / $perPage));
            $currentPage = min($requestedPage, $totalPages);
            $offset = ($currentPage - 1) * $perPage;

            if ($totalEntries > 0) {
                $history = $playerModel->getPlayerHistory($playerId, $perPage, $offset);
            }
        }

        $this->render('player/history', [
            'elementTheme' => 'light',
            'useGsap' => true,
            'pageTitle' => 'Game History — ' . app_config('name'),
            'metaDescription' => 'Review your recorded game sessions, scores, and play durations on Playground.',
            'player' => $player,
            'history' => $history,
            'totalEntries' => $totalEntries,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'flash' => get_flash('player_identity'),
            'pageStyles' => ['css/pages/player.css'],
            'pageScripts' => ['js/pages/player.js'],
        ]);
    }

    /**
     * Create a new guest identity or update the current player's nickname (`POST /player/identity`).
     */
    public function saveIdentity(): void
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        $isJsonBody = stripos($contentType, 'application/json') !== false;
        $wantsJson = $isJsonBody
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

        $payload = $_POST;
        if ($isJsonBody) {
            $rawBody = file_get_contents('php://input');
            $decoded = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
            if (!is_array($decoded)) {
                json_response([
                    'ok' => false,
                    'error' => 'Invalid JSON request payload.',
                ], 400);
            }
            $payload = $decoded;
        }

        $redirectTarget = $this->sanitizeRedirectTarget((string) ($payload['redirect_to'] ?? '/profile'));
        $submittedToken = isset($payload['_token']) && is_string($payload['_token'])
            ? $payload['_token']
            : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])
                ? $_SERVER['HTTP_X_CSRF_TOKEN']
                : null);

        if (!verify_csrf_token($submittedToken)) {
            if ($wantsJson) {
                json_response([
                    'ok' => false,
                    'error' => 'Security check failed. Please refresh the page and try again.',
                ], 403);
            }

            set_flash('player_identity', [
                'type' => 'error',
                'message' => 'Security check failed. Please try again.',
            ]);
            redirect($redirectTarget);
        }

        $rawNickname = isset($payload['nickname']) && is_string($payload['nickname'])
            ? $payload['nickname']
            : '';

        $validation = PlayerIdentity::validateNickname($rawNickname);
        if (!$validation['valid']) {
            $errorMsg = (string) ($validation['error'] ?? 'Invalid nickname.');
            if ($wantsJson) {
                json_response([
                    'ok' => false,
                    'error' => $errorMsg,
                    'field' => 'nickname',
                ], 422);
            }

            set_flash('player_identity', [
                'type' => 'error',
                'message' => $errorMsg,
                'old_nickname' => $rawNickname,
            ]);
            redirect($redirectTarget);
        }

        $nickname = $validation['nickname'];
        $playerModel = new PlayerModel();
        $existingPlayer = PlayerIdentity::current();

        if ($existingPlayer !== null) {
            $playerId = (int) $existingPlayer['id'];
            if ((string) $existingPlayer['nickname'] !== $nickname) {
                $playerModel->updateNickname($playerId, $nickname);
            } else {
                $playerModel->touchLastSeen($playerId);
            }

            $cookieName = (string) app_config('cookies.guest_name', 'pg_guest_token');
            $existingRawToken = (string) ($_COOKIE[$cookieName] ?? '');
            if ($existingRawToken !== '') {
                PlayerIdentity::issueCookie($existingRawToken);
            }

            $playerData = [
                'id' => $playerId,
                'nickname' => $nickname,
                'created_at' => (string) $existingPlayer['created_at'],
            ];
            PlayerIdentity::reset(array_merge($existingPlayer, ['nickname' => $nickname]));
            $mode = 'updated';
            $message = 'Nickname updated to "' . $nickname . '".';
            $statusCode = 200;
        } else {
            $rawToken = PlayerIdentity::generateToken();
            $tokenHash = PlayerIdentity::hashToken($rawToken);
            $created = $playerModel->createGuest($nickname, $tokenHash);

            PlayerIdentity::issueCookie($rawToken);
            PlayerIdentity::reset($created);

            $playerData = [
                'id' => (int) $created['id'],
                'nickname' => (string) $created['nickname'],
                'created_at' => (string) $created['created_at'],
            ];
            $mode = 'created';
            $message = 'Welcome, ' . $nickname . '! Your guest profile is ready.';
            $statusCode = 201;
        }

        if ($wantsJson) {
            json_response([
                'ok' => true,
                'mode' => $mode,
                'message' => $message,
                'player' => $playerData,
            ], $statusCode);
        }

        set_flash('player_identity', [
            'type' => 'success',
            'message' => $message,
        ]);
        redirect($redirectTarget);
    }

    /**
     * Whitelist non-AJAX redirect destinations.
     */
    private function sanitizeRedirectTarget(string $target): string
    {
        $allowed = ['/profile', '/history'];
        return in_array($target, $allowed, true) ? $target : '/profile';
    }
}
