<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

class AdminScoreModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function countScores(?int $gameId = null, string $nickname = ''): int
    {
        $conditions = [];
        $params = [];

        if ($gameId !== null && $gameId > 0) {
            $conditions[] = 's.game_id = :game_id';
            $params[':game_id'] = [$gameId, PDO::PARAM_INT];
        }

        if ($nickname !== '') {
            $escaped = strtr($nickname, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
            $conditions[] = 'p.nickname LIKE :nickname';
            $params[':nickname'] = ['%' . $escaped . '%', PDO::PARAM_STR];
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = "
            SELECT COUNT(*)
            FROM scores AS s
            INNER JOIN players AS p ON p.id = s.player_id
            {$whereSql}
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listScores(?int $gameId = null, string $nickname = '', int $limit = 25, int $offset = 0): array
    {
        $conditions = [];
        $params = [];

        if ($gameId !== null && $gameId > 0) {
            $conditions[] = 's.game_id = :game_id';
            $params[':game_id'] = [$gameId, PDO::PARAM_INT];
        }

        if ($nickname !== '') {
            $escaped = strtr($nickname, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
            $conditions[] = 'p.nickname LIKE :nickname';
            $params[':nickname'] = ['%' . $escaped . '%', PDO::PARAM_STR];
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = "
            SELECT
                s.id,
                s.player_id,
                s.game_id,
                s.score,
                s.duration_seconds,
                s.created_at,
                p.nickname AS player_nickname,
                g.title AS game_title,
                g.slug AS game_slug,
                g.is_active AS game_is_active
            FROM scores AS s
            INNER JOIN players AS p ON p.id = s.player_id
            INNER JOIN games AS g ON g.id = s.game_id
            {$whereSql}
            ORDER BY s.created_at DESC, s.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }
        $stmt->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $scoreId): ?array
    {
        $sql = '
            SELECT
                s.id,
                s.player_id,
                s.game_id,
                s.score,
                s.duration_seconds,
                s.created_at,
                p.nickname AS player_nickname,
                g.title AS game_title,
                g.slug AS game_slug,
                g.is_active AS game_is_active
            FROM scores AS s
            INNER JOIN players AS p ON p.id = s.player_id
            INNER JOIN games AS g ON g.id = s.game_id
            WHERE s.id = :id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $scoreId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Moderate a score inside a transaction and always write an audit log entry.
     */
    public function moderateScore(int $scoreId, int $newScore, int $adminId, string $reason): bool
    {
        $this->pdo->beginTransaction();

        try {
            $existing = $this->findById($scoreId);
            if ($existing === null) {
                $this->pdo->rollBack();
                return false;
            }

            $oldScore = (int) $existing['score'];
            $stmt = $this->pdo->prepare('UPDATE scores SET score = :score WHERE id = :id');
            $stmt->bindValue(':score', max(0, $newScore), PDO::PARAM_INT);
            $stmt->bindValue(':id', $scoreId, PDO::PARAM_INT);
            $stmt->execute();

            $audit = new AdminModel($this->pdo);
            $audit->logAudit(
                $adminId,
                'score.moderate',
                'score',
                $scoreId,
                sprintf(
                    'Moderated score #%d (%s on %s): %d -> %d',
                    $scoreId,
                    (string) $existing['player_nickname'],
                    (string) $existing['game_title'],
                    $oldScore,
                    $newScore
                ),
                [
                    'player_id' => (int) $existing['player_id'],
                    'player_nickname' => (string) $existing['player_nickname'],
                    'game_id' => (int) $existing['game_id'],
                    'game_title' => (string) $existing['game_title'],
                    'old_score' => $oldScore,
                    'new_score' => $newScore,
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
     * Delete an invalid score inside a transaction and always write an audit log entry.
     */
    public function deleteScore(int $scoreId, int $adminId, string $reason): bool
    {
        $this->pdo->beginTransaction();

        try {
            $existing = $this->findById($scoreId);
            if ($existing === null) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare('DELETE FROM scores WHERE id = :id');
            $stmt->bindValue(':id', $scoreId, PDO::PARAM_INT);
            $stmt->execute();

            $audit = new AdminModel($this->pdo);
            $audit->logAudit(
                $adminId,
                'score.delete',
                'score',
                $scoreId,
                sprintf(
                    'Deleted score #%d (%s on %s, score %d)',
                    $scoreId,
                    (string) $existing['player_nickname'],
                    (string) $existing['game_title'],
                    (int) $existing['score']
                ),
                [
                    'player_id' => (int) $existing['player_id'],
                    'player_nickname' => (string) $existing['player_nickname'],
                    'game_id' => (int) $existing['game_id'],
                    'game_title' => (string) $existing['game_title'],
                    'deleted_score' => (int) $existing['score'],
                    'duration_seconds' => (int) $existing['duration_seconds'],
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
}
