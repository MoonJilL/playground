<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\GameModel;
use App\Models\ReviewModel;

class CategoryController extends BaseController
{
    /**
     * Render the Category Overview page (`GET /categories`).
     */
    public function index(): void
    {
        $categoryModel = new CategoryModel();
        $gameModel = new GameModel();

        $categories = $categoryModel->getAllWithActiveGameCount();
        $totalActiveGames = $gameModel->countActiveGames();

        $this->render('categories/index', [
            'elementTheme' => 'air',
            'useGsap' => true,
            'pageTitle' => 'Game Categories — ' . app_config('name'),
            'metaDescription' => 'Browse all game genres on Playground — Adventure, Arcade, Puzzle, Action, Quiz, and more.',
            'categories' => $categories,
            'totalActiveGames' => $totalActiveGames,
            'pageStyles' => ['css/pages/categories.css'],
        ]);
    }

    /**
     * Render a single Category Detail page (`GET /categories/{slug}`).
     *
     * @param array<string, string> $params
     */
    public function show(array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));

        if ($slug === ''
            || strlen($slug) > 100
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1
        ) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $categoryModel = new CategoryModel();
        $category = $categoryModel->getBySlugWithActiveGameCount($slug);

        if ($category === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $rawSort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : 'popular';
        $allowedSorts = ['popular', 'newest', 'alpha'];
        $activeSort = in_array($rawSort, $allowedSorts, true) ? $rawSort : 'popular';

        $rawSearch = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $activeSearch = substr($rawSearch, 0, 80);

        $gameModel = new GameModel();
        $games = $gameModel->getCatalogGames($slug, $activeSort, $activeSearch);
        $games = (new ReviewModel())->decorateGames($games);
        $categories = $categoryModel->getAllWithActiveGameCount();

        $categoryName = (string) ($category['name'] ?? 'Category');
        $categoryDescription = trim((string) ($category['description'] ?? ''));
        $metaDescription = $categoryDescription !== ''
            ? $categoryDescription . ' Browse playable ' . $categoryName . ' games on Playground.'
            : 'Browse playable ' . $categoryName . ' mini-games directly in your browser on Playground.';

        $this->render('categories/show', [
            'elementTheme' => 'air',
            'useGsap' => true,
            'pageTitle' => $categoryName . ' Games — ' . app_config('name'),
            'metaDescription' => $metaDescription,
            'category' => $category,
            'categories' => $categories,
            'games' => $games,
            'activeSort' => $activeSort,
            'activeSearch' => $activeSearch,
            'pageStyles' => ['css/pages/catalog.css', 'css/pages/categories.css'],
            'pageScripts' => ['js/pages/catalog.js'],
        ]);
    }
}
