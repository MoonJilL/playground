<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\GameModel;

class HomeController extends BaseController
{
    /**
     * Render the Playground homepage with featured games, popular games,
     * categories, and platform highlights loaded from MySQL via PDO.
     */
    public function index(): void
    {
        $gameModel = new GameModel();
        $categoryModel = new CategoryModel();

        $featuredGames = $gameModel->getActiveFeatured(2);
        $popularGames = $gameModel->getPopularGames(4, true);
        if (empty($popularGames)) {
            $popularGames = $gameModel->getPopularGames(4, false);
        }

        $categories = $categoryModel->getAllWithActiveGameCount();
        $stats = $gameModel->getPlatformStats();

        $this->render('home/index', [
            'elementTheme' => 'fire',
            'pageTitle' => app_config('name') . ' — Play. Explore. Repeat.',
            'metaDescription' => 'Discover your next favorite game. Play, compete, and challenge yourself directly in the browser.',
            'featuredGames' => $featuredGames,
            'popularGames' => $popularGames,
            'categories' => $categories,
            'stats' => $stats,
            'pageStyles' => ['css/pages/home.css'],
            'useGsap' => true,
            'pageScripts' => ['js/pages/home.js'],
        ]);
    }
}
