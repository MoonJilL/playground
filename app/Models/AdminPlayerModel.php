<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AdminPlayerModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function countPlayers(string $search = ''): int
    {
        if ($search === '') {
            return (int) $this->pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
        }

        $escaped = strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM players WHERE nickname LIKE :search');
        $stmt->bindValue(':search', '%' . $escaped . '%', PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Never returns `guest_token_hash`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPlayers(string $search = '', int $limit = 20, int $offset = 0): array
    {
        $whereSql = '';
        if ($search !== '') {
            $whereSql = 'WHERE p.nickname LIKE :search';
        }

        $sql = "
            SELECT
                p.id,
                p.nickname,
                p.created_at,
                p.updated_at,
                p.last_seen_at,
                COUNT(s.id) AS total_plays,
                MAX(s.score) AS best_score,
                COUNT(DISTINCT s.game_id) AS unique_games
            FROM players AS p
            LEFT JOIN scores AS s ON s.player_id = p.id
            {$whereSql}
            GROUP BY p.id, p.nickname, p.created_at, p.updated_at, p.last_seen_at
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        if ($search !== '') {
            $escaped = strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
            $stmt->bindValue(':search', '%' . $escaped . '%', PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Never returns `guest_token_hash`.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $playerId): ?array
    {
        $sql = '
            SELECT
                p.id,
                p.nickname,
                p.created_at,
                p.updated_at,
                p.last_seen_at
            FROM players AS p
            WHERE p.id = :id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array{total_plays: int, best_score: int|null, total_best_score: int, unique_games: int}
     */
    public function getPlayerStats(int $playerId): array
    {
        $summaryStmt = $this->pdo->prepare('
            SELECT
                COUNT(*) AS total_plays,
                MAX(score) AS best_score,
                COUNT(DISTINCT game_id) AS unique_games
            FROM scores
            WHERE player_id = :player_id
        ');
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
            ];
        }

        $bestSumStmt = $this->pdo->prepare('
            SELECT COALESCE(SUM(pb.best_score), 0)
            FROM (
                SELECT MAX(score) AS best_score
                FROM scores
                WHERE player_id = :player_id
                GROUP BY game_id
            ) AS pb
        ');
        $bestSumStmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $bestSumStmt->execute();

        return [
            'total_plays' => $totalPlays,
            'best_score' => isset($summary['best_score']) ? (int) $summary['best_score'] : null,
            'total_best_score' => (int) $bestSumStmt->fetchColumn(),
            'unique_games' => (int) ($summary['unique_games'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPlayerScores(int $playerId, int $limit = 40): array
    {
        $sql = '
            SELECT
                s.id,
                s.score,
                s.duration_seconds,
                s.created_at,
                g.id AS game_id,
                g.title AS game_title,
                g.slug AS game_slug,
                g.is_active AS game_is_active
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE s.player_id = :player_id
            ORDER BY s.created_at DESC, s.id DESC
            LIMIT :limit
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
