<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AdminModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function countAdmins(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveByUsername(string $username): ?array
    {
        $sql = '
            SELECT id, username, password_hash, display_name, is_active
            FROM admins
            WHERE username = :username
              AND is_active = 1
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function createFirstAdmin(string $username, string $displayName, string $passwordHash): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            INSERT INTO admins (username, password_hash, display_name, is_active, created_at, updated_at)
            VALUES (:username, :password_hash, :display_name, 1, :created_at, :updated_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
        $stmt->bindValue(':display_name', $displayName, PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function createSession(int $adminId, string $sessionTokenHash, string $expiresAt): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // Clean expired sessions opportunistically.
        $cleanStmt = $this->pdo->prepare('DELETE FROM admin_sessions WHERE expires_at <= :now');
        $cleanStmt->bindValue(':now', $now, PDO::PARAM_STR);
        $cleanStmt->execute();

        $sql = '
            INSERT INTO admin_sessions (admin_id, session_token_hash, expires_at, created_at, last_used_at)
            VALUES (:admin_id, :token_hash, :expires_at, :created_at, :last_used_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':admin_id', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':token_hash', $sessionTokenHash, PDO::PARAM_STR);
        $stmt->bindValue(':expires_at', $expiresAt, PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':last_used_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        $loginStmt = $this->pdo->prepare('UPDATE admins SET last_login_at = :now, updated_at = :upd WHERE id = :id');
        $loginStmt->bindValue(':now', $now, PDO::PARAM_STR);
        $loginStmt->bindValue(':upd', $now, PDO::PARAM_STR);
        $loginStmt->bindValue(':id', $adminId, PDO::PARAM_INT);
        $loginStmt->execute();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveSessionByTokenHash(string $tokenHash): ?array
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            SELECT
                s.id AS session_id,
                s.admin_id,
                s.expires_at,
                a.username,
                a.display_name,
                a.is_active
            FROM admin_sessions AS s
            INNER JOIN admins AS a ON a.id = s.admin_id
            WHERE s.session_token_hash = :token_hash
              AND s.expires_at > :now
              AND a.is_active = 1
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $stmt->bindValue(':now', $now, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function touchSession(int $sessionId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('UPDATE admin_sessions SET last_used_at = :now WHERE id = :id');
        $stmt->bindValue(':now', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $sessionId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function deleteSessionByTokenHash(string $tokenHash): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM admin_sessions WHERE session_token_hash = :token_hash');
        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Record an append-only audit log entry.
     *
     * @param array<string, mixed>|null $metadata
     */
    public function logAudit(
        int $adminId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        ?array $metadata = null
    ): void {
        $now = gmdate('Y-m-d H:i:s');
        $encoded = $metadata !== null
            ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        $sql = '
            INSERT INTO admin_audit_logs (admin_id, action, entity_type, entity_id, description, metadata_json, created_at)
            VALUES (:admin_id, :action, :entity_type, :entity_id, :description, :metadata_json, :created_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':admin_id', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':action', substr($action, 0, 64), PDO::PARAM_STR);
        $stmt->bindValue(':entity_type', substr($entityType, 0, 40), PDO::PARAM_STR);
        if ($entityId === null) {
            $stmt->bindValue(':entity_id', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':description', substr($description, 0, 255), PDO::PARAM_STR);
        if ($encoded === null || $encoded === false) {
            $stmt->bindValue(':metadata_json', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':metadata_json', $encoded, PDO::PARAM_STR);
        }
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->execute();
    }

    /**
     * Fetch factual dashboard metrics and recent activity.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $activeGames = (int) $this->pdo->query('SELECT COUNT(*) FROM games WHERE is_active = 1')->fetchColumn();
        $totalGames = (int) $this->pdo->query('SELECT COUNT(*) FROM games')->fetchColumn();
        $totalCategories = (int) $this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
        $totalPlayers = (int) $this->pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();

        $scoreRow = $this->pdo
            ->query('SELECT COUNT(*) AS total_plays, COALESCE(SUM(score), 0) AS total_score_sum FROM scores')
            ->fetch();
        $scoreRow = is_array($scoreRow) ? $scoreRow : [];

        $popularGamesSql = '
            SELECT
                g.id,
                g.title,
                g.slug,
                g.is_active,
                c.name AS category_name,
                COUNT(s.id) AS play_count,
                MAX(s.score) AS high_score
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            LEFT JOIN scores AS s ON s.game_id = g.id
            GROUP BY g.id, g.title, g.slug, g.is_active, c.name, g.sort_order
            ORDER BY play_count DESC, g.is_active DESC, g.sort_order ASC, g.title ASC
            LIMIT 5
        ';
        $popularGames = $this->pdo->query($popularGamesSql)->fetchAll();

        $recentScoresSql = '
            SELECT
                s.id,
                s.score,
                s.duration_seconds,
                s.created_at,
                p.id AS player_id,
                p.nickname,
                g.title AS game_title
            FROM scores AS s
            INNER JOIN players AS p ON p.id = s.player_id
            INNER JOIN games AS g ON g.id = s.game_id
            ORDER BY s.created_at DESC, s.id DESC
            LIMIT 6
        ';
        $recentScores = $this->pdo->query($recentScoresSql)->fetchAll();

        $recentAuditLogs = $this->getRecentAuditLogs(8);

        return [
            'stats' => [
                'active_games' => $activeGames,
                'total_games' => $totalGames,
                'total_categories' => $totalCategories,
                'total_players' => $totalPlayers,
                'total_plays' => (int) ($scoreRow['total_plays'] ?? 0),
                'total_score_sum' => (int) ($scoreRow['total_score_sum'] ?? 0),
            ],
            'popular_games' => $popularGames,
            'recent_scores' => $recentScores,
            'recent_audit_logs' => $recentAuditLogs,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentAuditLogs(int $limit = 15, ?string $entityType = null): array
    {
        $whereSql = $entityType !== null && $entityType !== '' ? 'WHERE l.entity_type = :entity_type' : '';

        $sql = "
            SELECT
                l.id,
                l.admin_id,
                l.action,
                l.entity_type,
                l.entity_id,
                l.description,
                l.metadata_json,
                l.created_at,
                a.display_name AS admin_name,
                a.username AS admin_username
            FROM admin_audit_logs AS l
            INNER JOIN admins AS a ON a.id = l.admin_id
            {$whereSql}
            ORDER BY l.created_at DESC, l.id DESC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        if ($entityType !== null && $entityType !== '') {
            $stmt->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
