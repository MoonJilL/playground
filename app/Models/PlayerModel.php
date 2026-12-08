<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class PlayerModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Find a player record by SHA-256 hash of their guest token.
     * Never returns `guest_token_hash`.
     *
     * @return array<string, mixed>|null
     */
    public function findByTokenHash(string $tokenHash): ?array
    {
        $sql = '
            SELECT
                id,
                nickname,
                created_at,
                updated_at,
                last_seen_at
            FROM players
            WHERE guest_token_hash = :token_hash
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Create a new guest player record storing only the SHA-256 token hash.
     *
     * @return array<string, mixed>
     */
    public function createGuest(string $nickname, string $tokenHash): array
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            INSERT INTO players (nickname, guest_token_hash, created_at, updated_at, last_seen_at)
            VALUES (:nickname, :token_hash, :created_at, :updated_at, :last_seen_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nickname', $nickname, PDO::PARAM_STR);
        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':last_seen_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        $id = (int) $this->pdo->lastInsertId();

        return [
            'id' => $id,
            'nickname' => $nickname,
            'created_at' => $now,
            'updated_at' => $now,
            'last_seen_at' => $now,
        ];
    }

    /**
     * Update nickname on the same existing player record.
     */
    public function updateNickname(int $playerId, string $nickname): bool
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            UPDATE players
            SET nickname = :nickname,
                updated_at = :updated_at,
                last_seen_at = :last_seen_at
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nickname', $nickname, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':last_seen_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Refresh last_seen_at timestamp for an existing player.
     */
    public function touchLastSeen(int $playerId): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            UPDATE players
            SET last_seen_at = :last_seen_at
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':last_seen_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $playerId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * Fetch factual gameplay statistics for a player profile.
     *
     * @return array{
     *     total_plays: int,
     *     best_score: int|null,
     *     total_best_score: int,
     *     unique_games: int,
     *     best_game: array<string, mixed>|null
     * }
     */
    public function getProfileStats(int $playerId): array
    {
        $summarySql = '
            SELECT
                COUNT(*) AS total_plays,
                MAX(s.score) AS best_score,
                COUNT(DISTINCT s.game_id) AS unique_games
            FROM scores AS s
            WHERE s.player_id = :player_id
        ';

        $summaryStmt = $this->pdo->prepare($summarySql);
        $summaryStmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $summaryStmt->execute();

        $summary = $summaryStmt->fetch();
        $summary = is_array($summary) ? $summary : [];
        $totalPlays = (int) ($summary['total_plays'] ?? 0);

        if ($totalPlays === 0) {
            return [
                'total_plays' => 0,
                'best_score' => null,
                'total_best_score' => 0,
                'unique_games' => 0,
                'best_game' => null,
            ];
        }

        $totalBestSql = '
            SELECT COALESCE(SUM(pb.best_score), 0) AS total_best_score
            FROM (
                SELECT MAX(s.score) AS best_score
                FROM scores AS s
                WHERE s.player_id = :player_id
                GROUP BY s.game_id
            ) AS pb
        ';

        $totalBestStmt = $this->pdo->prepare($totalBestSql);
        $totalBestStmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $totalBestStmt->execute();
        $totalBestScore = (int) $totalBestStmt->fetchColumn();

        $bestGameSql = '
            SELECT
                g.id,
                g.title,
                g.slug,
                g.is_active,
                MAX(s.score) AS best_score,
                MIN(s.created_at) AS first_played_at
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE s.player_id = :player_id
            GROUP BY g.id, g.title, g.slug, g.is_active
            ORDER BY best_score DESC, first_played_at ASC, g.id ASC
            LIMIT 1
        ';

        $bestGameStmt = $this->pdo->prepare($bestGameSql);
        $bestGameStmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $bestGameStmt->execute();
        $bestGameRow = $bestGameStmt->fetch();

        return [
            'total_plays' => $totalPlays,
            'best_score' => isset($summary['best_score']) ? (int) $summary['best_score'] : null,
            'total_best_score' => $totalBestScore,
            'unique_games' => (int) ($summary['unique_games'] ?? 0),
            'best_game' => is_array($bestGameRow) ? [
                'id' => (int) $bestGameRow['id'],
                'title' => (string) $bestGameRow['title'],
                'slug' => (string) $bestGameRow['slug'],
                'is_active' => (int) $bestGameRow['is_active'] === 1,
                'best_score' => (int) $bestGameRow['best_score'],
            ] : null,
        ];
    }

    /**
     * Count total recorded play sessions for a single player.
     */
    public function countPlayerHistory(int $playerId): int
    {
        $sql = 'SELECT COUNT(*) FROM scores WHERE player_id = :player_id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Fetch paginated score history for a single player, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPlayerHistory(int $playerId, int $limit = 12, int $offset = 0): array
    {
        $safeLimit = max(1, min(50, $limit));
        $safeOffset = max(0, $offset);

        $sql = '
            SELECT
                s.id,
                s.score,
                s.duration_seconds,
                s.created_at,
                g.id AS game_id,
                g.title AS game_title,
                g.slug AS game_slug,
                g.thumbnail AS game_thumbnail,
                g.is_active AS game_is_active,
                c.name AS category_name
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            LEFT JOIN categories AS c ON c.id = g.category_id
            WHERE s.player_id = :player_id
            ORDER BY s.created_at DESC, s.id DESC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $safeOffset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
