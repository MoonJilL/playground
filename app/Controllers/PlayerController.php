<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\PlayerIdentity;
use App\Helpers\RateLimiter;
use App\Models\PlayerModel;

class PlayerController extends BaseController
{
    /**
     * Phase 7 — identity write budget.
     *
     * The guest identity endpoint creates or renames a player record, so it
     * needs a budget. The limit is deliberately generous for a real player:
     * onboarding is a single POST, a nickname change is a single POST, and a
     * Game Bridge identity recovery is also a single POST. Ten writes per
     * minute per browser session is far above normal use and only trips on
     * runaway loops.
     */
    private const IDENTITY_SESSION_LIMIT = 10;
    private const IDENTITY_SESSION_WINDOW = 60;

    /**
     * Phase 7 — per-IP backstop.
     *
     * The session bucket is the precise guard; this one only catches scripts
     * that rotate sessions between requests. It is intentionally high so a
     * shared proxy IP (InfinityFree / Cloudflare front end) cannot throttle
     * legitimate onboarding for unrelated visitors.
     */
    private const IDENTITY_IP_LIMIT = 120;
    private const IDENTITY_IP_WINDOW = 60;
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

        // Phase 7: consume the identity write budget only after CSRF and
        // nickname validation passed, so rejected requests neither create a
        // player nor burn a slot, and no write happens once the budget is
        // exhausted.
        $rateLimit = $this->consumeIdentityRateLimit();
        if (!$rateLimit['allowed']) {
            $retryAfter = (int) $rateLimit['retry_after'];
            $message = sprintf(
                'Too many nickname updates. Please wait %d second%s and try again.',
                $retryAfter,
                $retryAfter === 1 ? '' : 's'
            );

            if ($wantsJson) {
                json_response([
                    'ok' => false,
                    'error' => $message,
                    'retry_after' => $retryAfter,
                ], 429);
            }

            set_flash('player_identity', [
                'type' => 'error',
                'message' => $message,
            ]);
            redirect($redirectTarget);
        }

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
     * Consume one slot from the guest identity write budget.
     *
     * Two file-based sliding windows are used, matching the existing
     * `App\Helpers\RateLimiter` storage approach (no database writes, no
     * background process, InfinityFree compatible):
     *  - a per-session window that precisely protects one browser,
     *  - a per-IP backstop that only catches session-rotating scripts.
     *
     * @return array{allowed: bool, retry_after: int}
     */
    private function consumeIdentityRateLimit(): array
    {
        start_app_session();

        $buckets = [];

        $sessionId = session_id();
        if (is_string($sessionId) && $sessionId !== '') {
            $buckets[] = [
                'pg_identity_rl_s_' . sha1($sessionId),
                self::IDENTITY_SESSION_LIMIT,
                self::IDENTITY_SESSION_WINDOW,
            ];
        }

        $buckets[] = [
            'pg_identity_rl_ip_' . sha1($this->clientIp()),
            self::IDENTITY_IP_LIMIT,
            self::IDENTITY_IP_WINDOW,
        ];

        foreach ($buckets as $bucket) {
            $result = RateLimiter::consume($bucket[0], (int) $bucket[1], (int) $bucket[2], 0);
            if (!$result['allowed']) {
                return [
                    'allowed' => false,
                    'retry_after' => (int) $result['retry_after'],
                ];
            }
        }

        return ['allowed' => true, 'retry_after' => 0];
    }

    /**
     * Resolve the direct client address.
     *
     * Proxy headers are deliberately ignored: a spoofable value would let a
     * caller rotate buckets and bypass the budget.
     */
    private function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

        return $ip !== '' ? $ip : '127.0.0.1';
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
