<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class LeaderboardModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Fetch active games for the leaderboard switcher navigation.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveGamesForSelector(): array
    {
        $sql = '
            SELECT
                g.id,
                g.title,
                g.slug,
                g.thumbnail,
                c.name AS category_name,
                COUNT(DISTINCT s.player_id) AS player_count
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            LEFT JOIN scores AS s ON s.game_id = g.id
            WHERE g.is_active = 1
            GROUP BY g.id, g.title, g.slug, g.thumbnail, c.name, g.sort_order
            ORDER BY g.sort_order ASC, g.title ASC
        ';

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Fetch a single active game by slug for the per-game leaderboard.
     *
     * @return array<string, mixed>|null
     */
    public function getActiveGameBySlug(string $slug): ?array
    {
        $sql = '
            SELECT
                g.id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.is_featured,
                c.name AS category_name,
                c.slug AS category_slug
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            WHERE g.slug = :slug
              AND g.is_active = 1
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Count distinct players who have at least one score on an active game.
     */
    public function countGlobalRankedPlayers(): int
    {
        $sql = '
            SELECT COUNT(DISTINCT s.player_id)
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE g.is_active = 1
        ';

        return (int) $this->pdo->query($sql)->fetchColumn();
    }

    /**
     * Fetch factual summary metrics for the global leaderboard.
     *
     * @return array{ranked_players: int, total_runs: int, active_games: int}
     */
    public function getGlobalSummary(): array
    {
        $sql = '
            SELECT
                COUNT(DISTINCT s.player_id) AS ranked_players,
                COUNT(s.id) AS total_runs
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE g.is_active = 1
        ';

        $row = $this->pdo->query($sql)->fetch();
        $row = is_array($row) ? $row : [];

        $activeGames = (int) $this->pdo
            ->query('SELECT COUNT(*) FROM games WHERE is_active = 1')
            ->fetchColumn();

        return [
            'ranked_players' => (int) ($row['ranked_players'] ?? 0),
            'total_runs' => (int) ($row['total_runs'] ?? 0),
            'active_games' => $activeGames,
        ];
    }

    /**
     * Fetch global leaderboard rankings:
     * - Only active games (`games.is_active = 1`)
     * - One best score (`MAX(score)`) per player per active game
     * - Global score = `SUM(best_score)` across active games played
     * - Tie-breaker: `total_best_score DESC, reached_at ASC, p.id ASC`
     *
     * @return array<int, array<string, mixed>>
     */
    public function getGlobalLeaderboard(int $limit = 20, int $offset = 0): array
    {
        $safeLimit = max(1, min(100, $limit));
        $safeOffset = max(0, $offset);

        $sql = '
            SELECT
                p.id AS player_id,
                p.nickname,
                SUM(pb_time.best_score) AS total_best_score,
                MAX(pb_time.achieved_at) AS reached_at,
                COUNT(*) AS games_played,
                SUM(pb_time.play_count) AS total_plays
            FROM (
                SELECT
                    pb.player_id,
                    pb.game_id,
                    pb.best_score,
                    pb.play_count,
                    MIN(s.created_at) AS achieved_at
                FROM (
                    SELECT
                        s1.player_id,
                        s1.game_id,
                        MAX(s1.score) AS best_score,
                        COUNT(*) AS play_count
                    FROM scores AS s1
                    INNER JOIN games AS g ON g.id = s1.game_id
                    WHERE g.is_active = 1
                    GROUP BY s1.player_id, s1.game_id
                ) AS pb
                INNER JOIN scores AS s
                    ON s.player_id = pb.player_id
                    AND s.game_id = pb.game_id
                    AND s.score = pb.best_score
                GROUP BY pb.player_id, pb.game_id, pb.best_score, pb.play_count
            ) AS pb_time
            INNER JOIN players AS p
                ON p.id = pb_time.player_id
            GROUP BY p.id, p.nickname
            ORDER BY total_best_score DESC, reached_at ASC, p.id ASC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $safeOffset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count distinct players with at least one score on a given active game.
     */
    public function countGameRankedPlayers(int $gameId): int
    {
        $sql = '
            SELECT COUNT(DISTINCT s.player_id)
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE s.game_id = :game_id
              AND g.is_active = 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Fetch factual summary metrics for a single active game leaderboard.
     *
     * @return array{ranked_players: int, total_runs: int, top_score: int|null}
     */
    public function getGameSummary(int $gameId): array
    {
        $sql = '
            SELECT
                COUNT(DISTINCT s.player_id) AS ranked_players,
                COUNT(s.id) AS total_runs,
                MAX(s.score) AS top_score
            FROM scores AS s
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE s.game_id = :game_id
              AND g.is_active = 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        $row = is_array($row) ? $row : [];

        return [
            'ranked_players' => (int) ($row['ranked_players'] ?? 0),
            'total_runs' => (int) ($row['total_runs'] ?? 0),
            'top_score' => isset($row['top_score']) ? (int) $row['top_score'] : null,
        ];
    }

    /**
     * Fetch per-game leaderboard rankings for an active game:
     * - One best score (`MAX(score)`) per player
     * - Tie-breaker: `best_score DESC, achieved_at ASC, p.id ASC`
     *
     * @return array<int, array<string, mixed>>
     */
    public function getGameLeaderboard(int $gameId, int $limit = 20, int $offset = 0): array
    {
        $safeLimit = max(1, min(100, $limit));
        $safeOffset = max(0, $offset);

        $sql = '
            SELECT
                p.id AS player_id,
                p.nickname,
                pb.best_score,
                pb.play_count,
                MIN(s.created_at) AS achieved_at
            FROM (
                SELECT
                    s1.player_id,
                    MAX(s1.score) AS best_score,
                    COUNT(*) AS play_count
                FROM scores AS s1
                INNER JOIN games AS g ON g.id = s1.game_id
                WHERE s1.game_id = :game_id_inner
                  AND g.is_active = 1
                GROUP BY s1.player_id
            ) AS pb
            INNER JOIN scores AS s
                ON s.player_id = pb.player_id
                AND s.game_id = :game_id_outer
                AND s.score = pb.best_score
            INNER JOIN players AS p
                ON p.id = pb.player_id
            GROUP BY p.id, p.nickname, pb.best_score, pb.play_count
            ORDER BY pb.best_score DESC, achieved_at ASC, p.id ASC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id_inner', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id_outer', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $safeOffset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
