<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AdminGameModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listGames(string $search = '', ?int $categoryId = null): array
    {
        $conditions = [];
        $params = [];

        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'g.category_id = :category_id';
            $params[':category_id'] = [$categoryId, PDO::PARAM_INT];
        }

        if ($search !== '') {
            $escaped = strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
            $conditions[] = '(g.title LIKE :search_title OR g.slug LIKE :search_slug)';
            $params[':search_title'] = ['%' . $escaped . '%', PDO::PARAM_STR];
            $params[':search_slug'] = ['%' . $escaped . '%', PDO::PARAM_STR];
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = "
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.game_path,
                g.is_active,
                g.is_featured,
                g.sort_order,
                g.created_at,
                g.updated_at,
                c.name AS category_name,
                COUNT(s.id) AS score_count
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            LEFT JOIN scores AS s ON s.game_id = g.id
            {$whereSql}
            GROUP BY
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.game_path,
                g.is_active,
                g.is_featured,
                g.sort_order,
                g.created_at,
                g.updated_at,
                c.name
            ORDER BY g.sort_order ASC, g.id ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                g.*,
                c.name AS category_name
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            WHERE g.id = :id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        if ($excludeId !== null && $excludeId > 0) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM games WHERE slug = :slug AND id <> :id LIMIT 1');
            $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue(':id', $excludeId, PDO::PARAM_INT);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM games WHERE slug = :slug LIMIT 1');
            $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            INSERT INTO games (
                category_id, title, slug, description, instructions, controls,
                thumbnail, game_path, is_active, is_featured, sort_order, created_at, updated_at
            ) VALUES (
                :category_id, :title, :slug, :description, :instructions, :controls,
                :thumbnail, :game_path, :is_active, :is_featured, :sort_order, :created_at, :updated_at
            )
        ';

        $stmt = $this->pdo->prepare($sql);
        $this->bindGameFields($stmt, $data);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            UPDATE games
            SET category_id = :category_id,
                title = :title,
                slug = :slug,
                description = :description,
                instructions = :instructions,
                controls = :controls,
                thumbnail = :thumbnail,
                game_path = :game_path,
                is_active = :is_active,
                is_featured = :is_featured,
                sort_order = :sort_order,
                updated_at = :updated_at
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $this->bindGameFields($stmt, $data);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() >= 0;
    }

    public function setFlag(int $id, string $column, int $value): bool
    {
        $allowed = ['is_active', 'is_featured'];
        if (!in_array($column, $allowed, true)) {
            return false;
        }

        $now = gmdate('Y-m-d H:i:s');
        $sql = "UPDATE games SET {$column} = :val, updated_at = :updated_at WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':val', $value ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function countScores(int $gameId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM scores WHERE game_id = :game_id');
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM games WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * @param \PDOStatement $stmt
     * @param array<string, mixed> $data
     */
    private function bindGameFields($stmt, array $data): void
    {
        $catId = $data['category_id'] ?? null;
        if ($catId === null || (int) $catId <= 0) {
            $stmt->bindValue(':category_id', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':category_id', (int) $catId, PDO::PARAM_INT);
        }

        $stmt->bindValue(':title', (string) $data['title'], PDO::PARAM_STR);
        $stmt->bindValue(':slug', (string) $data['slug'], PDO::PARAM_STR);
        $stmt->bindValue(':description', (string) $data['description'], PDO::PARAM_STR);
        $stmt->bindValue(':instructions', (string) $data['instructions'], PDO::PARAM_STR);
        $stmt->bindValue(':controls', (string) $data['controls'], PDO::PARAM_STR);

        $thumb = $data['thumbnail'] ?? null;
        if ($thumb === null || $thumb === '') {
            $stmt->bindValue(':thumbnail', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':thumbnail', (string) $thumb, PDO::PARAM_STR);
        }

        $stmt->bindValue(':game_path', (string) $data['game_path'], PDO::PARAM_STR);
        $stmt->bindValue(':is_active', !empty($data['is_active']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':is_featured', !empty($data['is_featured']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':sort_order', max(0, (int) ($data['sort_order'] ?? 0)), PDO::PARAM_INT);
    }
}
