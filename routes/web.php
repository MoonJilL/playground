<?php

declare(strict_types=1);

use App\Controllers\Admin\AuthController as AdminAuthController;
use App\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\GameController as AdminGameController;
use App\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Controllers\Admin\ReviewController as AdminReviewController;
use App\Controllers\Admin\ScoreController as AdminScoreController;
use App\Controllers\Api\ScoreApiController;
use App\Controllers\CategoryController;
use App\Controllers\GameController;
use App\Controllers\HomeController;
use App\Controllers\LeaderboardController;
use App\Controllers\PlayerController;
use App\Controllers\ReviewController;
use App\Helpers\Router;

/** @var Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/games', [GameController::class, 'catalog']);
$router->get('/games/{slug}/play', [GameController::class, 'play']);
$router->get('/games/{slug}', [GameController::class, 'show']);

// Game Reviews
$router->post('/games/{slug}/reviews', [ReviewController::class, 'store']);
$router->post('/games/{slug}/reviews/{id}', [ReviewController::class, 'update']);
$router->post('/games/{slug}/reviews/{id}/delete', [ReviewController::class, 'destroy']);

// Game Play & Score Submission APIs
$router->post('/api/play-sessions', [ScoreApiController::class, 'createPlaySession']);
$router->post('/api/scores', [ScoreApiController::class, 'submitScore']);
$router->get('/categories', [CategoryController::class, 'index']);
$router->get('/categories/{slug}', [CategoryController::class, 'show']);
$router->get('/leaderboard', [LeaderboardController::class, 'index']);
$router->get('/leaderboard/{slug}', [LeaderboardController::class, 'game']);
$router->get('/profile', [PlayerController::class, 'profile']);
$router->get('/history', [PlayerController::class, 'history']);
$router->post('/player/identity', [PlayerController::class, 'saveIdentity']);

// Admin Routes (CEO Role)
$router->get('/admin/setup', [AdminAuthController::class, 'setupForm']);
$router->post('/admin/setup', [AdminAuthController::class, 'setup']);
$router->get('/admin/login', [AdminAuthController::class, 'loginForm']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->post('/admin/logout', [AdminAuthController::class, 'logout']);
$router->get('/admin/logout', static function (): void {
    redirect('/admin/login');
});

$router->get('/admin', [AdminDashboardController::class, 'index']);

$router->get('/admin/games', [AdminGameController::class, 'index']);
$router->get('/admin/games/create', [AdminGameController::class, 'create']);
$router->post('/admin/games/create', [AdminGameController::class, 'store']);
$router->get('/admin/games/{id}/edit', [AdminGameController::class, 'edit']);
$router->post('/admin/games/{id}/edit', [AdminGameController::class, 'update']);
$router->post('/admin/games/{id}/toggle-active', [AdminGameController::class, 'toggleActive']);
$router->post('/admin/games/{id}/toggle-featured', [AdminGameController::class, 'toggleFeatured']);
$router->post('/admin/games/{id}/delete', [AdminGameController::class, 'destroy']);

$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->get('/admin/categories/create', [AdminCategoryController::class, 'create']);
$router->post('/admin/categories/create', [AdminCategoryController::class, 'store']);
$router->get('/admin/categories/{id}/edit', [AdminCategoryController::class, 'edit']);
$router->post('/admin/categories/{id}/edit', [AdminCategoryController::class, 'update']);
$router->post('/admin/categories/{id}/delete', [AdminCategoryController::class, 'destroy']);

$router->get('/admin/players', [AdminPlayerController::class, 'index']);
$router->get('/admin/players/{id}', [AdminPlayerController::class, 'show']);

$router->get('/admin/scores', [AdminScoreController::class, 'index']);
$router->get('/admin/scores/{id}', [AdminScoreController::class, 'show']);
$router->post('/admin/scores/{id}/moderate', [AdminScoreController::class, 'moderate']);
$router->post('/admin/scores/{id}/delete', [AdminScoreController::class, 'destroy']);

$router->get('/admin/reviews', [AdminReviewController::class, 'index']);
$router->post('/admin/reviews/{id}/hide', [AdminReviewController::class, 'hide']);
$router->post('/admin/reviews/{id}/restore', [AdminReviewController::class, 'restore']);
$router->post('/admin/reviews/{id}/delete', [AdminReviewController::class, 'destroy']);

$router->setNotFoundHandler([HomeController::class, 'notFound']);
