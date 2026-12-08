<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\PlayerIdentity;
use App\Models\LeaderboardModel;

class LeaderboardController extends BaseController
{
    /**
     * Render the Global Leaderboard page (`GET /leaderboard`).
     */
    public function index(): void
    {
        $model = new LeaderboardModel();
        $perPage = 20;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));

        $summary = $model->getGlobalSummary();
        $totalPlayers = (int) $summary['ranked_players'];
        $totalPages = max(1, (int) ceil($totalPlayers / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $entries = $totalPlayers > 0
            ? $model->getGlobalLeaderboard($perPage, $offset)
            : [];

        $podiumEntries = $currentPage === 1 ? array_slice($entries, 0, 3) : [];
        $tableEntries = $currentPage === 1 ? array_slice($entries, 3) : $entries;
        $tableStartRank = $currentPage === 1 ? 4 : ($offset + 1);

        $games = $model->getActiveGamesForSelector();
        $currentPlayer = PlayerIdentity::current();

        $this->render('leaderboard/index', [
            'elementTheme' => 'earth',
            'useGsap' => true,
            'pageTitle' => 'Global Leaderboard — ' . app_config('name'),
            'metaDescription' => 'See the top-ranked players across all active games on Playground and explore per-game leaderboards.',
            'summary' => $summary,
            'podiumEntries' => $podiumEntries,
            'tableEntries' => $tableEntries,
            'tableStartRank' => $tableStartRank,
            'totalPlayers' => $totalPlayers,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'games' => $games,
            'currentPlayerId' => $currentPlayer !== null ? (int) $currentPlayer['id'] : 0,
            'pageStyles' => ['css/pages/leaderboard.css'],
        ]);
    }

    /**
     * Render a single active game's leaderboard (`GET /leaderboard/{slug}`).
     *
     * @param array<string, string> $params
     */
    public function game(array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));

        if ($slug === ''
            || strlen($slug) > 140
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1
        ) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $model = new LeaderboardModel();
        $game = $model->getActiveGameBySlug($slug);

        if ($game === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $gameId = (int) $game['id'];
        $perPage = 20;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));

        $summary = $model->getGameSummary($gameId);
        $totalPlayers = (int) $summary['ranked_players'];
        $totalPages = max(1, (int) ceil($totalPlayers / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $entries = $totalPlayers > 0
            ? $model->getGameLeaderboard($gameId, $perPage, $offset)
            : [];

        $podiumEntries = $currentPage === 1 ? array_slice($entries, 0, 3) : [];
        $tableEntries = $currentPage === 1 ? array_slice($entries, 3) : $entries;
        $tableStartRank = $currentPage === 1 ? 4 : ($offset + 1);

        $games = $model->getActiveGamesForSelector();
        $currentPlayer = PlayerIdentity::current();

        $this->render('leaderboard/game', [
            'elementTheme' => 'earth',
            'useGsap' => true,
            'pageTitle' => (string) $game['title'] . ' Leaderboard — ' . app_config('name'),
            'metaDescription' => 'View the highest scores and player rankings for ' . (string) $game['title'] . ' on Playground.',
            'game' => $game,
            'summary' => $summary,
            'podiumEntries' => $podiumEntries,
            'tableEntries' => $tableEntries,
            'tableStartRank' => $tableStartRank,
            'totalPlayers' => $totalPlayers,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'games' => $games,
            'currentPlayerId' => $currentPlayer !== null ? (int) $currentPlayer['id'] : 0,
            'pageStyles' => ['css/pages/leaderboard.css'],
        ]);
    }
}
