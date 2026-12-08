<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Helpers\PlayerIdentity;
use App\Models\GameModel;
use App\Models\PlayerModel;
use App\Models\ScoreModel;

class ScoreApiController extends BaseController
{
    private const NONCE_TTL_SECONDS = 7200; // 2 hours
    private const MAX_SESSION_NONCES = 10;
    private const PLAY_SESSION_LIMIT_COUNT = 30;
    private const PLAY_SESSION_LIMIT_WINDOW = 60;
    private const SCORE_COOLDOWN_SECONDS = 1;
    private const SCORE_LIMIT_COUNT = 20;
    private const SCORE_LIMIT_WINDOW = 600;

    /**
     * Issue a single-use play_nonce and record session start timestamp (`POST /api/play-sessions`).
     */
    public function createPlaySession(): void
    {
        $payload = $this->readJsonPayload();
        if ($payload === null) {
            json_response(['ok' => false, 'error' => 'Invalid JSON request payload.'], 400);
        }

        $submittedCsrf = $this->extractCsrfToken($payload);
        if (!verify_csrf_token($submittedCsrf)) {
            json_response(['ok' => false, 'error' => 'Security check failed. Please refresh and try again.'], 403);
        }

        $player = PlayerIdentity::current();
        if ($player === null) {
            json_response(['ok' => false, 'error' => 'Player guest identity is required before starting a run.'], 401);
        }

        $playerId = (int) $player['id'];

        if (array_key_exists('player_id', $payload) && (int) $payload['player_id'] !== $playerId) {
            json_response(['ok' => false, 'error' => 'Player identity mismatch.'], 403);
        }

        $gameSlug = trim((string) ($payload['game_slug'] ?? ''));
        if ($gameSlug === '' || strlen($gameSlug) > 140 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $gameSlug) !== 1) {
            json_response(['ok' => false, 'error' => 'Invalid game identifier.'], 422);
        }

        $gameModel = new GameModel();
        $game = $gameModel->getActiveGameBySlug($gameSlug);
        if ($game === null || resolve_game_entry((string) ($game['game_path'] ?? '')) === null) {
            json_response(['ok' => false, 'error' => 'Game is unavailable or inactive.'], 404);
        }

        $rate = $this->consumeRateSlot(
            'pg_play_rl_' . $playerId . '_' . sha1($this->clientIp()),
            self::PLAY_SESSION_LIMIT_COUNT,
            self::PLAY_SESSION_LIMIT_WINDOW,
            0
        );
        if (!$rate['allowed']) {
            json_response([
                'ok' => false,
                'error' => 'Too many play sessions started. Please wait a moment before starting again.',
                'retry_after' => $rate['retry_after'],
            ], 429);
        }

        start_app_session();
        $now = time();
        $nonce = bin2hex(random_bytes(16));

        $sessions = isset($_SESSION['pg_play_sessions']) && is_array($_SESSION['pg_play_sessions'])
            ? $_SESSION['pg_play_sessions']
            : [];

        // Prune expired nonces and cap stored nonces per PHP session.
        foreach ($sessions as $key => $entry) {
            if (!is_array($entry) || (int) ($entry['expires_at'] ?? 0) < $now) {
                unset($sessions[$key]);
            }
        }
        while (count($sessions) >= self::MAX_SESSION_NONCES) {
            $oldestKey = array_key_first($sessions);
            if ($oldestKey === null) {
                break;
            }
            unset($sessions[$oldestKey]);
        }

        $sessions[$nonce] = [
            'player_id' => $playerId,
            'game_id' => (int) $game['id'],
            'slug' => (string) $game['slug'],
            'started_at' => $now,
            'expires_at' => $now + self::NONCE_TTL_SECONDS,
        ];
        $_SESSION['pg_play_sessions'] = $sessions;

        (new PlayerModel())->touchLastSeen($playerId);

        json_response([
            'ok' => true,
            'play_nonce' => $nonce,
            'started_at' => $now,
        ], 201);
    }

    /**
     * Validate play_nonce, player cookie, duration, and score plausibility, then save (`POST /api/scores`).
     */
    public function submitScore(): void
    {
        $payload = $this->readJsonPayload();
        if ($payload === null) {
            json_response(['ok' => false, 'error' => 'Invalid JSON request payload.'], 400);
        }

        $submittedCsrf = $this->extractCsrfToken($payload);
        if (!verify_csrf_token($submittedCsrf)) {
            json_response(['ok' => false, 'error' => 'Security check failed. Please refresh the page and try again.'], 403);
        }

        $player = PlayerIdentity::current();
        if ($player === null) {
            json_response(['ok' => false, 'error' => 'Valid guest player cookie is required to submit scores.'], 401);
        }

        $playerId = (int) $player['id'];

        if (array_key_exists('player_id', $payload) && (int) $payload['player_id'] !== $playerId) {
            json_response(['ok' => false, 'error' => 'Player identity mismatch.'], 403);
        }

        $rate = $this->consumeRateSlot(
            'pg_score_rl_' . $playerId . '_' . sha1($this->clientIp()),
            self::SCORE_LIMIT_COUNT,
            self::SCORE_LIMIT_WINDOW,
            self::SCORE_COOLDOWN_SECONDS
        );
        if (!$rate['allowed']) {
            json_response([
                'ok' => false,
                'error' => 'Score submissions are rate-limited. Please wait a few seconds before submitting again.',
                'retry_after' => $rate['retry_after'],
            ], 429);
        }

        $gameSlug = trim((string) ($payload['game_slug'] ?? ''));
        if ($gameSlug === '' || strlen($gameSlug) > 140 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $gameSlug) !== 1) {
            json_response(['ok' => false, 'error' => 'Invalid game identifier.'], 422);
        }

        $nonce = trim((string) ($payload['play_nonce'] ?? ''));
        if (preg_match('/^[a-f0-9]{32}$/', $nonce) !== 1) {
            json_response(['ok' => false, 'error' => 'Invalid play session nonce format.'], 422);
        }

        start_app_session();
        $playSessions = isset($_SESSION['pg_play_sessions']) && is_array($_SESSION['pg_play_sessions'])
            ? $_SESSION['pg_play_sessions']
            : [];

        if (!isset($playSessions[$nonce]) || !is_array($playSessions[$nonce])) {
            json_response(['ok' => false, 'error' => 'Play session nonce is missing, invalid, or already used.'], 409);
        }

        // Atomic single-use consumption before further validation or DB write.
        $sessionData = $playSessions[$nonce];
        unset($_SESSION['pg_play_sessions'][$nonce]);

        $now = time();
        if ((int) ($sessionData['expires_at'] ?? 0) < $now) {
            json_response(['ok' => false, 'error' => 'Play session nonce has expired. Please start a new run.'], 422);
        }

        if ((int) ($sessionData['player_id'] ?? 0) !== $playerId) {
            json_response(['ok' => false, 'error' => 'Play session does not belong to the active guest player.'], 403);
        }

        if ((string) ($sessionData['slug'] ?? '') !== $gameSlug) {
            json_response(['ok' => false, 'error' => 'Play session does not match the submitted game.'], 422);
        }

        $gameModel = new GameModel();
        $game = $gameModel->getActiveGameBySlug($gameSlug);
        if ($game === null || resolve_game_entry((string) ($game['game_path'] ?? '')) === null) {
            json_response(['ok' => false, 'error' => 'Game is currently inactive or unavailable.'], 404);
        }

        $gameId = (int) $game['id'];
        if ((int) ($sessionData['game_id'] ?? 0) !== $gameId) {
            json_response(['ok' => false, 'error' => 'Play session game ID mismatch.'], 422);
        }

        $rawDuration = $payload['duration_seconds'] ?? null;
        if (!is_int($rawDuration)) {
            json_response(['ok' => false, 'error' => 'Duration must be a whole number of seconds.'], 422);
        }
        $durationSeconds = $rawDuration;

        $rawScore = $payload['score'] ?? null;
        if (!is_int($rawScore) || $rawScore < 0) {
            json_response(['ok' => false, 'error' => 'Score must be a non-negative integer.'], 422);
        }
        $score = $rawScore;

        $rules = $this->getGameRules($gameSlug);
        $minDuration = max(1, (int) ($rules['min_duration'] ?? 1));
        $maxScore = max(0, (int) ($rules['max_score'] ?? 100000));
        $maxRate = max(1, (int) ($rules['max_score_per_second'] ?? 200));

        if ($durationSeconds < $minDuration || $durationSeconds > 86400) {
            json_response([
                'ok' => false,
                'error' => 'Submitted play duration is out of valid range.',
            ], 422);
        }

        $startedAt = (int) ($sessionData['started_at'] ?? $now);
        $serverElapsed = max(0, $now - $startedAt);
        if ($durationSeconds > ($serverElapsed + 5)) {
            json_response([
                'ok' => false,
                'error' => 'Submitted duration exceeds actual server-measured session time.',
            ], 422);
        }

        if ($score > $maxScore) {
            json_response([
                'ok' => false,
                'error' => 'Submitted score exceeds maximum allowed range for this game.',
            ], 422);
        }

        if ($score > 0 && $score > ($durationSeconds * $maxRate)) {
            json_response([
                'ok' => false,
                'error' => 'Submitted score failed plausibility verification for the recorded duration.',
            ], 422);
        }

        $scoreModel = new ScoreModel();
        $previousBest = $scoreModel->getPlayerBestScore($playerId, $gameId);
        $scoreId = $scoreModel->insertScore($playerId, $gameId, $score, $durationSeconds);

        (new PlayerModel())->touchLastSeen($playerId);

        $isNewBest = $previousBest === null || $score > $previousBest;
        $personalBest = $previousBest === null ? $score : max($previousBest, $score);

        json_response([
            'ok' => true,
            'score_id' => $scoreId,
            'score' => $score,
            'duration_seconds' => $durationSeconds,
            'is_new_best' => $isNewBest,
            'personal_best' => $personalBest,
        ], 201);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJsonPayload(): ?array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractCsrfToken(array $payload): ?string
    {
        if (isset($payload['_token']) && is_string($payload['_token'])) {
            return $payload['_token'];
        }

        if (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        return null;
    }

    /**
     * @return array{min_duration: int, max_score: int, max_score_per_second: int}
     */
    private function getGameRules(string $slug): array
    {
        static $rulesMap = null;
        if ($rulesMap === null) {
            $file = (string) app_config('paths.config') . '/games.php';
            $loaded = is_file($file) ? require $file : [];
            $rulesMap = is_array($loaded) ? $loaded : [];
        }

        $entry = $rulesMap[$slug] ?? [];
        return [
            'min_duration' => (int) ($entry['min_duration'] ?? 1),
            'max_score' => (int) ($entry['max_score'] ?? 100000),
            'max_score_per_second' => (int) ($entry['max_score_per_second'] ?? 200),
        ];
    }

    private function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        return $ip !== '' ? $ip : '127.0.0.1';
    }

    /**
     * File-based sliding-window + cooldown rate limiter stored in sys_get_temp_dir().
     *
     * @return array{allowed: bool, retry_after: int}
     */
    private function consumeRateSlot(string $bucketKey, int $maxRequests, int $windowSeconds, int $cooldownSeconds): array
    {
        $file = rtrim(sys_get_temp_dir(), '/\\') . '/' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $bucketKey) . '.json';
        $now = time();
        $cutoff = $now - $windowSeconds;

        $timestamps = [];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $val) {
                    if ((is_int($val) || is_numeric($val)) && (int) $val > $cutoff) {
                        $timestamps[] = (int) $val;
                    }
                }
            }
        }

        if ($cooldownSeconds > 0 && !empty($timestamps)) {
            $latest = max($timestamps);
            $elapsed = $now - $latest;
            if ($elapsed < $cooldownSeconds) {
                return [
                    'allowed' => false,
                    'retry_after' => max(1, $cooldownSeconds - $elapsed),
                ];
            }
        }

        if (count($timestamps) >= $maxRequests) {
            $oldest = min($timestamps);
            return [
                'allowed' => false,
                'retry_after' => max(1, ($oldest + $windowSeconds) - $now),
            ];
        }

        $timestamps[] = $now;
        @file_put_contents($file, json_encode(array_values($timestamps)), LOCK_EX);

        return ['allowed' => true, 'retry_after' => 0];
    }
}
