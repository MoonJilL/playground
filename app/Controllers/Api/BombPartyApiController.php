<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Helpers\BombPartyAccess;
use App\Helpers\BombPartyConfig;
use App\Helpers\BombPartyLanguage;
use App\Helpers\PlayerIdentity;
use App\Helpers\RateLimiter;
use App\Models\BombPartyMatchModel;
use App\Models\BombPartyRoomModel;
use App\Models\GameModel;

/**
 * Bomb Party room, lobby, match, rematch and kick API (Phase 4.9b–4.9d).
 *
 * Routes:
 *   POST /api/bomb-party/rooms
 *   POST /api/bomb-party/rooms/join
 *   GET  /api/bomb-party/rooms/{code}/state
 *   POST /api/bomb-party/rooms/{code}/ready
 *   POST /api/bomb-party/rooms/{code}/start
 *   POST /api/bomb-party/rooms/{code}/word
 *   POST /api/bomb-party/rooms/{code}/leave
 *   POST /api/bomb-party/rooms/{code}/close
 *   POST /api/bomb-party/rooms/{code}/rematch
 *   POST /api/bomb-party/rooms/{code}/rematch/ready
 *   POST /api/bomb-party/rooms/{code}/kick
 */
class BombPartyApiController extends BaseController
{
    private const MAX_BODY_BYTES = 4096;

    // -----------------------------------------------------------------
    // Room endpoints
    // -----------------------------------------------------------------

    public function createRoom(): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();

        $maxPlayers = BombPartyAccess::maxPlayersPerRoom();
        if (array_key_exists('max_players', $payload)) {
            $raw = $payload['max_players'];
            if (!is_int($raw) || $raw < 2 || $raw > $maxPlayers) {
                $this->fail(
                    'INVALID_MAX_PLAYERS',
                    sprintf('max_players must be an integer between 2 and %d.', $maxPlayers),
                    422
                );
            }
            $maxPlayers = $raw;
        }

        $language = BombPartyLanguage::DEFAULT;
        if (array_key_exists('language', $payload)) {
            $rawLang = $payload['language'];
            if (!BombPartyLanguage::isValid($rawLang)) {
                $this->fail(
                    'INVALID_LANGUAGE',
                    'language must be "id" (Indonesian) or "en" (English).',
                    422
                );
            }
            $language = $rawLang;
        }

        $playerId = (int) $player['id'];
        $this->rateLimit(
            'bp_create_' . $playerId . '_' . sha1($this->clientIp()),
            (int) BombPartyConfig::get('rate_limits.create_per_minute', 3),
            60
        );

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->createRoom(
            $playerId,
            $maxPlayers,
            $now,
            BombPartyAccess::maxActiveRooms(),
            $language
        );

        if ($result['status'] === 'already_in_room') {
            $this->fail('ALREADY_IN_ROOM', 'You are already in an active room. Leave it first.', 409, 0, [
                'room_code' => (string) ($result['code'] ?? ''),
            ]);
        }

        if ($result['status'] === 'player_missing') {
            $this->fail('GUEST_IDENTITY_REQUIRED', 'Set a nickname first.', 401);
        }

        if ($result['status'] === 'room_cap_reached') {
            $this->fail('ROOM_CAP_REACHED', 'Bomb Party is at capacity. Please try again later.', 503);
        }

        if ($result['status'] === 'room_cap_unavailable') {
            $this->fail('ROOM_CAP_UNAVAILABLE', 'Bomb Party is temporarily unavailable.', 503);
        }

        if ($result['status'] !== 'created') {
            $this->fail('ROOM_CREATE_FAILED', 'Could not create a room. Please retry.', 500);
        }

        $model->maybeSweep($now);
        $state = $model->buildStateForPlayer($playerId, (string) $result['code'], $now);
        if ($state === null) {
            $this->fail('ROOM_CREATE_FAILED', 'Could not load the new room.', 500);
        }

        $this->respond([
            'ok' => true,
            'room' => $this->roomSummary($state),
            'you' => $this->youSummary($state),
            'state_version' => $state['state_version'],
            'next_poll_ms' => $state['next_poll_ms'],
        ], 201);
    }

    public function joinRoom(): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();

        $code = $this->validRoomCode($payload['code'] ?? null);

        $this->rateLimit(
            'bp_join_' . sha1($this->clientIp()),
            (int) BombPartyConfig::get('rate_limits.join_per_minute', 10),
            60
        );

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->joinRoom((int) $player['id'], $code, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'already_in_other_room':
                $this->fail('ALREADY_IN_ROOM', 'You are already in another active room. Leave it first.', 409);
                break;
            case 'room_full':
                $this->fail('ROOM_FULL', 'This room is full.', 409);
                break;
            case 'joined':
            case 'already_member':
                break;
            default:
                $this->fail('ROOM_JOIN_FAILED', 'Could not join the room. Please retry.', 500);
        }

        if ($result['status'] === 'joined') {
            $model->maybeSweep($now);
        }

        $state = $model->buildStateForPlayer((int) $player['id'], $code, $now);
        if ($state === null) {
            $this->fail('ROOM_JOIN_FAILED', 'Could not load the room state.', 500);
        }

        $this->respond([
            'ok' => true,
            'joined_as' => (string) ($result['role'] ?? 'player'),
            'duplicate' => $result['status'] === 'already_member',
            'room' => $this->roomSummary($state),
            'you' => $this->youSummary($state),
            'state_version' => $state['state_version'],
            'next_poll_ms' => $state['next_poll_ms'],
        ]);
    }

    /**
     * List public waiting rooms that can accept players (GET /api/bomb-party/rooms/list).
     */
    public function listRooms(): void
    {
        $this->requireAvailable();
        $player = $this->requireAccess();

        $playerId = (int) ($player['id'] ?? 0);
        $this->rateLimit(
            'bp_list_' . $playerId . '_' . sha1($this->clientIp()),
            (int) BombPartyConfig::get('rate_limits.list_per_minute', 60),
            60
        );

        $rawLimit = isset($_GET['limit']) ? (string) $_GET['limit'] : '';
        $limit = preg_match('/^\d{1,3}$/', $rawLimit) === 1 ? (int) $rawLimit : 20;
        $limit = max(1, min(50, $limit));

        $model = new BombPartyRoomModel();
        $rooms = $model->listWaitingRooms($limit);

        $this->respond([
            'ok' => true,
            'rooms' => $rooms,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function state(array $params): void
    {
        $this->requireAvailable();
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);

        $sinceVersion = null;
        if (isset($_GET['since_version'])) {
            $raw = (string) $_GET['since_version'];
            if (preg_match('/^\d{1,10}$/', $raw) !== 1) {
                $this->fail('INVALID_SINCE_VERSION', 'since_version must be a non-negative integer.', 422);
            }
            $sinceVersion = (int) $raw;
        }

        // Poll guard: 1 request per second per player+room, kept in the session
        // so no database write happens on every poll.
        start_app_session();
        $pollKey = 'bp_poll_' . $code;
        $lastPoll = isset($_SESSION[$pollKey]) ? (int) $_SESSION[$pollKey] : 0;
        $nowTs = time();
        if ($nowTs - $lastPoll < 1) {
            $this->fail('RATE_LIMITED', 'Polling too fast.', 429, 1);
        }
        $_SESSION[$pollKey] = $nowTs;
        if (PHP_SAPI !== 'cli') {
            session_write_close();
        }

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->pollRoom((int) $player['id'], $code, $sinceVersion, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'not_member':
                $this->fail('NOT_A_MEMBER', 'You are not a member of this room.', 403);
                break;
            case 'unchanged':
                $state = $result['state'] ?? [];
                $this->respond([
                    'ok' => true,
                    'unchanged' => true,
                    'state_version' => $state['state_version'] ?? 0,
                    'server_time' => $state['server_time'] ?? '',
                    'next_poll_ms' => $state['next_poll_ms'] ?? 0,
                ]);
                break;
            case 'ok':
                $state = $result['state'] ?? [];
                $this->respond(array_merge(['ok' => true, 'unchanged' => false], $state));
                break;
            default:
                $this->fail('STATE_FAILED', 'Could not read room state.', 500);
        }
    }

    /**
     * @param array<string, string> $params
     */
    public function ready(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);

        if (!array_key_exists('ready', $payload) || !is_bool($payload['ready'])) {
            $this->fail('INVALID_READY', 'ready must be a boolean.', 422);
        }
        $ready = (bool) $payload['ready'];

        $playerId = (int) $player['id'];
        $this->rateLimit(
            'bp_ready_' . $playerId . '_' . $code,
            (int) BombPartyConfig::get('rate_limits.ready_per_minute', 10),
            60
        );

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->setReady($playerId, $code, $ready, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'not_member':
                $this->fail('NOT_A_MEMBER', 'You are not a member of this room.', 403);
                break;
            case 'not_player':
                $this->fail('NOT_A_PLAYER', 'Spectators cannot ready up.', 403);
                break;
            case 'room_not_waiting':
                $this->fail('ROOM_NOT_WAITING', 'Ready is only available in the lobby.', 409);
                break;
            case 'ok':
                $this->respond(['ok' => true, 'ready' => (bool) ($result['ready'] ?? $ready)]);
                break;
            default:
                $this->fail('READY_FAILED', 'Could not update ready state.', 500);
        }
    }

    /**
     * @param array<string, string> $params
     */
    public function leave(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $playerId = (int) $player['id'];

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->leaveRoom($playerId, $code, $now);

        if ($result['status'] === 'match_in_progress') {
            // Leaving during a match is a forfeit handled by the match engine.
            $matchModel = new BombPartyMatchModel();
            $result = $matchModel->leaveDuringMatch($playerId, $code, $now);

            if ($result['status'] === 'not_playing') {
                // The match ended between both calls: retry the lobby path.
                $result = $model->leaveRoom($playerId, $code, $now);
            }
        }

        if ($result['status'] === 'not_playing') {
            $this->fail('MATCH_IN_PROGRESS', 'The match state changed. Please retry.', 409);
        }

        $this->respond([
            'ok' => true,
            'left' => true,
            'room_closed' => (bool) ($result['room_closed'] ?? false),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function close(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $playerId = (int) $player['id'];

        $this->rateLimit(
            'bp_host_' . $playerId . '_' . $code,
            (int) BombPartyConfig::get('rate_limits.start_close_per_minute', 5),
            60
        );

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->closeRoom($playerId, $code, $now);

        if ($result['status'] === 'match_in_progress') {
            // Closing a running match abandons it without a winner.
            $matchModel = new BombPartyMatchModel();
            $result = $matchModel->closeDuringMatch($playerId, $code, $now);
        }

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'not_host':
                $this->fail('NOT_HOST', 'Only the host can close the room.', 403);
                break;
            case 'not_playing':
                $this->fail('ROOM_NOT_WAITING', 'The room cannot be closed right now.', 409);
                break;
            case 'closed':
            case 'already_closed':
                $this->respond(['ok' => true, 'closed' => true]);
                break;
            default:
                $this->fail('CLOSE_FAILED', 'Could not close the room.', 500);
        }
    }

    /**
     * Host starts the match (Phase 4.9c).
     *
     * @param array<string, string> $params
     */
    public function start(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $playerId = (int) $player['id'];

        $this->rateLimit(
            'bp_host_' . $playerId . '_' . $code,
            (int) BombPartyConfig::get('rate_limits.start_close_per_minute', 5),
            60
        );

        $now = request_now_db();
        $matchModel = new BombPartyMatchModel();
        $result = $matchModel->startMatch($playerId, $code, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'not_host':
                $this->fail('NOT_HOST', 'Only the host can start the match.', 403);
                break;
            case 'room_not_waiting':
                $this->fail('ROOM_NOT_WAITING', 'The match cannot be started from this room state.', 409);
                break;
            case 'invalid_player_count':
                $this->fail('INVALID_PLAYER_COUNT', 'The match needs 2 to 8 active players.', 422, 0, [
                    'players' => (int) ($result['players'] ?? 0),
                ]);
                break;
            case 'players_not_ready':
                $this->fail('PLAYERS_NOT_READY', 'Every player must be ready before the match starts.', 409, 0, [
                    'waiting' => (int) ($result['waiting'] ?? 0),
                ]);
                break;
            case 'started':
                break;
            case 'language_insufficient':
                $this->fail(
                    'LANGUAGE_INSUFFICIENT',
                    'Not enough prompts or words for the selected language.',
                    422,
                    0,
                    ['language' => (string) ($result['language'] ?? '')]
                );
                break;
            default:
                $this->fail('START_FAILED', 'Could not start the match.', 500);
        }

        $model = new BombPartyRoomModel();
        $state = $model->buildStateForPlayer($playerId, $code, $now);
        if ($state === null) {
            $this->fail('START_FAILED', 'Could not load the match state.', 500);
        }

        $this->respond(array_merge(['ok' => true, 'unchanged' => false, 'started' => true], $state));
    }

    /**
     * Submit a word for the active turn (Phase 4.9c).
     *
     * @param array<string, string> $params
     */
    public function word(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $playerId = (int) $player['id'];

        $turnId = $payload['turn_id'] ?? null;
        if (is_string($turnId) && preg_match('/^\d{1,10}$/', $turnId) === 1) {
            $turnId = (int) $turnId;
        }
        if (!is_int($turnId) || $turnId <= 0) {
            $this->fail('INVALID_TURN_ID', 'turn_id must be a positive integer.', 422);
        }

        $rawWord = $payload['word'] ?? null;
        if (!is_string($rawWord) || trim($rawWord) === '' || strlen($rawWord) > 64) {
            $this->fail('WORD_INVALID_FORMAT', 'A single word is required.', 422);
        }

        $actionId = $payload['client_action_id'] ?? null;
        if (!is_string($actionId) || preg_match('/^[a-f0-9]{32}$/', $actionId) !== 1) {
            $this->fail('INVALID_CLIENT_ACTION_ID', 'client_action_id must be 32 lowercase hex characters.', 422);
        }

        $this->rateLimit(
            'bp_word_' . $playerId . '_' . $code,
            (int) BombPartyConfig::get('rate_limits.word_per_minute', 30),
            60
        );
        $this->rateLimit(
            'bp_word_cd_' . $playerId . '_' . $code,
            100,
            1,
            (int) BombPartyConfig::get('rate_limits.word_cooldown_seconds', 1)
        );

        $now = request_now_db();
        $matchModel = new BombPartyMatchModel();
        $result = $matchModel->submitWord($playerId, $code, $turnId, $rawWord, $actionId, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'match_not_playing':
                $this->fail('MATCH_NOT_PLAYING', 'There is no running match in this room.', 409);
                break;
            case 'match_expired':
                $this->fail('MATCH_EXPIRED', 'The match has ended.', 409, 0, $this->stateExtras($playerId, $code, $now));
                break;
            case 'turn_not_found':
                $this->fail('TURN_NOT_FOUND', 'That turn does not belong to this match.', 404);
                break;
            case 'turn_not_started':
                // Include fresh state so a client whose clock was a little
                // early can resync and keep the countdown/input phase exact.
                $this->fail('TURN_NOT_STARTED', 'That turn is not active yet.', 409, 0, $this->stateExtras($playerId, $code, $now));
                break;
            case 'turn_expired':
                $this->fail('TURN_EXPIRED', 'The bomb exploded before your word arrived.', 409, 0, $this->stateExtras($playerId, $code, $now));
                break;
            case 'not_member':
                $this->fail('NOT_A_MEMBER', 'You are not a member of this room.', 403);
                break;
            case 'not_your_turn':
                $this->fail('NOT_YOUR_TURN', 'It is not your turn.', 403);
                break;
            case 'action_conflict':
                $this->fail('ACTION_CONFLICT', 'This action id was already used for another answer.', 409);
                break;
            case 'invalid_word':
                $this->fail(
                    $this->wordErrorCode((string) ($result['reason'] ?? '')),
                    $this->wordErrorMessage((string) ($result['reason'] ?? '')),
                    422,
                    0,
                    ['remaining_ms' => (int) ($result['remaining_ms'] ?? 0)]
                );
                break;
            case 'accepted':
            case 'duplicate':
                break;
            default:
                $this->fail('WORD_FAILED', 'Could not submit the word. Please retry.', 500);
        }

        $model = new BombPartyRoomModel();
        $state = $model->buildStateForPlayer($playerId, $code, $now);
        if ($state === null) {
            $this->fail('WORD_FAILED', 'Could not load the match state.', 500);
        }

        $this->respond(array_merge([
            'ok' => true,
            'accepted' => true,
            'duplicate' => $result['status'] === 'duplicate',
            'word' => (string) ($result['word'] ?? ''),
        ], $state));
    }

    /**
     * Build the state payload attached to expired-match errors.
     *
     * @return array<string, mixed>
     */
    private function stateExtras(int $playerId, string $code, string $now): array
    {
        $model = new BombPartyRoomModel();
        $state = $model->buildStateForPlayer($playerId, $code, $now);

        return $state ?? [];
    }

    /**
     * Map a dictionary validation reason to an API error code.
     */
    private function wordErrorCode(string $reason): string
    {
        switch ($reason) {
            case 'missing_prompt':
                return 'WORD_MISSING_PROMPT';
            case 'not_in_dictionary':
                return 'WORD_NOT_IN_DICTIONARY';
            case 'already_used':
                return 'WORD_ALREADY_USED';
            default:
                return 'WORD_INVALID_FORMAT';
        }
    }

    /**
     * Human readable message for a dictionary validation reason.
     */
    private function wordErrorMessage(string $reason): string
    {
        switch ($reason) {
            case 'missing_prompt':
                return 'The word must contain the prompt.';
            case 'not_in_dictionary':
                return 'That word is not in the dictionary.';
            case 'already_used':
                return 'That word was already used in this match.';
            default:
                return 'Use 3 to 32 letters only.';
        }
    }

    // -----------------------------------------------------------------
    // Rematch and kick (Phase 4.9d)
    // -----------------------------------------------------------------

    /**
     * Host opens (or refreshes) a rematch window for a finished room.
     *
     * @param array<string, string> $params
     */
    public function rematch(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $playerId = (int) $player['id'];

        $this->rateLimit(
            'bp_host_' . $playerId . '_' . $code,
            (int) BombPartyConfig::get('rate_limits.start_close_per_minute', 5),
            60
        );

        $now = request_now_db();
        $matchModel = new BombPartyMatchModel();
        $result = $matchModel->requestRematch($playerId, $code, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'not_host':
                $this->fail('NOT_HOST', 'Only the host can request a rematch.', 403);
                break;
            case 'match_not_finished':
                $this->fail('MATCH_NOT_FINISHED', 'A rematch is only available after a finished match.', 409);
                break;
            case 'invalid_player_count':
                $this->fail('INVALID_PLAYER_COUNT', 'At least 2 players are needed for a rematch.', 422, 0, [
                    'players' => (int) ($result['players'] ?? 0),
                ]);
                break;
            case 'ok':
                break;
            default:
                $this->fail('REMATCH_FAILED', 'Could not open the rematch request.', 500);
        }

        $model = new BombPartyRoomModel();
        $state = $model->buildStateForPlayer($playerId, $code, $now);
        if ($state === null) {
            $this->fail('REMATCH_FAILED', 'Could not load the room state.', 500);
        }

        $this->respond(array_merge([
            'ok' => true,
            'rematch_requested' => true,
            'refreshed' => (bool) ($result['refreshed'] ?? false),
        ], $state));
    }

    /**
     * Player declares rematch readiness. The next match starts automatically
     * once every eligible player is ready.
     *
     * @param array<string, string> $params
     */
    public function rematchReady(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $playerId = (int) $player['id'];

        if (!array_key_exists('ready', $payload) || !is_bool($payload['ready'])) {
            $this->fail('INVALID_READY', 'ready must be a boolean.', 422);
        }
        $ready = (bool) $payload['ready'];

        $this->rateLimit(
            'bp_rematch_' . $playerId . '_' . $code,
            (int) BombPartyConfig::get('rematch.ready_per_minute', 10),
            60
        );

        $now = request_now_db();
        $matchModel = new BombPartyMatchModel();
        $result = $matchModel->readyForRematch($playerId, $code, $ready, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'rematch_not_pending':
                $this->fail('REMATCH_NOT_PENDING', 'There is no open rematch request.', 409);
                break;
            case 'not_member':
                $this->fail('NOT_A_MEMBER', 'You are not a member of this room.', 403);
                break;
            case 'not_player':
                $this->fail('NOT_A_PLAYER', 'Spectators cannot rematch.', 403);
                break;
            case 'ok':
            case 'started':
                break;
            default:
                $this->fail('REMATCH_FAILED', 'Could not update rematch readiness.', 500);
        }

        $model = new BombPartyRoomModel();
        $state = $model->buildStateForPlayer($playerId, $code, $now);
        if ($state === null) {
            $this->fail('REMATCH_FAILED', 'Could not load the room state.', 500);
        }

        $this->respond(array_merge([
            'ok' => true,
            'ready' => (bool) ($result['ready'] ?? $ready),
            'started' => $result['status'] === 'started',
        ], $state));
    }

    /**
     * Host kicks a member out of the lobby.
     *
     * @param array<string, string> $params
     */
    public function kick(array $params): void
    {
        $this->requireAvailable();
        $payload = $this->readJsonPayload();
        $this->requireCsrf($payload);
        $player = $this->requireAccess();
        $code = $this->validRoomCode($params['code'] ?? null);
        $hostId = (int) $player['id'];

        $targetRaw = $payload['player_id'] ?? null;
        if (is_string($targetRaw) && preg_match('/^\d{1,10}$/', $targetRaw) === 1) {
            $targetRaw = (int) $targetRaw;
        }
        if (!is_int($targetRaw) || $targetRaw <= 0) {
            $this->fail('INVALID_PLAYER_ID', 'player_id must be a positive integer.', 422);
        }

        $this->rateLimit(
            'bp_host_' . $hostId . '_' . $code,
            (int) BombPartyConfig::get('rate_limits.start_close_per_minute', 5),
            60
        );

        $now = request_now_db();
        $model = new BombPartyRoomModel();
        $result = $model->kickPlayer($hostId, $code, $targetRaw, $now);

        switch ($result['status']) {
            case 'room_not_found':
                $this->fail('ROOM_NOT_FOUND', 'Room not found.', 404);
                break;
            case 'room_closed':
                $this->fail('ROOM_CLOSED', 'This room is closed.', 410);
                break;
            case 'not_host':
                $this->fail('NOT_HOST', 'Only the host can kick players.', 403);
                break;
            case 'room_not_waiting':
                $this->fail('ROOM_NOT_WAITING', 'Kicking is only available in the lobby.', 409);
                break;
            case 'cannot_kick_host':
                $this->fail('CANNOT_KICK_HOST', 'The host cannot kick themselves. Use Close Room instead.', 422);
                break;
            case 'not_member':
                $this->fail('NOT_A_MEMBER', 'That player is not in this room.', 404);
                break;
            case 'kicked':
                break;
            default:
                $this->fail('KICK_FAILED', 'Could not kick the player.', 500);
        }

        $state = $model->buildStateForPlayer($hostId, $code, $now);
        if ($state === null) {
            $this->fail('KICK_FAILED', 'Could not load the room state.', 500);
        }

        $this->respond(array_merge(['ok' => true, 'kicked' => true, 'player_id' => $targetRaw], $state));
    }

    // -----------------------------------------------------------------
    // Request helpers
    // -----------------------------------------------------------------

    private function requireAvailable(): void
    {
        if (BombPartyAccess::mode() === BombPartyAccess::MODE_DISABLED) {
            $this->fail('FEATURE_DISABLED', 'Bomb Party is not available.', 404);
        }
    }

    /**
     * Resolve and authorize the cookie-backed guest identity.
     *
     * @return array<string, mixed>
     */
    private function requireAccess(): array
    {
        $player = PlayerIdentity::current();
        if ($player === null) {
            $this->fail('GUEST_IDENTITY_REQUIRED', 'Set a nickname first.', 401);
        }

        if (!BombPartyAccess::allowsPlayer($player)) {
            $this->fail('FEATURE_DISABLED', 'Bomb Party is not available.', 404);
        }

        if (BombPartyAccess::mode() === BombPartyAccess::MODE_PUBLIC) {
            $game = (new GameModel())->getActiveGameBySlug('bomb-party');
            if ($game === null) {
                $this->fail('FEATURE_DISABLED', 'Bomb Party is not available.', 404);
            }
        }

        return $player;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requireCsrf(array $payload): void
    {
        if (!verify_csrf_token($this->extractCsrfToken($payload))) {
            $this->fail('CSRF_INVALID', 'Security check failed. Refresh the page and try again.', 403);
        }
    }

    /**
     * Validate a 6-digit room code from route or body.
     *
     * @param mixed $raw
     */
    private function validRoomCode($raw): string
    {
        $code = is_string($raw) || is_int($raw) ? trim((string) $raw) : '';
        if (preg_match('/^\d{6}$/', $code) !== 1) {
            $this->fail('INVALID_ROOM_CODE', 'Room code must be exactly 6 digits.', 422);
        }

        return $code;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonPayload(): array
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') !== 0) {
            $this->fail('INVALID_CONTENT_TYPE', 'Content-Type must be application/json.', 400);
        }

        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            $this->fail('INVALID_JSON', 'Request body must be valid JSON.', 400);
        }

        if (strlen($raw) > self::MAX_BODY_BYTES) {
            $this->fail('PAYLOAD_TOO_LARGE', 'Request body is too large.', 400);
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $this->fail('INVALID_JSON', 'Request body must be valid JSON.', 400);
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractCsrfToken(array $payload): ?string
    {
        if (isset($payload['_token']) && is_string($payload['_token'])) {
            return $payload['_token'];
        }

        if (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        return null;
    }

    private function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));

        return $ip !== '' ? $ip : '127.0.0.1';
    }

    private function rateLimit(string $bucket, int $maxRequests, int $windowSeconds, int $cooldownSeconds = 0): void
    {
        $result = RateLimiter::consume($bucket, $maxRequests, $windowSeconds, $cooldownSeconds);
        if (!$result['allowed']) {
            $this->fail('RATE_LIMITED', 'Too many requests. Please wait.', 429, (int) $result['retry_after']);
        }
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private function roomSummary(array $state): array
    {
        $room = is_array($state['room'] ?? null) ? $state['room'] : [];

        return [
            'code' => (string) ($room['code'] ?? ''),
            'status' => (string) ($room['status'] ?? ''),
            'host_player_id' => (int) ($room['host_player_id'] ?? 0),
            'max_players' => (int) ($room['max_players'] ?? 0),
            'language' => BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT)),
        ];
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private function youSummary(array $state): array
    {
        $you = is_array($state['you'] ?? null) ? $state['you'] : [];

        return [
            'player_id' => (int) ($you['player_id'] ?? 0),
            'nickname' => (string) ($you['nickname'] ?? ''),
            'role' => (string) ($you['role'] ?? ''),
            'status' => (string) ($you['status'] ?? ''),
            'ready' => (bool) ($you['ready'] ?? false),
            'seat_no' => $you['seat_no'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function fail(string $code, string $message, int $status, int $retryAfter = 0, array $extra = []): void
    {
        $payload = array_merge([
            'ok' => false,
            'code' => $code,
            'error' => $message,
        ], $extra);

        if ($retryAfter > 0) {
            $payload['retry_after'] = $retryAfter;
        }

        $this->respond($payload, $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function respond(array $payload, int $status = 200): void
    {
        header('Cache-Control: no-store');
        json_response($payload, $status);
    }
}
