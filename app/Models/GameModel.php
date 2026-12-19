<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class GameModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Fetch active featured games ordered by sort_order.
     *
     * Preferred slugs (e.g. ['bomb-party', 'dungeon-escape']) are pinned to the
     * top in the given order before the regular sort_order ordering.
     *
     * @param array<string> $preferredSlugs Slugs to pin first, in order.
     * @return array<int, array<string, mixed>>
     */
    public function getActiveFeatured(int $limit = 2, array $preferredSlugs = []): array
    {
        $preferredSlugs = array_values(array_filter($preferredSlugs, static fn (string $s): bool => $s !== ''));

        // Build CASE expression: preferred slugs get priority 0,1,2... in order,
        // all other featured games get priority N (after the preferred ones).
        $whenClauses = [];
        $priority = 0;
        foreach ($preferredSlugs as $slug) {
            $whenClauses[] = 'WHEN ? THEN ' . $priority++;
        }
        $caseSql = $whenClauses !== []
            ? 'CASE g.slug ' . implode(' ', $whenClauses) . ' ELSE ' . $priority . ' END'
            : '1';

        $sql = '
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.instructions,
                g.controls,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                c.name AS category_name,
                c.slug AS category_slug
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            WHERE g.is_active = 1
              AND g.is_featured = 1
            ORDER BY ' . $caseSql . ', g.sort_order ASC, g.title ASC
            LIMIT ?
        ';

        $stmt = $this->pdo->prepare($sql);
        $bindIndex = 1;
        foreach ($preferredSlugs as $slug) {
            $stmt->bindValue($bindIndex++, $slug, PDO::PARAM_STR);
        }
        $stmt->bindValue($bindIndex, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch active games ordered by recorded play count then sort_order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPopularGames(int $limit = 4, bool $excludeFeatured = false): array
    {
        $featuredClause = $excludeFeatured ? 'AND g.is_featured = 0' : '';

        $sql = "
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                c.name AS category_name,
                c.slug AS category_slug,
                COUNT(s.id) AS play_count
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            LEFT JOIN scores AS s ON s.game_id = g.id
            WHERE g.is_active = 1
              {$featuredClause}
            GROUP BY
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                c.name,
                c.slug
            ORDER BY play_count DESC, g.sort_order ASC, g.title ASC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count all active games.
     */
    public function countActiveGames(): int
    {
        return (int) $this->pdo
            ->query('SELECT COUNT(*) FROM games WHERE is_active = 1')
            ->fetchColumn();
    }

    /**
     * Fetch active games for the catalog with optional category filter,
     * title search, and whitelisted sorting.
     *
     * Popularity falls back deterministically to sort_order and title when
     * no score history exists yet in `scores`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogGames(?string $categorySlug = null, string $sort = 'popular', string $search = ''): array
    {
        $conditions = ['g.is_active = 1'];
        $params = [];

        if ($categorySlug !== null && $categorySlug !== '') {
            $conditions[] = 'c.slug = :category_slug';
            $params[':category_slug'] = $categorySlug;
        }

        if ($search !== '') {
            $escapedSearch = strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
            $conditions[] = 'g.title LIKE :search';
            $params[':search'] = '%' . $escapedSearch . '%';
        }

        $whereSql = implode(' AND ', $conditions);

        switch ($sort) {
            case 'newest':
                $orderSql = 'g.created_at DESC, g.id DESC';
                break;
            case 'alpha':
                $orderSql = 'g.title ASC, g.id ASC';
                break;
            case 'popular':
            default:
                $orderSql = 'play_count DESC, g.sort_order ASC, g.title ASC';
                break;
        }

        $sql = "
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                g.created_at,
                c.name AS category_name,
                c.slug AS category_slug,
                COUNT(s.id) AS play_count
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            LEFT JOIN scores AS s ON s.game_id = g.id
            WHERE {$whereSql}
            GROUP BY
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                g.created_at,
                c.name,
                c.slug
            ORDER BY {$orderSql}
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch a single active game by its slug for the public detail page.
     *
     * @return array<string, mixed>|null
     */
    public function getActiveGameBySlug(string $slug): ?array
    {
        $sql = '
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.instructions,
                g.controls,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                g.created_at,
                g.updated_at,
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

        $game = $stmt->fetch();

        return $game === false ? null : $game;
    }

    /**
     * Fetch a game by slug without requiring the public active flag.
     *
     * This is only for an explicitly authorized controlled-test page. Public
     * catalog and detail consumers must continue using getActiveGameBySlug().
     *
     * @return array<string, mixed>|null
     */
    public function getGameBySlugIncludingInactive(string $slug): ?array
    {
        $sql = '
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.instructions,
                g.controls,
                g.thumbnail,
                g.game_path,
                g.is_featured,
                g.sort_order,
                g.created_at,
                g.updated_at,
                c.name AS category_name,
                c.slug AS category_slug
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            WHERE g.slug = :slug
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        $game = $stmt->fetch();

        return $game === false ? null : $game;
    }

    /**
     * Fetch factual score statistics for a single game.
     *
     * @return array{total_plays: int, high_score: int|null, total_players: int}
     */
    public function getGameStats(int $gameId): array
    {
        $sql = '
            SELECT
                COUNT(*) AS total_plays,
                MAX(s.score) AS high_score,
                COUNT(DISTINCT s.player_id) AS total_players
            FROM scores AS s
            WHERE s.game_id = :game_id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        $row = is_array($row) ? $row : [];

        return [
            'total_plays' => (int) ($row['total_plays'] ?? 0),
            'high_score' => isset($row['high_score']) ? (int) $row['high_score'] : null,
            'total_players' => (int) ($row['total_players'] ?? 0),
        ];
    }

    /**
     * Fetch other active games from the same category.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRelatedGames(int $gameId, ?int $categoryId, int $limit = 3): array
    {
        if ($categoryId === null || $categoryId <= 0) {
            return [];
        }

        $sql = '
            SELECT
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.sort_order,
                c.name AS category_name,
                c.slug AS category_slug,
                COUNT(s.id) AS play_count
            FROM games AS g
            LEFT JOIN categories AS c ON c.id = g.category_id
            LEFT JOIN scores AS s ON s.game_id = g.id
            WHERE g.is_active = 1
              AND g.category_id = :category_id
              AND g.id <> :game_id
            GROUP BY
                g.id,
                g.category_id,
                g.title,
                g.slug,
                g.description,
                g.thumbnail,
                g.sort_order,
                c.name,
                c.slug
            ORDER BY play_count DESC, g.sort_order ASC, g.title ASC
            LIMIT :limit
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, min(6, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch factual platform counts from the database.
     *
     * @return array{active_games: int, total_categories: int, total_plays: int, total_players: int}
     */
    public function getPlatformStats(): array
    {
        // Phase 7: the four counters are independent scalar aggregates, so they
        // are collected in a single round-trip instead of four separate
        // queries. Shared hosting (InfinityFree) charges per request/hit, and
        // every extra query adds latency on the hottest public route.
        $sql = '
            SELECT
                (SELECT COUNT(*) FROM games WHERE is_active = 1) AS active_games,
                (SELECT COUNT(*) FROM categories) AS total_categories,
                (
                    SELECT COUNT(*)
                    FROM scores AS s
                    INNER JOIN games AS g ON g.id = s.game_id
                    WHERE g.is_active = 1
                ) AS total_plays,
                (SELECT COUNT(*) FROM players) AS total_players
        ';

        $row = $this->pdo->query($sql)->fetch();
        $row = is_array($row) ? $row : [];

        return [
            'active_games' => (int) ($row['active_games'] ?? 0),
            'total_categories' => (int) ($row['total_categories'] ?? 0),
            'total_plays' => (int) ($row['total_plays'] ?? 0),
            'total_players' => (int) ($row['total_players'] ?? 0),
        ];
    }
}
