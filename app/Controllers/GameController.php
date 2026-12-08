<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\PlayerIdentity;
use App\Models\CategoryModel;
use App\Models\GameModel;
use App\Models\ScoreModel;

class GameController extends BaseController
{
    /**
     * Render the Game Catalog page (`GET /games`).
     */
    public function catalog(): void
    {
        $gameModel = new GameModel();
        $categoryModel = new CategoryModel();

        $categories = $categoryModel->getAllWithActiveGameCount();
        $validCategorySlugs = [];
        foreach ($categories as $category) {
            $validCategorySlugs[] = (string) $category['slug'];
        }

        $rawCategory = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
        $activeCategory = in_array($rawCategory, $validCategorySlugs, true) ? $rawCategory : '';

        $rawSort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : 'popular';
        $allowedSorts = ['popular', 'newest', 'alpha'];
        $activeSort = in_array($rawSort, $allowedSorts, true) ? $rawSort : 'popular';

        $rawSearch = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $activeSearch = substr($rawSearch, 0, 80);

        $totalActiveGames = $gameModel->countActiveGames();
        $games = $gameModel->getCatalogGames(
            $activeCategory !== '' ? $activeCategory : null,
            $activeSort,
            $activeSearch
        );

        $featuredGame = null;
        if ($activeCategory === '' && $activeSearch === '') {
            $featuredGames = $gameModel->getActiveFeatured(1);
            $featuredGame = $featuredGames[0] ?? null;
        }

        $activeCategoryName = '';
        if ($activeCategory !== '') {
            foreach ($categories as $category) {
                if ((string) $category['slug'] === $activeCategory) {
                    $activeCategoryName = (string) $category['name'];
                    break;
                }
            }
        }

        $this->render('games/catalog', [
            'elementTheme' => 'water',
            'useGsap' => true,
            'pageTitle' => ($activeCategoryName !== '' ? $activeCategoryName . ' Games' : 'Explore Games') . ' — ' . app_config('name'),
            'metaDescription' => 'Browse all playable 2D mini-games on Playground. Search by title, filter by genre, and jump right into the action.',
            'games' => $games,
            'categories' => $categories,
            'totalActiveGames' => $totalActiveGames,
            'activeCategory' => $activeCategory,
            'activeCategoryName' => $activeCategoryName,
            'activeSort' => $activeSort,
            'activeSearch' => $activeSearch,
            'featuredGame' => $featuredGame,
            'pageStyles' => ['css/pages/catalog.css'],
            'pageScripts' => ['js/pages/catalog.js'],
        ]);
    }

    /**
     * Render a single game detail page (`GET /games/{slug}`).
     *
     * @param array<string, string> $params
     */
    public function show(array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));

        if ($slug === ''
            || strlen($slug) > 140
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1
        ) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $gameModel = new GameModel();
        $game = $gameModel->getActiveGameBySlug($slug);

        if ($game === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $gameId = (int) $game['id'];
        $categoryId = isset($game['category_id']) ? (int) $game['category_id'] : 0;
        $categoryName = trim((string) ($game['category_name'] ?? ''));

        $stats = $gameModel->getGameStats($gameId);
        $relatedGames = $gameModel->getRelatedGames($gameId, $categoryId > 0 ? $categoryId : null, 3);

        $plainDescription = trim((string) preg_replace(
            '/\s+/',
            ' ',
            strip_tags((string) ($game['description'] ?? ''))
        ));
        $metaDescription = $plainDescription !== ''
            ? (function_exists('mb_substr') ? mb_substr($plainDescription, 0, 157) : substr($plainDescription, 0, 157))
            : 'Play ' . (string) $game['title'] . ' online at Playground.';

        if ($plainDescription !== '' && strlen($plainDescription) > 157) {
            $metaDescription .= '...';
        }

        $pageTitle = (string) $game['title']
            . ($categoryName !== '' ? ' — ' . $categoryName . ' Game' : '')
            . ' — ' . app_config('name');

        $this->render('games/detail', [
            'elementTheme' => 'water',
            'useGsap' => true,
            'pageTitle' => $pageTitle,
            'metaDescription' => $metaDescription,
            'game' => $game,
            'stats' => $stats,
            'relatedGames' => $relatedGames,
            'pageStyles' => ['css/pages/game-detail.css'],
        ]);
    }

    /**
     * Render the shared Game Play Shell for an active game (`GET /games/{slug}/play`).
     *
     * @param array<string, string> $params
     */
    public function play(array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));

        if ($slug === ''
            || strlen($slug) > 140
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1
        ) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $gameModel = new GameModel();
        $game = $gameModel->getActiveGameBySlug($slug);

        if ($game === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $entryFile = resolve_game_entry((string) ($game['game_path'] ?? ''));
        $hasPlayableModule = $entryFile !== null;

        $gameRuntime = [
            'engine' => 'canvas',
            'module_script' => '',
            'module_style' => '',
            'stage_markup' => '',
            'aspect_ratio' => '5 / 4',
            'use_gsap' => true,
            'use_phaser' => false,
        ];

        if ($hasPlayableModule) {
            $loaded = (static function (string $file, array $gameData): array {
                ob_start();
                $returned = require $file;
                $buffered = (string) ob_get_clean();
                $cfg = is_array($returned) ? $returned : [];
                if (!isset($cfg['stage_markup']) && $buffered !== '') {
                    $cfg['stage_markup'] = $buffered;
                }
                return $cfg;
            })($entryFile, $game);

            $gameRuntime = array_merge($gameRuntime, $loaded);
        }

        $player = PlayerIdentity::current();
        $personalBest = null;
        if ($player !== null) {
            $scoreModel = new ScoreModel();
            $personalBest = $scoreModel->getPlayerBestScore((int) $player['id'], (int) $game['id']);
        }

        $pageStyles = ['css/pages/game-play.css'];
        if (!empty($gameRuntime['module_style']) && is_string($gameRuntime['module_style'])) {
            $pageStyles[] = $gameRuntime['module_style'];
        }

        $pageScripts = $hasPlayableModule ? ['js/core/game-bridge.js'] : [];

        $this->render('games/play', [
            'elementTheme' => 'water',
            'pageTitle' => 'Play ' . (string) $game['title'] . ' — ' . app_config('name'),
            'metaDescription' => 'Play ' . (string) $game['title'] . ' directly in your browser on Playground.',
            'game' => $game,
            'player' => $player,
            'personalBest' => $personalBest,
            'hasPlayableModule' => $hasPlayableModule,
            'gameRuntime' => $gameRuntime,
            'useGsap' => !empty($gameRuntime['use_gsap']),
            'usePhaser' => !empty($gameRuntime['use_phaser']),
            'pageStyles' => $pageStyles,
            'pageScripts' => $pageScripts,
        ]);
    }
}
