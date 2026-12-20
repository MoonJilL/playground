<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\BombPartyAccess;
use App\Helpers\PlayerIdentity;
use App\Models\BombPartyRoomModel;
use App\Models\GameModel;

/**
 * Bomb Party multiplayer page controller (Phase 4.9b).
 */
class BombPartyController extends BaseController
{
    private const GAME_SLUG = 'bomb-party';

    /**
     * Render the Bomb Party lobby (`GET /games/bomb-party/play`).
     *
     * @param array<string, string> $params
     */
    public function play(array $params = []): void
    {
        $player = PlayerIdentity::current();
        $mode = BombPartyAccess::mode();
        if ($mode === BombPartyAccess::MODE_DISABLED) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        if ($mode === BombPartyAccess::MODE_CONTROLLED_TEST && !BombPartyAccess::allowsPlayer($player)) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $gameModel = new GameModel();
        $game = $mode === BombPartyAccess::MODE_CONTROLLED_TEST
            ? $gameModel->getGameBySlugIncludingInactive(self::GAME_SLUG)
            : $gameModel->getActiveGameBySlug(self::GAME_SLUG);
        if ($game === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $entryFile = resolve_game_entry((string) ($game['game_path'] ?? ''));
        if ($entryFile === null) {
            $this->notFound(['path' => current_path()]);
            return;
        }

        $runtime = (static function (string $file, array $gameData): array {
            ob_start();
            $returned = require $file;
            $buffered = (string) ob_get_clean();
            $cfg = is_array($returned) ? $returned : [];
            if (!isset($cfg['stage_markup']) && $buffered !== '') {
                $cfg['stage_markup'] = $buffered;
            }

            return $cfg;
        })($entryFile, $game);

        $now = request_now_db();

        $requestedCode = isset($_GET['room']) && is_string($_GET['room']) ? trim($_GET['room']) : '';
        $initialRoomCode = preg_match('/^\d{6}$/', $requestedCode) === 1 ? $requestedCode : '';
        $isMember = false;

        if ($player !== null) {
            $model = new BombPartyRoomModel();
            $membership = $model->findActiveMembership((int) $player['id'], $now);
            if ($membership !== null) {
                $isMember = true;
                if ($initialRoomCode === '') {
                    $initialRoomCode = (string) $membership['code'];
                }
            }
        }

        $moduleVersion = $this->bombPartyModuleVersion();

        $this->render('games/bomb-party', [
            'elementTheme' => 'fire',
            'useGsap' => true,
            'usePhaser' => false,
            'pageRobots' => 'noindex, nofollow',
            'pageTitle' => 'Bomb Party Multiplayer - ' . app_config('name'),
            'metaDescription' => 'Public bilingual multiplayer word game: build Indonesian or English words before the bomb explodes.',
            'game' => $game,
            'player' => $player,
            'runtime' => $runtime,
            'initialRoomCode' => $initialRoomCode,
            'initialRoomIsMember' => $isMember,
            'bombPartyModuleVersion' => $moduleVersion,
            'pageStyles' => ['css/pages/game-play.css', 'games/bomb-party/game.css'],
            'pageScripts' => ['games/bomb-party/game.js'],
        ]);
    }

    /**
     * Cache-busting token for the Bomb Party ES module graph.
     *
     * game.js loads its sibling modules with `?v=<token>` so a deploy reaches
     * mobile browsers even when the host sends a 30-day Cache-Control on JS.
     */
    private function bombPartyModuleVersion(): string
    {
        $base = dirname(__DIR__, 2) . '/public/assets/games/bomb-party/';
        $files = [
            'game.js',
            'bomb-party-client.js',
            'bomb-party-view.js',
            'bomb-party-tabs.js',
            'bomb-party-sound.js',
        ];
        $version = 0;
        foreach ($files as $file) {
            $mtime = @filemtime($base . $file);
            if ($mtime !== false && $mtime > $version) {
                $version = $mtime;
            }
        }

        return (string) $version;
    }
}
