<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class ReviewModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Fetch the public rating summary for one game.
     *
     * @return array{rating_avg: float|null, rating_count: int}
     */
    public function getSummaryForGame(int $gameId): array
    {
        $sql = '
            SELECT
                COUNT(*) AS rating_count,
                AVG(rating) AS rating_avg
            FROM game_reviews
            WHERE game_id = :game_id
              AND is_visible = 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        $row = is_array($row) ? $row : [];

        return [
            'rating_avg' => isset($row['rating_avg']) && $row['rating_avg'] !== null && $row['rating_avg'] !== false
                ? (float) $row['rating_avg']
                : null,
            'rating_count' => (int) ($row['rating_count'] ?? 0),
        ];
    }

    /**
     * Fetch public rating summaries for multiple games in one query.
     *
     * @param array<int, mixed> $gameIds
     * @return array<int, array{rating_avg: float|null, rating_count: int}>
     */
    public function getSummariesForGames(array $gameIds): array
    {
        $ids = [];
        foreach ($gameIds as $gameId) {
            $id = (int) $gameId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if (empty($ids)) {
            return [];
        }

        $placeholders = [];
        $params = [];
        $index = 0;
        foreach ($ids as $id) {
            $key = ':game_' . $index;
            $placeholders[] = $key;
            $params[$key] = $id;
            $index++;
        }

        $sql = '
            SELECT
                game_id,
                COUNT(*) AS rating_count,
                AVG(rating) AS rating_avg
            FROM game_reviews
            WHERE game_id IN (' . implode(', ', $placeholders) . ')
              AND is_visible = 1
            GROUP BY game_id
        ';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmt->execute();

        $summaries = [];
        foreach ($stmt->fetchAll() as $row) {
            $summaries[(int) $row['game_id']] = [
                'rating_avg' => $row['rating_avg'] !== null && $row['rating_avg'] !== false
                    ? (float) $row['rating_avg']
                    : null,
                'rating_count' => (int) ($row['rating_count'] ?? 0),
            ];
        }

        return $summaries;
    }

    /**
     * Add rating fields to a list of game rows without issuing another query.
     *
     * @param array<int, array<string, mixed>> $games
     * @param array<int, array{rating_avg: float|null, rating_count: int}> $summaries
     * @return array<int, array<string, mixed>>
     */
    public function applySummaries(array $games, array $summaries): array
    {
        foreach ($games as &$game) {
            $gameId = (int) ($game['id'] ?? 0);
            $summary = $summaries[$gameId] ?? null;

            $game['rating_avg'] = $summary !== null ? $summary['rating_avg'] : null;
            $game['rating_count'] = $summary !== null ? (int) $summary['rating_count'] : 0;
        }
        unset($game);

        return $games;
    }

    /**
     * Add rating fields to a list of games using one batch query.
     *
     * @param array<int, array<string, mixed>> $games
     * @return array<int, array<string, mixed>>
     */
    public function decorateGames(array $games): array
    {
        if (empty($games)) {
            return $games;
        }

        $ids = [];
        foreach ($games as $game) {
            $id = (int) ($game['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $this->applySummaries($games, $this->getSummariesForGames($ids));
    }

    public function countVisibleReviewsForGame(int $gameId): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM game_reviews
            WHERE game_id = :game_id
              AND is_visible = 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getVisibleReviewsForGame(int $gameId, int $limit = 10, int $offset = 0): array
    {
        $sql = '
            SELECT
                r.id,
                r.game_id,
                r.player_id,
                r.rating,
                r.review_text,
                r.created_at,
                r.updated_at,
                p.nickname AS player_nickname
            FROM game_reviews AS r
            INNER JOIN players AS p ON p.id = r.player_id
            WHERE r.game_id = :game_id
              AND r.is_visible = 1
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch a player's review for a game, including hidden reviews.
     *
     * @return array<string, mixed>|null
     */
    public function getForPlayerAndGame(int $gameId, int $playerId): ?array
    {
        $sql = '
            SELECT
                id,
                game_id,
                player_id,
                rating,
                review_text,
                is_visible,
                created_at,
                updated_at
            FROM game_reviews
            WHERE game_id = :game_id
              AND player_id = :player_id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Find a review only when it belongs to the given player and game.
     *
     * @return array<string, mixed>|null
     */
    public function findOwnedReview(int $reviewId, int $gameId, int $playerId): ?array
    {
        $sql = '
            SELECT
                id,
                game_id,
                player_id,
                rating,
                review_text,
                is_visible,
                created_at,
                updated_at
            FROM game_reviews
            WHERE id = :id
              AND game_id = :game_id
              AND player_id = :player_id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Create one review and return its inserted ID.
     */
    public function create(int $gameId, int $playerId, int $rating, ?string $reviewText): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            INSERT INTO game_reviews
                (game_id, player_id, rating, review_text, is_visible, created_at, updated_at)
            VALUES
                (:game_id, :player_id, :rating, :review_text, 1, :created_at, :updated_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':rating', max(1, min(5, $rating)), PDO::PARAM_INT);
        if ($reviewText === null || $reviewText === '') {
            $stmt->bindValue(':review_text', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':review_text', $reviewText, PDO::PARAM_STR);
        }
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update a review owned by the given player. Visibility is intentionally
     * left unchanged so a hidden review cannot be restored by its author.
     */
    public function updateOwn(
        int $reviewId,
        int $gameId,
        int $playerId,
        int $rating,
        ?string $reviewText
    ): bool {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            UPDATE game_reviews
            SET rating = :rating,
                review_text = :review_text,
                updated_at = :updated_at
            WHERE id = :id
              AND game_id = :game_id
              AND player_id = :player_id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':rating', max(1, min(5, $rating)), PDO::PARAM_INT);
        if ($reviewText === null || $reviewText === '') {
            $stmt->bindValue(':review_text', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':review_text', $reviewText, PDO::PARAM_STR);
        }
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        return true;
    }

    /**
     * Delete a review only when it belongs to the given player and game.
     */
    public function deleteOwn(int $reviewId, int $gameId, int $playerId): bool
    {
        $sql = '
            DELETE FROM game_reviews
            WHERE id = :id
              AND game_id = :game_id
              AND player_id = :player_id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
