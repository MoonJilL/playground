<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOStatement;
use Throwable;

class AdminReviewModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function countReviews(?int $gameId = null, string $status = 'all', string $search = ''): int
    {
        [$whereSql, $params] = $this->buildFilters($gameId, $status, $search);

        $sql = "
            SELECT COUNT(*)
            FROM game_reviews AS r
            INNER JOIN players AS p ON p.id = r.player_id
            {$whereSql}
        ";

        $stmt = $this->pdo->prepare($sql);
        $this->bindFilters($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listReviews(
        ?int $gameId = null,
        string $status = 'all',
        string $search = '',
        int $limit = 25,
        int $offset = 0
    ): array {
        [$whereSql, $params] = $this->buildFilters($gameId, $status, $search);

        $sql = "
            SELECT
                r.id,
                r.game_id,
                r.player_id,
                r.rating,
                r.review_text,
                r.is_visible,
                r.created_at,
                r.updated_at,
                p.nickname AS player_nickname,
                g.title AS game_title,
                g.slug AS game_slug,
                g.is_active AS game_is_active
            FROM game_reviews AS r
            INNER JOIN players AS p ON p.id = r.player_id
            INNER JOIN games AS g ON g.id = r.game_id
            {$whereSql}
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        $this->bindFilters($stmt, $params);
        $stmt->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $reviewId): ?array
    {
        $sql = '
            SELECT
                r.id,
                r.game_id,
                r.player_id,
                r.rating,
                r.review_text,
                r.is_visible,
                r.created_at,
                r.updated_at,
                p.nickname AS player_nickname,
                g.title AS game_title,
                g.slug AS game_slug,
                g.is_active AS game_is_active
            FROM game_reviews AS r
            INNER JOIN players AS p ON p.id = r.player_id
            INNER JOIN games AS g ON g.id = r.game_id
            WHERE r.id = :id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Hide a review and record the moderation action in the same transaction.
     */
    public function hide(int $reviewId, int $adminId, string $reason): bool
    {
        return $this->setVisibility($reviewId, $adminId, 0, $reason);
    }

    /**
     * Restore a review and record the moderation action in the same transaction.
     */
    public function restore(int $reviewId, int $adminId, string $reason): bool
    {
        return $this->setVisibility($reviewId, $adminId, 1, $reason);
    }

    /**
     * Delete a review and always write an audit log entry.
     */
    public function delete(int $reviewId, int $adminId, string $reason): bool
    {
        $this->pdo->beginTransaction();

        try {
            $existing = $this->findById($reviewId);
            if ($existing === null) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare('DELETE FROM game_reviews WHERE id = :id');
            $stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
            $stmt->execute();

            $audit = new AdminModel($this->pdo);
            $audit->logAudit(
                $adminId,
                'review.delete',
                'review',
                $reviewId,
                sprintf(
                    'Deleted review #%d by %s on %s (%d stars)',
                    $reviewId,
                    (string) $existing['player_nickname'],
                    (string) $existing['game_title'],
                    (int) $existing['rating']
                ),
                [
                    'review_id' => $reviewId,
                    'game_id' => (int) $existing['game_id'],
                    'game_title' => (string) $existing['game_title'],
                    'player_id' => (int) $existing['player_id'],
                    'player_nickname' => (string) $existing['player_nickname'],
                    'rating' => (int) $existing['rating'],
                    'review_text' => (string) ($existing['review_text'] ?? ''),
                    'is_visible' => (int) $existing['is_visible'],
                    'original_created_at' => (string) $existing['created_at'],
                    'reason' => $reason,
                ]
            );

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{0: string, 1: array<string, array{0: mixed, 1: int}>}
     */
    private function buildFilters(?int $gameId, string $status, string $search): array
    {
        $conditions = [];
        $params = [];

        if ($gameId !== null && $gameId > 0) {
            $conditions[] = 'r.game_id = :game_id';
            $params[':game_id'] = [$gameId, PDO::PARAM_INT];
        }

        if ($status === 'visible') {
            $conditions[] = 'r.is_visible = 1';
        } elseif ($status === 'hidden') {
            $conditions[] = 'r.is_visible = 0';
        }

        if ($search !== '') {
            $escaped = strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
            $conditions[] = '(p.nickname LIKE :search_nickname OR r.review_text LIKE :search_text)';
            $params[':search_nickname'] = ['%' . $escaped . '%', PDO::PARAM_STR];
            $params[':search_text'] = ['%' . $escaped . '%', PDO::PARAM_STR];
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return [$whereSql, $params];
    }

    /**
     * @param array<string, array{0: mixed, 1: int}> $params
     */
    private function bindFilters(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => [$value, $type]) {
            $stmt->bindValue($key, $value, $type);
        }
    }

    private function setVisibility(int $reviewId, int $adminId, int $visible, string $reason): bool
    {
        $this->pdo->beginTransaction();

        try {
            $existing = $this->findById($reviewId);
            if ($existing === null) {
                $this->pdo->rollBack();
                return false;
            }

            $sql = '
                UPDATE game_reviews
                SET is_visible = :is_visible,
                    updated_at = updated_at
                WHERE id = :id
            ';

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':is_visible', $visible ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':id', $reviewId, PDO::PARAM_INT);
            $stmt->execute();

            $action = $visible ? 'review.restore' : 'review.hide';
            $verb = $visible ? 'Restored' : 'Hid';

            $audit = new AdminModel($this->pdo);
            $audit->logAudit(
                $adminId,
                $action,
                'review',
                $reviewId,
                sprintf(
                    '%s review #%d by %s on %s (%d stars)',
                    $verb,
                    $reviewId,
                    (string) $existing['player_nickname'],
                    (string) $existing['game_title'],
                    (int) $existing['rating']
                ),
                [
                    'review_id' => $reviewId,
                    'game_id' => (int) $existing['game_id'],
                    'game_title' => (string) $existing['game_title'],
                    'player_id' => (int) $existing['player_id'],
                    'player_nickname' => (string) $existing['player_nickname'],
                    'rating' => (int) $existing['rating'],
                    'old_visibility' => (int) $existing['is_visible'],
                    'new_visibility' => $visible ? 1 : 0,
                    'reason' => $reason,
                ]
            );

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
