<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;
use Throwable;

class ScoreModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Fetch a player's highest recorded score for a given game, or null if none exists.
     */
    public function getPlayerBestScore(int $playerId, int $gameId): ?int
    {
        $sql = '
            SELECT MAX(score)
            FROM scores
            WHERE player_id = :player_id
              AND game_id = :game_id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        $value = $stmt->fetchColumn();

        return ($value === false || $value === null) ? null : (int) $value;
    }

    /**
     * Record a validated score run in UTC and return its inserted ID.
     */
    public function insertScore(int $playerId, int $gameId, int $score, int $durationSeconds): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            INSERT INTO scores (player_id, game_id, score, duration_seconds, created_at)
            VALUES (:player_id, :game_id, :score, :duration_seconds, :created_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':score', max(0, $score), PDO::PARAM_INT);
        $stmt->bindValue(':duration_seconds', max(0, $durationSeconds), PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Fetch a committed score submission by its one-time play nonce.
     *
     * @return array<string, mixed>|null
     */
    public function findScoreSubmission(string $playNonce): ?array
    {
        $sql = '
            SELECT
                id,
                play_nonce,
                payload_hash,
                player_id,
                game_id,
                score_id,
                response_json,
                created_at
            FROM score_submissions
            WHERE play_nonce = :play_nonce
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':play_nonce', $playNonce, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Match a committed submission against the exact retry payload.
     *
     * @param array<string, mixed> $submission
     * @return array{status: string, response: array<string, mixed>|null}
     */
    public function resultFromCompletedSubmission(
        array $submission,
        string $payloadHash,
        int $playerId,
        int $gameId
    ): array {
        if ((int) ($submission['player_id'] ?? 0) !== $playerId) {
            return ['status' => 'forbidden', 'response' => null];
        }
        if ((int) ($submission['game_id'] ?? 0) !== $gameId) {
            return ['status' => 'conflict', 'response' => null];
        }
        if (!hash_equals((string) ($submission['payload_hash'] ?? ''), $payloadHash)) {
            return ['status' => 'conflict', 'response' => null];
        }

        $storedPayload = (string) ($submission['response_json'] ?? '');
        $response = json_decode($storedPayload, true);
        if (!is_array($response)) {
            throw new \RuntimeException('Stored score submission response could not be read.');
        }

        return ['status' => 'replayed', 'response' => $response];
    }

    /**
     * Insert a score and its permanent idempotency record in one transaction.
     *
     * The UNIQUE play_nonce key is the concurrency guard. Two requests with
     * the same nonce can both reach this method; only one can commit. The
     * loser rolls back its score insert and, when possible, returns the
     * already-committed result. Failed transactions leave no reservation.
     *
     * @return array{status: string, response: array<string, mixed>|null}
     */
    public function insertScoreOnce(
        int $playerId,
        int $gameId,
        int $score,
        int $durationSeconds,
        string $playNonce,
        string $payloadHash
    ): array {
        $this->pdo->beginTransaction();

        try {
            $previousBest = $this->getPlayerBestScore($playerId, $gameId);
            $now = gmdate('Y-m-d H:i:s');

            $scoreSql = '
                INSERT INTO scores (player_id, game_id, score, duration_seconds, created_at)
                VALUES (:player_id, :game_id, :score, :duration_seconds, :created_at)
            ';
            $scoreStmt = $this->pdo->prepare($scoreSql);
            $scoreStmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
            $scoreStmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
            $scoreStmt->bindValue(':score', max(0, $score), PDO::PARAM_INT);
            $scoreStmt->bindValue(':duration_seconds', max(0, $durationSeconds), PDO::PARAM_INT);
            $scoreStmt->bindValue(':created_at', $now, PDO::PARAM_STR);
            $scoreStmt->execute();

            $scoreId = (int) $this->pdo->lastInsertId();
            $isNewBest = $previousBest === null || $score > $previousBest;
            $personalBest = $previousBest === null ? $score : max($previousBest, $score);

            $response = [
                'ok' => true,
                'score_id' => $scoreId,
                'score' => $score,
                'duration_seconds' => $durationSeconds,
                'is_new_best' => $isNewBest,
                'personal_best' => $personalBest,
            ];

            $responseJson = json_encode(
                $response,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $submissionSql = '
                INSERT INTO score_submissions
                    (play_nonce, payload_hash, player_id, game_id, score_id, response_json, created_at)
                VALUES
                    (:play_nonce, :payload_hash, :player_id, :game_id, :score_id, :response_json, :created_at)
            ';
            $submissionStmt = $this->pdo->prepare($submissionSql);
            $submissionStmt->bindValue(':play_nonce', $playNonce, PDO::PARAM_STR);
            $submissionStmt->bindValue(':payload_hash', $payloadHash, PDO::PARAM_STR);
            $submissionStmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
            $submissionStmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
            $submissionStmt->bindValue(':score_id', $scoreId, PDO::PARAM_INT);
            $submissionStmt->bindValue(':response_json', $responseJson, PDO::PARAM_STR);
            $submissionStmt->bindValue(':created_at', $now, PDO::PARAM_STR);
            $submissionStmt->execute();

            $this->pdo->commit();
            return ['status' => 'created', 'response' => $response];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($e instanceof PDOException && $this->isDuplicateKeyException($e)) {
                $existing = $this->findScoreSubmission($playNonce);
                if ($existing !== null) {
                    return $this->resultFromCompletedSubmission($existing, $payloadHash, $playerId, $gameId);
                }
            }

            throw $e;
        }
    }

    private function isDuplicateKeyException(PDOException $exception): bool
    {
        $errorInfo = $exception->errorInfo;
        return is_array($errorInfo) && (int) ($errorInfo[1] ?? 0) === 1062;
    }
}
