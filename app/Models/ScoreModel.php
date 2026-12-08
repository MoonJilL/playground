<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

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
}
