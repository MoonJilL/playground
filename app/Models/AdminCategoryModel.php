<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AdminCategoryModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(): array
    {
        $sql = '
            SELECT
                c.id,
                c.name,
                c.slug,
                c.description,
                c.created_at,
                c.updated_at,
                COUNT(g.id) AS total_games,
                SUM(CASE WHEN g.is_active = 1 THEN 1 ELSE 0 END) AS active_games
            FROM categories AS c
            LEFT JOIN games AS g ON g.category_id = c.id
            GROUP BY c.id, c.name, c.slug, c.description, c.created_at, c.updated_at
            ORDER BY c.id ASC
        ';

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        if ($excludeId !== null && $excludeId > 0) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE slug = :slug AND id <> :id LIMIT 1');
            $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue(':id', $excludeId, PDO::PARAM_INT);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE slug = :slug LIMIT 1');
            $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $name, string $slug, ?string $description): int
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            INSERT INTO categories (name, slug, description, created_at, updated_at)
            VALUES (:name, :slug, :description, :created_at, :updated_at)
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        if ($description === null || $description === '') {
            $stmt->bindValue(':description', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        }
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $slug, ?string $description): bool
    {
        $now = gmdate('Y-m-d H:i:s');

        $sql = '
            UPDATE categories
            SET name = :name,
                slug = :slug,
                description = :description,
                updated_at = :updated_at
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        if ($description === null || $description === '') {
            $stmt->bindValue(':description', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        }
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() >= 0;
    }

    public function countGames(int $categoryId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM games WHERE category_id = :category_id');
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
