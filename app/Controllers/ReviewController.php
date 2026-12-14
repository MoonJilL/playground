<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\PlayerIdentity;
use App\Models\GameModel;
use App\Models\ReviewModel;
use PDOException;
use Throwable;

class ReviewController extends BaseController
{
    private const MAX_REVIEW_LENGTH = 500;

    private const RATE_LIMIT_PLAYER_COUNT = 5;
    private const RATE_LIMIT_PLAYER_WINDOW = 600;
    private const RATE_LIMIT_IP_COUNT = 20;
    private const RATE_LIMIT_IP_WINDOW = 600;
    private const RATE_LIMIT_COOLDOWN = 3;

    /**
     * Create a review for the active game (`POST /games/{slug}/reviews`).
     *
     * @param array<string, string> $params
     */
    public function store(array $params = []): void
    {
        $game = $this->resolveGame($params);
        if ($game === null) {
            return;
        }

        $slug = (string) $game['slug'];
        $player = $this->requirePlayer($slug);
        $this->verifyCsrf($slug);

        $playerId = (int) $player['id'];
        $gameId = (int) $game['id'];

        $rateLimit = $this->consumeRateLimit($playerId);
        if (!$rateLimit['allowed']) {
            $this->flashRateLimit($slug, $rateLimit['retry_after']);
            return;
        }

        $validation = $this->validateReviewInput($_POST);
        if (!$validation['valid']) {
            set_flash('review_form', [
                'errors' => $validation['errors'],
                'old' => $validation['old'],
            ]);
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'Please fix the highlighted review fields.',
            ]);
            $this->redirectToGame($slug);
            return;
        }

        $model = new ReviewModel();
        $existing = $model->getForPlayerAndGame($gameId, $playerId);
        if ($existing !== null) {
            set_flash('review_notice', [
                'type' => 'info',
                'message' => 'You have already reviewed this game. Update your existing review below.',
            ]);
            $this->redirectToGame($slug);
            return;
        }

        try {
            $model->create($gameId, $playerId, $validation['rating'], $validation['review_text']);
        } catch (PDOException $exception) {
            if ($this->isDuplicateReviewException($exception)) {
                set_flash('review_notice', [
                    'type' => 'info',
                    'message' => 'You have already reviewed this game. Your existing review is shown below.',
                ]);
                $this->redirectToGame($slug);
                return;
            }
            throw $exception;
        }

        set_flash('review_notice', [
            'type' => 'success',
            'message' => 'Your review has been published.',
        ]);
        $this->redirectToGame($slug);
    }

    /**
     * Update the current player's review (`POST /games/{slug}/reviews/{id}`).
     *
     * @param array<string, string> $params
     */
    public function update(array $params = []): void
    {
        $game = $this->resolveGame($params);
        if ($game === null) {
            return;
        }

        $slug = (string) $game['slug'];
        $player = $this->requirePlayer($slug);
        $this->verifyCsrf($slug);

        $playerId = (int) $player['id'];
        $gameId = (int) $game['id'];
        $reviewId = (int) ($params['id'] ?? 0);

        $rateLimit = $this->consumeRateLimit($playerId);
        if (!$rateLimit['allowed']) {
            $this->flashRateLimit($slug, $rateLimit['retry_after']);
            return;
        }

        $model = new ReviewModel();
        $review = $reviewId > 0 ? $model->findOwnedReview($reviewId, $gameId, $playerId) : null;

        if ($review === null) {
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'Review not found, or it does not belong to your player identity.',
            ]);
            $this->redirectToGame($slug);
            return;
        }

        $validation = $this->validateReviewInput($_POST);
        if (!$validation['valid']) {
            set_flash('review_form', [
                'errors' => $validation['errors'],
                'old' => $validation['old'],
            ]);
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'Please fix the highlighted review fields.',
            ]);
            $this->redirectToGame($slug);
            return;
        }

        $model->updateOwn(
            $reviewId,
            $gameId,
            $playerId,
            $validation['rating'],
            $validation['review_text']
        );

        $isVisible = (int) ($review['is_visible'] ?? 1) === 1;
        set_flash('review_notice', [
            'type' => 'success',
            'message' => $isVisible
                ? 'Your review has been updated.'
                : 'Your review has been updated. It remains hidden by moderation.',
        ]);
        $this->redirectToGame($slug);
    }

    /**
     * Delete the current player's review (`POST /games/{slug}/reviews/{id}/delete`).
     *
     * @param array<string, string> $params
     */
    public function destroy(array $params = []): void
    {
        $game = $this->resolveGame($params);
        if ($game === null) {
            return;
        }

        $slug = (string) $game['slug'];
        $player = $this->requirePlayer($slug);
        $this->verifyCsrf($slug);

        $playerId = (int) $player['id'];
        $gameId = (int) $game['id'];
        $reviewId = (int) ($params['id'] ?? 0);

        $rateLimit = $this->consumeRateLimit($playerId);
        if (!$rateLimit['allowed']) {
            $this->flashRateLimit($slug, $rateLimit['retry_after']);
            return;
        }

        $model = new ReviewModel();
        $review = $reviewId > 0 ? $model->findOwnedReview($reviewId, $gameId, $playerId) : null;

        if ($review === null) {
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'Review not found, or it does not belong to your player identity.',
            ]);
            $this->redirectToGame($slug);
            return;
        }

        if (!$model->deleteOwn($reviewId, $gameId, $playerId)) {
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'The review could not be deleted. Please try again.',
            ]);
            $this->redirectToGame($slug);
            return;
        }

        set_flash('review_notice', [
            'type' => 'success',
            'message' => 'Your review has been deleted.',
        ]);
        $this->redirectToGame($slug);
    }

    /**
     * @param array<string, string> $params
     * @return array<string, mixed>|null
     */
    private function resolveGame(array $params): ?array
    {
        $slug = trim((string) ($params['slug'] ?? ''));

        if ($slug === ''
            || strlen($slug) > 140
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1
        ) {
            $this->notFound(['path' => current_path()]);
            return null;
        }

        $game = (new GameModel())->getActiveGameBySlug($slug);
        if ($game === null) {
            $this->notFound(['path' => current_path()]);
            return null;
        }

        return $game;
    }

    /**
     * @return array<string, mixed>
     */
    private function requirePlayer(string $slug): array
    {
        $player = PlayerIdentity::current();

        if ($player === null) {
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'Set your nickname before writing a review.',
            ]);
            $this->redirectToGame($slug);
        }

        return $player;
    }

    private function verifyCsrf(string $slug): void
    {
        $token = isset($_POST['_token']) && is_string($_POST['_token']) ? $_POST['_token'] : null;

        if (!verify_csrf_token($token)) {
            set_flash('review_notice', [
                'type' => 'error',
                'message' => 'Security check failed. Please refresh the page and try again.',
            ]);
            $this->redirectToGame($slug);
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *     valid: bool,
     *     errors: array<string, string>,
     *     rating: int,
     *     review_text: string|null,
     *     old: array{rating: int, review_text: string}
     * }
     */
    private function validateReviewInput(array $input): array
    {
        $errors = [];
        $rating = 0;
        $rawRating = $input['rating'] ?? null;

        if (!is_scalar($rawRating) || ctype_digit(trim((string) $rawRating)) === false) {
            $errors['rating'] = 'Please choose a rating from 1 to 5 stars.';
        } else {
            $rating = (int) $rawRating;
            if ($rating < 1 || $rating > 5) {
                $errors['rating'] = 'Rating must be between 1 and 5 stars.';
            }
        }

        $rawText = $input['review_text'] ?? '';
        if (!is_string($rawText)) {
            $errors['review_text'] = 'Review text must be plain text.';
            $rawText = '';
        }

        $text = str_replace(["\r\n", "\r"], "\n", $rawText);
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text) === 1) {
            $errors['review_text'] = 'Review text contains unsupported control characters.';
        }

        if (function_exists('mb_check_encoding') && !mb_check_encoding($text, 'UTF-8')) {
            $errors['review_text'] = 'Review text must be valid UTF-8 text.';
        }

        $text = trim($text);
        $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);

        if ($length > self::MAX_REVIEW_LENGTH) {
            $errors['review_text'] = 'Review text must be 500 characters or fewer.';
        }

        $oldText = function_exists('mb_substr')
            ? mb_substr($text, 0, self::MAX_REVIEW_LENGTH, 'UTF-8')
            : substr($text, 0, self::MAX_REVIEW_LENGTH);

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'rating' => $rating,
            'review_text' => $text === '' ? null : $text,
            'old' => [
                'rating' => max(0, min(5, $rating)),
                'review_text' => $oldText,
            ],
        ];
    }

    /**
     * @return array{allowed: bool, retry_after: int}
     */
    private function consumeRateLimit(int $playerId): array
    {
        $player = $this->consumeRateSlot(
            'review_player_' . $playerId,
            self::RATE_LIMIT_PLAYER_COUNT,
            self::RATE_LIMIT_PLAYER_WINDOW,
            self::RATE_LIMIT_COOLDOWN
        );

        if (!$player['allowed']) {
            return $player;
        }

        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        if ($ip === '') {
            $ip = '127.0.0.1';
        }

        return $this->consumeRateSlot(
            'review_ip_' . sha1($ip),
            self::RATE_LIMIT_IP_COUNT,
            self::RATE_LIMIT_IP_WINDOW,
            self::RATE_LIMIT_COOLDOWN
        );
    }

    /**
     * File-based sliding-window + cooldown limiter. It mirrors the score API
     * limiter without modifying the verified ScoreApiController.
     *
     * @return array{allowed: bool, retry_after: int}
     */
    private function consumeRateSlot(
        string $bucketKey,
        int $maxRequests,
        int $windowSeconds,
        int $cooldownSeconds
    ): array {
        $file = rtrim(sys_get_temp_dir(), '/\\')
            . '/'
            . preg_replace('/[^a-zA-Z0-9._-]/', '_', $bucketKey)
            . '.json';
        $now = time();
        $cutoff = $now - $windowSeconds;

        $timestamps = [];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $value) {
                    if ((is_int($value) || is_numeric($value)) && (int) $value > $cutoff) {
                        $timestamps[] = (int) $value;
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

    private function flashRateLimit(string $slug, int $retryAfter): void
    {
        set_flash('review_notice', [
            'type' => 'error',
            'message' => sprintf(
                'You are reviewing too quickly. Please try again in %d second%s.',
                $retryAfter,
                $retryAfter === 1 ? '' : 's'
            ),
        ]);
        $this->redirectToGame($slug);
    }

    private function isDuplicateReviewException(PDOException $exception): bool
    {
        $sqlState = (string) ($exception->getCode() ?? '');
        if ($sqlState === '23000' || $sqlState === '23505') {
            return true;
        }

        $errorInfo = $exception->errorInfo;
        return is_array($errorInfo) && (int) ($errorInfo[1] ?? 0) === 1062;
    }

    private function redirectToGame(string $slug): void
    {
        redirect('/games/' . rawurlencode($slug) . '#reviews');
    }
}
