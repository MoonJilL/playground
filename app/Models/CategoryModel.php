<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class CategoryModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Fetch all categories with active game counts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithActiveGameCount(): array
    {
        $sql = '
            SELECT
                c.id,
                c.name,
                c.slug,
                c.description,
                COUNT(g.id) AS game_count
            FROM categories AS c
            LEFT JOIN games AS g
                ON g.category_id = c.id
                AND g.is_active = 1
            GROUP BY c.id, c.name, c.slug, c.description
            ORDER BY c.id ASC
        ';

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Fetch a single category by slug along with its active game count.
     *
     * @return array<string, mixed>|null
     */
    public function getBySlugWithActiveGameCount(string $slug): ?array
    {
        $sql = '
            SELECT
                c.id,
                c.name,
                c.slug,
                c.description,
                COUNT(g.id) AS game_count
            FROM categories AS c
            LEFT JOIN games AS g
                ON g.category_id = c.id
                AND g.is_active = 1
            WHERE c.slug = :slug
            GROUP BY c.id, c.name, c.slug, c.description
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }
}
