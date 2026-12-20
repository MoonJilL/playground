<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\BombPartyClock;
use App\Helpers\BombPartyConfig;
use App\Helpers\BombPartyDictionary;
use App\Helpers\BombPartyLanguage;
use PDO;
use PDOException;
use Throwable;

/**
 * Bomb Party match engine (Phase 4.9c).
 *
 * The server is the single source of truth for match state. Turn schedules are
 * written in full when the turn is created and are never extended, shortened,
 * or re-armed by a client request (see docs/BOMB_PARTY_ARCHITECTURE.md
 * sections 4.4, 6.8 and 7.5).
 *
 * Lock order for every mutation:
 *   players -> bp_rooms -> bp_matches -> bp_turns -> bp_match_players -> bp_words
 *
 * The `bp_rooms` row is the serialization point per room: every mutation
 * (start, submit, leave, close, timeout, finish) locks it first.
 */
class BombPartyMatchModel
{
    private PDO $pdo;

    private BombPartyDictionary $dictionary;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
        $this->dictionary = new BombPartyDictionary($this->pdo);
    }

    // -----------------------------------------------------------------
    // Reads
    // -----------------------------------------------------------------

    /**
     * @return array<string, mixed>|null
     */
    public function findMatchById(int $matchId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_matches WHERE id = ? LIMIT 1');
        $stmt->execute([$matchId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTurnById(int $turnId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_turns WHERE id = ? LIMIT 1');
        $stmt->execute([$turnId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Match participants ordered by seat.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMatchPlayers(int $matchId): array
    {
        $sql = '
            SELECT mp.*, p.nickname
            FROM bp_match_players mp
            INNER JOIN players p ON p.id = mp.player_id
            WHERE mp.match_id = :match_id
            ORDER BY mp.seat_no ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':match_id' => $matchId]);

        return $stmt->fetchAll();
    }

    /**
     * Accepted words of a match, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentWords(int $matchId, int $limit = 20): array
    {
        $limit = max(1, min($limit, 50));
        $sql = '
            SELECT w.word, w.player_id, w.created_at, p.nickname
            FROM bp_words w
            INNER JOIN players p ON p.id = w.player_id
            WHERE w.match_id = :match_id
            ORDER BY w.id DESC
            LIMIT ' . $limit;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':match_id' => $matchId]);

        return $stmt->fetchAll();
    }

    // -----------------------------------------------------------------
    // Match initialization
    // -----------------------------------------------------------------

    /**
     * Host starts the match: create match, participants and the first turn.
     *
     * @return array{status: string, match_id?: int, turn_id?: int, players?: int, waiting?: int}
     */
    public function startMatch(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if (in_array($room['status'], ['finished', 'abandoned', 'expired'], true)) {
                return ['status' => 'room_closed'];
            }
            if ((int) $room['host_player_id'] !== $playerId) {
                return ['status' => 'not_host'];
            }
            if ($room['status'] !== 'waiting') {
                return ['status' => 'room_not_waiting'];
            }
            if (BombPartyClock::isBefore((string) $room['expires_at'], $now)) {
                return ['status' => 'room_closed'];
            }

            // Language safety: ensure the room's language has enough active
            // prompts to start a match. Prevents starting a match with an
            // empty or insufficient dictionary/prompt set.
            $minPromptWords = (int) BombPartyConfig::get('lexicon.min_prompt_word_count', 30);
            $language = BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT));
            $promptStmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM bp_prompts
                 WHERE is_active = 1 AND word_count >= ? AND language = ?'
            );
            $promptStmt->execute([$minPromptWords, $language]);
            $activePromptCount = (int) $promptStmt->fetchColumn();
            if ($activePromptCount < $minPromptWords) {
                return ['status' => 'language_insufficient', 'language' => $language];
            }

            $members = $this->activePlayers((int) $room['id']);
            $count = count($members);
            $min = (int) BombPartyConfig::get('limits.min_players_to_start', 2);
            $max = (int) BombPartyConfig::get('limits.max_players_per_room', 8);
            if ($count < $min || $count > $max) {
                return ['status' => 'invalid_player_count', 'players' => $count];
            }

            $notReady = 0;
            foreach ($members as $member) {
                if ((int) $member['ready'] !== 1) {
                    $notReady++;
                }
            }
            if ($notReady > 0) {
                return ['status' => 'players_not_ready', 'waiting' => $notReady];
            }

            $settings = $this->settingsSnapshot($room);
            $expiresAt = BombPartyClock::addSeconds($now, (int) BombPartyConfig::get('match.max_match_seconds', 3600));

            $stmt = $this->pdo->prepare(
                'INSERT INTO bp_matches
                    (room_id, status, current_turn_id, current_player_id, alive_count, turn_count,
                     winner_player_id, settings_json, started_at, expires_at)
                 VALUES (?, \'playing\', NULL, NULL, ?, 0, NULL, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $room['id'],
                $count,
                (string) json_encode($settings),
                $now,
                $expiresAt,
            ]);
            $matchId = (int) $this->pdo->lastInsertId();

            $startingLives = BombPartyConfig::startingLives();
            foreach ($members as $member) {
                $insert = $this->pdo->prepare(
                    'INSERT INTO bp_match_players
                        (match_id, player_id, seat_no, status, placement, eliminated_reason, words_valid, lives_remaining, eliminated_at, created_at)
                     VALUES (?, ?, ?, \'alive\', NULL, NULL, 0, ?, NULL, ?)'
                );
                $insert->execute([$matchId, (int) $member['player_id'], (int) $member['seat_no'], $startingLives, $now]);
            }

            // The first player is picked uniformly at random (not join order,
            // host, or player id). Stored as turn 1's player_id so refreshes,
            // reconnects, and rematches can never re-roll the same match.
            $firstPlayerId = $this->pickFirstPlayerId($members);

            $turn = $this->createTurn(
                $matchId,
                1,
                $firstPlayerId,
                $now,
                (int) BombPartyConfig::get('timer.countdown_ms', 5000),
                BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT))
            );

            $update = $this->pdo->prepare(
                'UPDATE bp_matches SET current_turn_id = ?, current_player_id = ?, turn_count = 1 WHERE id = ?'
            );
            $update->execute([(int) $turn['id'], $firstPlayerId, $matchId]);

            $roomUpdate = $this->pdo->prepare(
                'UPDATE bp_rooms
                 SET status = \'playing\', active_match_id = ?, expires_at = ?, state_version = state_version + 1
                 WHERE id = ?'
            );
            $roomUpdate->execute([$matchId, $expiresAt, (int) $room['id']]);

            return ['status' => 'started', 'match_id' => $matchId, 'turn_id' => (int) $turn['id'], 'players' => $count];
        });
    }

    /**
     * Pick a match's first player uniformly at random across participants.
     *
     * A cryptographic RNG failure falls back deterministically to the first
     * seat in seat order so match start never crashes; the fallback is safe
     * and documented but intentionally not used under normal operation.
     *
     * @param array<int, array<string, mixed>> $participants
     */
    private function pickFirstPlayerId(array $participants): int
    {
        $count = count($participants);
        if ($count === 1) {
            return (int) $participants[0]['player_id'];
        }

        try {
            $index = random_int(0, $count - 1);
        } catch (Throwable $exception) {
            error_log('[Bomb Party] first-player RNG failed, using seat-order fallback: ' . $exception->getMessage());
            $index = 0;
        }

        return (int) $participants[$index]['player_id'];
    }

    // -----------------------------------------------------------------
    // Word submission
    // -----------------------------------------------------------------

    /**
     * Submit a word for the active turn.
     *
     * @return array<string, mixed>
     */
    public function submitWord(
        int $playerId,
        string $code,
        int $turnId,
        string $rawWord,
        string $clientActionId,
        string $now
    ): array {
        $word = BombPartyDictionary::normalize($rawWord);

        // Fast-fail read before taking any lock. This is read-only on purpose:
        // an overdue turn is settled inside the transaction below so a late
        // submit always reports TURN_EXPIRED even when the elimination ends
        // the match (which would otherwise flip the room to "finished").
        $room = $this->findRoomByCode($code);
        if ($room === null) {
            return ['status' => 'room_not_found'];
        }
        if (in_array($room['status'], ['finished', 'abandoned', 'expired'], true)) {
            return ['status' => 'room_closed'];
        }

        return $this->transaction(function () use ($playerId, $code, $turnId, $word, $clientActionId, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if (in_array($room['status'], ['finished', 'abandoned', 'expired'], true)) {
                return ['status' => 'room_closed'];
            }
            if ($room['status'] !== 'playing') {
                return ['status' => 'match_not_playing'];
            }

            // The room row locked for this transaction is the source of truth
            // for the dictionary language; browser preference never overrides it.
            $language = BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT));

            $match = $this->lockMatchById((int) ($room['active_match_id'] ?? 0));
            if ($match === null || $match['status'] !== 'playing') {
                return ['status' => 'match_not_playing'];
            }
            if ($now >= (string) $match['expires_at']) {
                $this->finishExpiredMatchLocked($room, $match, $now);

                return ['status' => 'match_expired'];
            }

            // Defense in depth: the submitter must still belong to the room.
            $membership = $this->pdo->prepare(
                'SELECT status FROM bp_room_players WHERE room_id = ? AND player_id = ? LIMIT 1'
            );
            $membership->execute([(int) $room['id'], $playerId]);
            $membershipStatus = $membership->fetchColumn();
            if ($membershipStatus === false || (string) $membershipStatus === 'left') {
                return ['status' => 'not_member'];
            }

            // Idempotency: the same action id with the same payload is a retry.
            $existing = $this->findWordByAction($playerId, $clientActionId);
            if ($existing !== null) {
                if ((string) $existing['word'] === $word && (int) $existing['turn_id'] === $turnId) {
                    return ['status' => 'duplicate', 'word' => $word, 'turn_id' => $turnId];
                }

                return ['status' => 'action_conflict'];
            }

            $turn = $this->lockTurnById($turnId);
            if ($turn === null || (int) $turn['match_id'] !== (int) $match['id']) {
                return ['status' => 'turn_not_found'];
            }
            if ($turn['status'] !== 'active') {
                return ['status' => 'turn_expired'];
            }
            if ((int) $turn['player_id'] !== $playerId) {
                return ['status' => 'not_your_turn'];
            }
            if ($now < (string) $turn['created_at']) {
                return ['status' => 'turn_not_started'];
            }
            // Phase 9E-2: the first-turn countdown is enforced by the server.
            // A word submitted before ready_at is rejected without consuming
            // the turn; the same deadline still applies afterwards.
            if ($now < (string) $turn['ready_at']) {
                return ['status' => 'turn_not_started', 'ready_at' => BombPartyClock::toIso((string) $turn['ready_at'])];
            }

            // The bomb schedule is absolute: an expired turn is resolved here.
            if ($now > (string) $turn['hard_deadline_at']) {
                $this->resolveTurnLocked($room, $match, $turn, $now, 'timeout');

                return ['status' => 'turn_expired'];
            }

            $validation = $this->dictionary->validateAnswer($word, (string) $turn['prompt'], $language, (int) $match['id']);
            if (!$validation['valid']) {
                return [
                    'status' => 'invalid_word',
                    'reason' => (string) $validation['code'],
                    'remaining_ms' => $this->remainingMs($turn, $now),
                ];
            }

            try {
                $insert = $this->pdo->prepare(
                    'INSERT INTO bp_words (match_id, turn_id, player_id, word, client_action_id, created_at)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([(int) $match['id'], $turnId, $playerId, $word, $clientActionId, $now]);
            } catch (PDOException $exception) {
                if ($this->isDuplicateKey($exception)) {
                    return [
                        'status' => 'invalid_word',
                        'reason' => BombPartyDictionary::ERROR_ALREADY_USED,
                        'remaining_ms' => $this->remainingMs($turn, $now),
                    ];
                }

                throw $exception;
            }

            $complete = $this->pdo->prepare(
                'UPDATE bp_turns SET status = \'completed\', resolution = \'word\', resolved_at = ?
                 WHERE id = ? AND status = \'active\''
            );
            $complete->execute([$now, $turnId]);

            $this->pdo->prepare(
                'UPDATE bp_match_players SET words_valid = words_valid + 1 WHERE match_id = ? AND player_id = ?'
            )->execute([(int) $match['id'], $playerId]);

            $next = $this->advanceAfterTurn($room, $match, $turn, $now);

            return [
                'status' => 'accepted',
                'word' => $word,
                'turn_id' => $next['turn_id'] ?? null,
                'match_id' => (int) $match['id'],
            ];
        });
    }

    // -----------------------------------------------------------------
    // Lazy timeout resolution
    // -----------------------------------------------------------------

    /**
     * Resolve an overdue turn or expire an over-limit match.
     *
     * Only one overdue turn is settled per transaction so a late return can
     * never cascade into a chain of eliminations.
     *
     * @return array<string, mixed>
     */
    public function resolveDueTurn(int $roomId, string $now): array
    {
        $room = $this->findRoomById($roomId);
        if ($room === null || $room['status'] !== 'playing') {
            return ['status' => 'not_playing'];
        }

        $match = $this->findMatchById((int) ($room['active_match_id'] ?? 0));
        if ($match === null || $match['status'] !== 'playing') {
            return ['status' => 'not_playing'];
        }

        if ($now >= (string) $match['expires_at']) {
            return $this->expireMatch($roomId, $now);
        }

        $turn = $this->findTurnById((int) ($match['current_turn_id'] ?? 0));
        if ($turn === null || $turn['status'] !== 'active') {
            return ['status' => 'no_due_turn'];
        }
        if ($now <= (string) $turn['hard_deadline_at']) {
            return ['status' => 'not_due'];
        }

        return $this->transaction(function () use ($roomId, $now): array {
            $room = $this->lockRoomById($roomId);
            if ($room === null || $room['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $match = $this->lockMatchById((int) ($room['active_match_id'] ?? 0));
            if ($match === null || $match['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }
            if ($now >= (string) $match['expires_at']) {
                $this->finishExpiredMatchLocked($room, $match, $now);

                return ['status' => 'match_expired'];
            }

            $turn = $this->lockTurnById((int) ($match['current_turn_id'] ?? 0));
            if ($turn === null || $turn['status'] !== 'active') {
                return ['status' => 'already_resolved'];
            }
            if ($now <= (string) $turn['hard_deadline_at']) {
                return ['status' => 'not_due'];
            }

            $this->resolveTurnLocked($room, $match, $turn, $now, 'timeout');

            return ['status' => 'resolved', 'turn_id' => (int) $turn['id']];
        });
    }

    /**
     * Finish a match that passed its absolute time limit.
     *
     * Players still alive are ranked by lives remaining, then valid words
     * scored, then seat order. The top-ranked player wins; the rest are placed
     * behind them. This replaces the old silent abandon so a long, healthy
     * match always ends with a visible winner and a normal rematch flow.
     *
     * @return array<string, mixed>
     */
    public function expireMatch(int $roomId, string $now): array
    {
        return $this->transaction(function () use ($roomId, $now): array {
            $room = $this->lockRoomById($roomId);
            if ($room === null || $room['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $match = $this->lockMatchById((int) ($room['active_match_id'] ?? 0));
            if ($match === null || $match['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $this->finishExpiredMatchLocked($room, $match, $now);

            return ['status' => 'match_expired'];
        });
    }

    // -----------------------------------------------------------------
    // Leaving and closing during a match
    // -----------------------------------------------------------------

    /**
     * Forfeit: the player leaves the room while a match is running.
     *
     * @return array<string, mixed>
     */
    public function leaveDuringMatch(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'left', 'room_closed' => true];
            }
            if (in_array($room['status'], ['finished', 'abandoned', 'expired'], true)) {
                return ['status' => 'left', 'room_closed' => true];
            }
            if ($room['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $match = $this->lockMatchById((int) ($room['active_match_id'] ?? 0));
            if ($match === null || $match['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $membership = $this->lockMembership((int) $room['id'], $playerId);
            if ($membership === null || $membership['status'] === 'left') {
                return ['status' => 'left', 'room_closed' => false];
            }

            $isHost = (int) $room['host_player_id'] === $playerId;

            // External spectators are not match participants: they simply leave.
            if ((string) $membership['role'] === 'spectator') {
                $this->pdo->prepare('UPDATE bp_room_players SET status = \'left\' WHERE id = ?')
                    ->execute([(int) $membership['id']]);
                if ($isHost) {
                    $this->transferHost((int) $room['id']);
                }
                $this->bumpStateVersion((int) $room['id']);

                return ['status' => 'left', 'room_closed' => false];
            }

            // Only an alive participant forfeits. An already-eliminated player
            // (now a spectator) leaves without touching the match state.
            $participant = $this->pdo->prepare(
                'SELECT status FROM bp_match_players WHERE match_id = ? AND player_id = ? LIMIT 1'
            );
            $participant->execute([(int) $match['id'], $playerId]);
            $participantStatus = $participant->fetchColumn();
            if ($participantStatus === false || (string) $participantStatus !== 'alive') {
                $this->pdo->prepare('UPDATE bp_room_players SET status = \'left\' WHERE id = ?')
                    ->execute([(int) $membership['id']]);
                if ($isHost) {
                    $this->transferHost((int) $room['id']);
                }
                $this->bumpStateVersion((int) $room['id']);

                return ['status' => 'left', 'room_closed' => false];
            }

            $this->pdo->prepare('UPDATE bp_room_players SET status = \'left\' WHERE id = ?')
                ->execute([(int) $membership['id']]);

            $aliveCount = (int) $match['alive_count'];
            $eliminated = $this->pdo->prepare(
                'UPDATE bp_match_players
                 SET status = \'eliminated\', lives_remaining = 0, placement = ?, eliminated_reason = \'left\', eliminated_at = ?
                 WHERE match_id = ? AND player_id = ? AND status = \'alive\''
            );
            $eliminated->execute([$aliveCount, $now, (int) $match['id'], $playerId]);

            $turn = $this->lockTurnById((int) ($match['current_turn_id'] ?? 0));
            $turnSkipped = false;
            if ($turn !== null && $turn['status'] === 'active' && (int) $turn['player_id'] === $playerId) {
                $this->pdo->prepare(
                    'UPDATE bp_turns SET status = \'skipped\', resolution = \'left\', resolved_at = ?
                     WHERE id = ? AND status = \'active\''
                )->execute([$now, (int) $turn['id']]);
                $turnSkipped = true;
            }

            $this->pdo->prepare('UPDATE bp_matches SET alive_count = alive_count - 1 WHERE id = ?')
                ->execute([(int) $match['id']]);

            if ($isHost) {
                $this->transferHost((int) $room['id']);
            }

            if ($aliveCount - 1 <= 1) {
                $this->finishMatchLocked($room, $match, $now);
            } elseif ($turnSkipped && $turn !== null) {
                $this->createNextTurnLocked($room, $match, $turn, $now);
            }

            $this->bumpStateVersion((int) $room['id']);

            return ['status' => 'left', 'room_closed' => false];
        });
    }

    /**
     * Host closes the room while a match is running: the match is abandoned.
     *
     * @return array<string, mixed>
     */
    public function closeDuringMatch(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if ((int) $room['host_player_id'] !== $playerId) {
                return ['status' => 'not_host'];
            }
            if (in_array($room['status'], ['finished', 'abandoned', 'expired'], true)) {
                return ['status' => 'already_closed'];
            }
            if ($room['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $match = $this->lockMatchById((int) ($room['active_match_id'] ?? 0));
            if ($match === null || $match['status'] !== 'playing') {
                return ['status' => 'not_playing'];
            }

            $this->abandonMatchLocked($room, $match, $now);

            return ['status' => 'closed'];
        });
    }

    // -----------------------------------------------------------------
    // Rematch (Phase 4.9d)
    // -----------------------------------------------------------------

    /**
     * Whether a rematch request window is currently open for the room.
     *
     * @param array<string, mixed> $room
     */
    public function rematchPending(array $room, string $now): bool
    {
        $expiresAt = $room['rematch_expires_at'] ?? null;

        return $expiresAt !== null && (string) $expiresAt > $now;
    }

    /**
     * Host opens (or idempotently refreshes) a rematch window for a finished
     * room. Readiness of every eligible player is reset when the window is
     * first opened; a refresh keeps existing readiness and only extends the
     * deadline.
     *
     * @return array<string, mixed>
     */
    public function requestRematch(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if (in_array($room['status'], ['abandoned', 'expired'], true)) {
                return ['status' => 'room_closed'];
            }
            if ((int) $room['host_player_id'] !== $playerId) {
                return ['status' => 'not_host'];
            }
            if ($room['status'] !== 'finished') {
                return ['status' => 'match_not_finished'];
            }
            if (BombPartyClock::isBefore((string) $room['expires_at'], $now)) {
                return ['status' => 'room_closed'];
            }

            $ttl = (int) BombPartyConfig::get('rematch.ttl_seconds', 60);
            $newExpiry = BombPartyClock::addSeconds($now, $ttl);

            if ($this->rematchPending($room, $now)) {
                $this->pdo->prepare(
                    'UPDATE bp_rooms SET rematch_expires_at = ?, state_version = state_version + 1 WHERE id = ?'
                )->execute([$newExpiry, (int) $room['id']]);

                return ['status' => 'ok', 'refreshed' => true];
            }

            $eligible = $this->eligiblePlayers((int) $room['id']);
            $min = (int) BombPartyConfig::get('limits.min_players_to_start', 2);
            if (count($eligible) < $min) {
                return ['status' => 'invalid_player_count', 'players' => count($eligible)];
            }

            $this->pdo->prepare(
                'UPDATE bp_room_players SET ready = 0 WHERE room_id = ? AND role = \'player\' AND status <> \'left\''
            )->execute([(int) $room['id']]);

            $this->pdo->prepare(
                'UPDATE bp_rooms SET rematch_expires_at = ?, state_version = state_version + 1 WHERE id = ?'
            )->execute([$newExpiry, (int) $room['id']]);

            return ['status' => 'ok', 'refreshed' => false];
        });
    }

    /**
     * A player declares (or withdraws) rematch readiness. When every eligible
     * player is ready the next match is created automatically in the same room.
     *
     * @return array<string, mixed>
     */
    public function readyForRematch(int $playerId, string $code, bool $ready, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $ready, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if (in_array($room['status'], ['abandoned', 'expired'], true)) {
                return ['status' => 'room_closed'];
            }
            if ($room['status'] !== 'finished' || !$this->rematchPending($room, $now)) {
                return ['status' => 'rematch_not_pending'];
            }

            $membership = $this->lockMembership((int) $room['id'], $playerId);
            if ($membership === null || $membership['status'] === 'left') {
                return ['status' => 'not_member'];
            }
            if ($membership['role'] !== 'player') {
                return ['status' => 'not_player'];
            }

            $current = (int) $membership['ready'] === 1;
            if ($current !== $ready) {
                $this->pdo->prepare('UPDATE bp_room_players SET ready = ? WHERE id = ?')
                    ->execute([$ready ? 1 : 0, (int) $membership['id']]);
                $this->bumpStateVersion((int) $room['id']);
            }

            if (!$ready) {
                return ['status' => 'ok', 'ready' => false];
            }

            $eligible = $this->eligiblePlayers((int) $room['id']);
            $allReady = $eligible !== [] && count($eligible) >= (int) BombPartyConfig::get('limits.min_players_to_start', 2);
            foreach ($eligible as $candidate) {
                if ((int) $candidate['ready'] !== 1) {
                    $allReady = false;
                    break;
                }
            }

            if ($allReady) {
                $started = $this->startRematchLocked($room, $now);
                if ($started === 'started') {
                    return ['status' => 'started'];
                }
            }

            return ['status' => 'ok', 'ready' => true];
        });
    }

    /**
     * Create the next match in a finished room. The previous match, its turns,
     * words and statistics are left untouched; the new match gets fresh rows.
     *
     * @param array<string, mixed> $room  locked room row
     */
    private function startRematchLocked(array $room, string $now): string
    {
        $roomId = (int) $room['id'];
        $eligible = $this->eligiblePlayers($roomId);
        $count = count($eligible);
        $min = (int) BombPartyConfig::get('limits.min_players_to_start', 2);
        if ($count < $min) {
            return 'invalid_player_count';
        }
        foreach ($eligible as $candidate) {
            if ((int) $candidate['ready'] !== 1) {
                return 'not_all_ready';
            }
        }

        $settings = $this->settingsSnapshot($room);
        $expiresAt = BombPartyClock::addSeconds($now, (int) BombPartyConfig::get('match.max_match_seconds', 3600));

        $stmt = $this->pdo->prepare(
            'INSERT INTO bp_matches
                (room_id, status, current_turn_id, current_player_id, alive_count, turn_count,
                 winner_player_id, settings_json, started_at, expires_at)
             VALUES (?, \'playing\', NULL, NULL, ?, 0, NULL, ?, ?, ?)'
        );
        $stmt->execute([$roomId, $count, (string) json_encode($settings), $now, $expiresAt]);
        $matchId = (int) $this->pdo->lastInsertId();

        $startingLives = BombPartyConfig::startingLives();
        foreach ($eligible as $candidate) {
            $this->pdo->prepare(
                'INSERT INTO bp_match_players
                    (match_id, player_id, seat_no, status, placement, eliminated_reason, words_valid, lives_remaining, eliminated_at, created_at)
                 VALUES (?, ?, ?, \'alive\', NULL, NULL, 0, ?, NULL, ?)'
            )->execute([$matchId, (int) $candidate['player_id'], (int) $candidate['seat_no'], $startingLives, $now]);
        }

        $firstPlayerId = $this->pickFirstPlayerId($eligible);
        $turn = $this->createTurn(
            $matchId,
            1,
            $firstPlayerId,
            $now,
            (int) BombPartyConfig::get('timer.countdown_ms', 5000),
            BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT))
        );

        $this->pdo->prepare(
            'UPDATE bp_matches SET current_turn_id = ?, current_player_id = ?, turn_count = 1 WHERE id = ?'
        )->execute([(int) $turn['id'], $firstPlayerId, $matchId]);

        $this->pdo->prepare(
            'UPDATE bp_rooms
             SET status = \'playing\', active_match_id = ?, rematch_expires_at = NULL, expires_at = ?, state_version = state_version + 1
             WHERE id = ?'
        )->execute([$matchId, $expiresAt, $roomId]);

        return 'started';
    }

    /**
     * Players eligible for a rematch: role player, not left.
     *
     * @return array<int, array<string, mixed>>
     */
    private function eligiblePlayers(int $roomId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT player_id, seat_no, ready FROM bp_room_players
             WHERE room_id = ? AND role = \'player\' AND status <> \'left\'
             ORDER BY seat_no ASC'
        );
        $stmt->execute([$roomId]);

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $room
     * @return array<string, mixed>
     */
    private function buildRematchState(array $room, string $now, $youId): array
    {
        if (!$this->rematchPending($room, $now)) {
            return [
                'pending' => false,
                'expires_at' => null,
                'ready_count' => 0,
                'eligible_count' => 0,
                'you_ready' => false,
            ];
        }

        $eligible = $this->eligiblePlayers((int) $room['id']);
        $readyCount = 0;
        $youReady = false;
        foreach ($eligible as $candidate) {
            if ((int) $candidate['ready'] === 1) {
                $readyCount++;
                if ($youId !== null && (int) $candidate['player_id'] === (int) $youId) {
                    $youReady = true;
                }
            }
        }

        return [
            'pending' => true,
            'expires_at' => BombPartyClock::toIso((string) $room['rematch_expires_at']),
            'ready_count' => $readyCount,
            'eligible_count' => count($eligible),
            'you_ready' => $youReady,
        ];
    }

    // -----------------------------------------------------------------
    // State
    // -----------------------------------------------------------------

    /**
     * Attach match information to a room state payload.
     *
     * @param array<string, mixed> $state
     * @param array<string, mixed> $room
     * @return array<string, mixed>
     */
    public function enrichState(array $state, array $room, string $now): array
    {
        $matchId = (int) ($room['active_match_id'] ?? 0);
        if ($matchId <= 0) {
            return $state;
        }

        $match = $this->findMatchById($matchId);
        if ($match === null) {
            return $state;
        }

        $matchPlayers = $this->getMatchPlayers($matchId);
        $byPlayer = [];
        foreach ($matchPlayers as $matchPlayer) {
            $byPlayer[(int) $matchPlayer['player_id']] = $matchPlayer;
        }

        $turn = null;
        if ((int) ($match['current_turn_id'] ?? 0) > 0) {
            $turn = $this->findTurnById((int) $match['current_turn_id']);
        }

        $currentPlayerId = (int) ($match['current_player_id'] ?? 0);

        foreach ($state['players'] as $index => $player) {
            $playerId = (int) $player['player_id'];
            if (!isset($byPlayer[$playerId])) {
                continue;
            }

            $matchPlayer = $byPlayer[$playerId];
            $state['players'][$index]['status'] = (string) $matchPlayer['status'];
            $state['players'][$index]['words_valid'] = (int) $matchPlayer['words_valid'];
            $state['players'][$index]['lives_remaining'] = (int) $matchPlayer['lives_remaining'];
            $state['players'][$index]['placement'] = $matchPlayer['placement'] !== null
                ? (int) $matchPlayer['placement']
                : null;
            $state['players'][$index]['eliminated_reason'] = $matchPlayer['eliminated_reason'] !== null
                ? (string) $matchPlayer['eliminated_reason']
                : null;
            $state['players'][$index]['is_current'] = $currentPlayerId > 0 && $playerId === $currentPlayerId;
        }

        if (isset($state['you']['player_id'])) {
            $youId = (int) $state['you']['player_id'];
            if (isset($byPlayer[$youId])) {
                $state['you']['status'] = (string) $byPlayer[$youId]['status'];
                $state['you']['words_valid'] = (int) $byPlayer[$youId]['words_valid'];
                $state['you']['lives_remaining'] = (int) $byPlayer[$youId]['lives_remaining'];
                $state['you']['placement'] = $byPlayer[$youId]['placement'] !== null
                    ? (int) $byPlayer[$youId]['placement']
                    : null;
            }
        }

        $firstTurnStmt = $this->pdo->prepare(
            'SELECT player_id FROM bp_turns WHERE match_id = ? AND turn_no = 1 LIMIT 1'
        );
        $firstTurnStmt->execute([$matchId]);
        $firstPlayerId = $firstTurnStmt->fetchColumn();
        $firstPlayerId = $firstPlayerId !== false ? (int) $firstPlayerId : null;

        $settings = json_decode((string) ($match['settings_json'] ?? ''), true);
        $startingLives = is_array($settings) && isset($settings['starting_lives'])
            ? (int) $settings['starting_lives']
            : BombPartyConfig::startingLives();

        $state['match'] = [
            'id' => (int) $match['id'],
            'status' => (string) $match['status'],
            'turn_no' => (int) $match['turn_count'],
            'turn_id' => $turn !== null ? (int) $turn['id'] : null,
            'is_first_turn' => $turn !== null && (int) $turn['turn_no'] === 1,
            'first_player_id' => $firstPlayerId,
            'current_player_id' => $currentPlayerId > 0 ? $currentPlayerId : null,
            'prompt' => $turn !== null && $turn['status'] === 'active' ? (string) $turn['prompt'] : null,
            'turn_status' => $turn !== null ? (string) $turn['status'] : null,
            'ready_at' => $turn !== null ? BombPartyClock::toIso((string) $turn['ready_at']) : null,
            'bomb_deadline_at' => $turn !== null ? BombPartyClock::toIso((string) $turn['bomb_deadline_at']) : null,
            'fuse_ms' => $turn !== null ? (int) $turn['fuse_ms'] : null,
            'current_streak' => ($turn !== null && $turn['status'] === 'active' && $currentPlayerId > 0)
                ? $this->currentStreak($matchId, $currentPlayerId)
                : 0,
            'starting_lives' => $startingLives,
            'alive_count' => (int) $match['alive_count'],
            'match_expires_at' => BombPartyClock::toIso((string) $match['expires_at']),
            'winner_player_id' => $match['winner_player_id'] !== null ? (int) $match['winner_player_id'] : null,
        ];

        $words = [];
        foreach ($this->getRecentWords($matchId, 20) as $word) {
            $words[] = [
                'word' => (string) $word['word'],
                'player_id' => (int) $word['player_id'],
                'nickname' => (string) $word['nickname'],
                'created_at' => BombPartyClock::toIso((string) $word['created_at']),
            ];
        }
        $state['words'] = $words;

        $state['result'] = $this->buildResult($match, $matchPlayers);

        $youId = isset($state['you']['player_id']) ? (int) $state['you']['player_id'] : null;
        $state['rematch'] = $this->buildRematchState($room, $now, $youId);

        return $state;
    }

    /**
     * Poll interval for a member while a match is running.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $membership
     */
    public function pollIntervalFor(array $room, array $membership, string $now): ?int
    {
        if (!in_array($room['status'], ['playing', 'finished'], true)) {
            return null;
        }

        $matchId = (int) ($room['active_match_id'] ?? 0);
        if ($matchId <= 0) {
            return null;
        }

        $match = $this->findMatchById($matchId);
        if ($match === null) {
            return null;
        }

        if ($match['status'] !== 'playing') {
            return 0;
        }

        if ($membership['role'] === 'spectator') {
            return (int) BombPartyConfig::get('poll.spectator_ms', 12000);
        }

        $stmt = $this->pdo->prepare(
            'SELECT status FROM bp_match_players WHERE match_id = ? AND player_id = ? LIMIT 1'
        );
        $stmt->execute([$matchId, (int) $membership['player_id']]);
        $status = $stmt->fetchColumn();

        if ($status === false || (string) $status !== 'alive') {
            return (int) BombPartyConfig::get('poll.spectator_ms', 12000);
        }

        if ((int) ($match['current_player_id'] ?? 0) === (int) $membership['player_id']) {
            return (int) BombPartyConfig::get('poll.current_ms', 2000);
        }

        return (int) BombPartyConfig::get('poll.waiting_ms', 4000);
    }

    /**
     * @param array<string, mixed> $match
     * @param array<int, array<string, mixed>> $matchPlayers
     * @return array<string, mixed>|null
     */
    private function buildResult(array $match, array $matchPlayers): ?array
    {
        if (!in_array($match['status'], ['finished', 'abandoned'], true)) {
            return null;
        }

        $players = [];
        foreach ($matchPlayers as $matchPlayer) {
            $players[] = [
                'player_id' => (int) $matchPlayer['player_id'],
                'nickname' => (string) $matchPlayer['nickname'],
                'seat_no' => (int) $matchPlayer['seat_no'],
                'status' => (string) $matchPlayer['status'],
                'placement' => $matchPlayer['placement'] !== null ? (int) $matchPlayer['placement'] : null,
                'eliminated_reason' => $matchPlayer['eliminated_reason'] !== null
                    ? (string) $matchPlayer['eliminated_reason']
                    : null,
                'words_valid' => (int) $matchPlayer['words_valid'],
                'lives_remaining' => (int) $matchPlayer['lives_remaining'],
            ];
        }

        return [
            'status' => (string) $match['status'],
            'winner_player_id' => $match['winner_player_id'] !== null ? (int) $match['winner_player_id'] : null,
            'finished_at' => $match['finished_at'] !== null ? BombPartyClock::toIso((string) $match['finished_at']) : null,
            'players' => $players,
        ];
    }

    // -----------------------------------------------------------------
    // Internals
    // -----------------------------------------------------------------

    /**
     * Resolve the active turn as timed out: lose one life and either continue,
     * eliminate the player at zero lives, and create the next turn/finish match.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $match
     * @param array<string, mixed> $turn
     */
    private function resolveTurnLocked(array $room, array $match, array $turn, string $now, string $reason): void
    {
        $expired = $this->pdo->prepare(
            'UPDATE bp_turns SET status = \'expired\', resolution = ?, resolved_at = ?
             WHERE id = ? AND status = \'active\''
        );
        $expired->execute([$reason, $now, (int) $turn['id']]);
        if ($expired->rowCount() !== 1) {
            // Another request already resolved this turn.
            return;
        }

        $participantStmt = $this->pdo->prepare(
            'SELECT status, lives_remaining FROM bp_match_players
             WHERE match_id = ? AND player_id = ? FOR UPDATE'
        );
        $participantStmt->execute([(int) $match['id'], (int) $turn['player_id']]);
        $participant = $participantStmt->fetch();
        if (!is_array($participant) || (string) $participant['status'] !== 'alive') {
            // Defensive: an already-eliminated participant cannot lose lives.
            $this->createNextTurnLocked($room, $match, $turn, $now);
            $this->bumpStateVersion((int) $room['id']);

            return;
        }

        $currentLives = max(0, (int) $participant['lives_remaining']);
        $newLives = max(0, $currentLives - 1);

        if ($newLives > 0) {
            // One timeout costs one life; the player remains alive and the turn
            // advances to the next alive player.
            $this->pdo->prepare(
                'UPDATE bp_match_players
                 SET lives_remaining = ?
                 WHERE match_id = ? AND player_id = ? AND status = \'alive\''
            )->execute([$newLives, (int) $match['id'], (int) $turn['player_id']]);

            $this->createNextTurnLocked($room, $match, $turn, $now);
            $this->bumpStateVersion((int) $room['id']);

            return;
        }

        $aliveCount = (int) $match['alive_count'];
        $eliminatedAt = (string) $turn['bomb_deadline_at'];

        $this->pdo->prepare(
            'UPDATE bp_match_players
             SET lives_remaining = 0, status = \'eliminated\', placement = ?, eliminated_reason = \'timeout\', eliminated_at = ?
             WHERE match_id = ? AND player_id = ? AND status = \'alive\''
        )->execute([$aliveCount, $eliminatedAt, (int) $match['id'], (int) $turn['player_id']]);

        $this->pdo->prepare(
            'UPDATE bp_room_players SET status = \'eliminated\'
             WHERE room_id = ? AND player_id = ? AND status <> \'left\''
        )->execute([(int) $room['id'], (int) $turn['player_id']]);

        $this->pdo->prepare('UPDATE bp_matches SET alive_count = alive_count - 1 WHERE id = ?')
            ->execute([(int) $match['id']]);

        if ($aliveCount - 1 <= 1) {
            $this->finishMatchLocked($room, $match, $now);
        } else {
            $this->createNextTurnLocked($room, $match, $turn, $now);
        }

        $this->bumpStateVersion((int) $room['id']);
    }

    /**
     * Create the next turn after a resolved turn, or finish the match.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $match
     * @param array<string, mixed> $turn
     * @return array{turn_id?: int}
     */
    private function advanceAfterTurn(array $room, array $match, array $turn, string $now): array
    {
        $alive = $this->alivePlayerIds((int) $match['id']);

        if (count($alive) <= 1) {
            $this->finishMatchLocked($room, $match, $now);

            return [];
        }

        $next = $this->createNextTurnLocked($room, $match, $turn, $now);

        return $next;
    }

    /**
     * Create the next turn for the alive player after the given one.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $match
     * @param array<string, mixed> $turn
     * @return array{turn_id?: int}
     */
    private function createNextTurnLocked(array $room, array $match, array $turn, string $now): array
    {
        $nextPlayerId = $this->nextAlivePlayer((int) $match['id'], (int) $turn['player_id']);
        if ($nextPlayerId === null) {
            return [];
        }

        $createdAt = BombPartyClock::monotonicAfter($now, (string) $turn['created_at']);
        $newTurn = $this->createTurn(
            (int) $match['id'],
            (int) $match['turn_count'] + 1,
            $nextPlayerId,
            $createdAt,
            0, // Phase 9E-2: turn 2+ starts answering immediately (no handoff countdown).
            BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT))
        );

        $this->pdo->prepare(
            'UPDATE bp_matches SET current_turn_id = ?, current_player_id = ?, turn_count = turn_count + 1 WHERE id = ?'
        )->execute([(int) $newTurn['id'], $nextPlayerId, (int) $match['id']]);

        $this->bumpStateVersion((int) $room['id']);

        return ['turn_id' => (int) $newTurn['id']];
    }

    /**
     * Insert a turn with its complete bomb schedule.
     *
     * @return array<string, mixed>
     */
    private function createTurn(int $matchId, int $turnNo, int $playerId, string $createdAt, int $handoffMs, string $language): array
    {
        $language = BombPartyLanguage::assertValid($language);
        $fuseMin = (int) BombPartyConfig::get('timer.fuse_min_ms', 15000);
        $fuseMax = (int) BombPartyConfig::get('timer.fuse_max_ms', 28000);
        $streakStep = max(0, (int) BombPartyConfig::get('timer.streak_step_ms', 1500));
        $streakMin = max(1, (int) BombPartyConfig::get('timer.streak_min_fuse_ms', 6000));
        $grace = (int) BombPartyConfig::get('timer.network_grace_ms', 500);

        $baseFuseMs = random_int($fuseMin, $fuseMax);
        $streak = $this->currentStreak($matchId, $playerId);
        $reduction = min($streak * $streakStep, max(0, $baseFuseMs - $streakMin));
        $fuseMs = max($streakMin, $baseFuseMs - $reduction);
        $readyAt = BombPartyClock::addMilliseconds($createdAt, $handoffMs);
        $bombDeadline = BombPartyClock::addMilliseconds($readyAt, $fuseMs);
        $hardDeadline = BombPartyClock::addMilliseconds($bombDeadline, $grace);

        $prompt = $this->selectPrompt($matchId, $language);

        $stmt = $this->pdo->prepare(
            'INSERT INTO bp_turns
                (match_id, turn_no, player_id, prompt, status, created_at, ready_at, fuse_ms,
                 bomb_deadline_at, hard_deadline_at, resolved_at, resolution)
             VALUES (?, ?, ?, ?, \'active\', ?, ?, ?, ?, ?, NULL, NULL)'
        );
        $stmt->execute([
            $matchId,
            $turnNo,
            $playerId,
            $prompt,
            $createdAt,
            $readyAt,
            $fuseMs,
            $bombDeadline,
            $hardDeadline,
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'match_id' => $matchId,
            'turn_no' => $turnNo,
            'player_id' => $playerId,
            'prompt' => $prompt,
            'created_at' => $createdAt,
            'ready_at' => $readyAt,
            'fuse_ms' => $fuseMs,
            'bomb_deadline_at' => $bombDeadline,
            'hard_deadline_at' => $hardDeadline,
        ];
    }

    /**
     * Consecutive valid answers by a player in this match, counting back from
     * their most recent resolved turn. A timeout skips/breaks the streak.
     */
    private function currentStreak(int $matchId, int $playerId): int
    {
        if ($matchId <= 0 || $playerId <= 0) {
            return 0;
        }

        $stmt = $this->pdo->prepare(
            'SELECT resolution FROM bp_turns
             WHERE match_id = ? AND player_id = ? AND resolved_at IS NOT NULL
             ORDER BY turn_no DESC, id DESC
             LIMIT 1000'
        );
        $stmt->execute([$matchId, $playerId]);

        $streak = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $resolution) {
            if ((string) $resolution !== 'word') {
                break;
            }
            $streak++;
        }

        return $streak;
    }

    /**
     * Pick an active prompt that was not used yet in this match.
     *
     * Phase 9E-2 balancing: only prompts curated as active (total >= 30 and
     * common >= 8 at seed time) are eligible. Length selection follows the
     * configured 2/3-letter mix so matches do not monotonously produce only
     * the most common 3-letter combinations. Used prompts are avoided within
     * the same match; the fallback is the highest-count active prompt.
     */
    private function selectPrompt(int $matchId, string $language): string
    {
        $language = BombPartyLanguage::assertValid($language);
        $min = (int) BombPartyConfig::get('lexicon.min_prompt_word_count', 30);

        $usedStmt = $this->pdo->prepare('SELECT prompt FROM bp_turns WHERE match_id = ?');
        $usedStmt->execute([$matchId]);
        $used = array_values(array_unique(array_map('strval', $usedStmt->fetchAll(PDO::FETCH_COLUMN))));

        $lengths = array_values(array_map('intval', (array) BombPartyConfig::get('lexicon.prompt_lengths', [2, 3])));
        $mix = array_values(array_map('intval', (array) BombPartyConfig::get('lexicon.prompt_mix_percent', [70, 30])));
        $chosenLength = null;
        if ($lengths !== []) {
            $weighted = [];
            $totalWeight = 0;
            foreach ($lengths as $index => $length) {
                $weight = max(0, (int) ($mix[$index] ?? 0));
                if ($length > 0 && $weight > 0) {
                    $weighted[] = ['length' => $length, 'weight' => $weight];
                    $totalWeight += $weight;
                }
            }
            if ($totalWeight > 0) {
                $roll = random_int(1, $totalWeight);
                $running = 0;
                foreach ($weighted as $entry) {
                    $running += $entry['weight'];
                    if ($roll <= $running) {
                        $chosenLength = $entry['length'];
                        break;
                    }
                }
            }
        }

        $query = function (?int $length) use ($min, $used, $language): ?string {
            $sql = 'SELECT prompt FROM bp_prompts WHERE is_active = 1 AND word_count >= ? AND language = ?';
            $params = [$min, $language];
            if ($length !== null) {
                $sql .= ' AND LENGTH(prompt) = ?';
                $params[] = $length;
            }
            if ($used !== []) {
                $placeholders = implode(',', array_fill(0, count($used), '?'));
                $sql .= ' AND prompt NOT IN (' . $placeholders . ')';
                $params = array_merge($params, $used);
            }
            $sql .= ' ORDER BY RAND() LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $prompt = $stmt->fetchColumn();

            return is_string($prompt) ? $prompt : null;
        };

        $prompt = $query($chosenLength);
        if ($prompt !== null) {
            return $prompt;
        }

        // Requested length exhausted: try any unconsumed eligible active prompt.
        $prompt = $query(null);
        if ($prompt !== null) {
            return $prompt;
        }

        // Every eligible active prompt was used already: reuse the widest one.
        $stmt = $this->pdo->prepare(
            'SELECT prompt FROM bp_prompts WHERE is_active = 1 AND word_count >= ? AND language = ? ORDER BY word_count DESC, prompt ASC LIMIT 1'
        );
        $stmt->execute([$min, $language]);
        $prompt = $stmt->fetchColumn();

        return is_string($prompt) ? $prompt : 'an';
    }

    /**
     * Finish the match: the last player standing wins.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $match
     */
    private function finishMatchLocked(array $room, array $match, string $now): void
    {
        $alive = $this->alivePlayerIds((int) $match['id']);
        $winnerId = $alive[0] ?? null;

        if ($winnerId === null) {
            // Emergency fallback: no player left standing. Abandon without a winner.
            $this->abandonMatchLocked($room, $match, $now);

            return;
        }

        $this->pdo->prepare(
            'UPDATE bp_matches
             SET status = \'finished\', winner_player_id = ?, finished_at = ?, current_turn_id = NULL, current_player_id = NULL
             WHERE id = ?'
        )->execute([$winnerId, $now, (int) $match['id']]);

        $this->pdo->prepare(
            'UPDATE bp_match_players SET status = \'winner\', placement = 1 WHERE match_id = ? AND player_id = ?'
        )->execute([(int) $match['id'], $winnerId]);

        $this->updateStats((int) $match['id'], $now);

        $retention = (int) BombPartyConfig::get('room.finished_retention_seconds', 3600);
        $this->pdo->prepare(
            'UPDATE bp_rooms
             SET status = \'finished\', expires_at = ?, state_version = state_version + 1
             WHERE id = ?'
        )->execute([BombPartyClock::addSeconds($now, $retention), (int) $room['id']]);
    }

    /**
     * Finish a match at its absolute time limit (see expireMatch()).
     *
     * The active turn is stopped with resolution `match_end`; alive players
     * are ranked by lives remaining, then valid words, then seat order. The
     * winner keeps their remaining lives; runner-ups are marked eliminated
     * with reason `timeout` and their final placement. If nobody is alive the
     * match falls back to a plain abandon.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $match
     */
    private function finishExpiredMatchLocked(array $room, array $match, string $now): void
    {
        $alive = $this->aliveRanking((int) $match['id']);
        if ($alive === []) {
            $this->abandonMatchLocked($room, $match, $now);

            return;
        }

        $turn = $this->lockTurnById((int) ($match['current_turn_id'] ?? 0));
        if ($turn !== null && $turn['status'] === 'active') {
            $this->pdo->prepare(
                'UPDATE bp_turns SET status = \'expired\', resolution = \'match_end\', resolved_at = ?
                 WHERE id = ? AND status = \'active\''
            )->execute([$now, (int) $turn['id']]);
        }

        $winnerId = (int) $alive[0]['player_id'];
        $winnerStmt = $this->pdo->prepare(
            'UPDATE bp_match_players
             SET status = \'winner\', placement = 1
             WHERE match_id = ? AND player_id = ?'
        );
        $runnerUpStmt = $this->pdo->prepare(
            'UPDATE bp_match_players
             SET status = \'eliminated\', placement = ?, eliminated_reason = \'timeout\',
                 lives_remaining = 0, eliminated_at = ?
             WHERE match_id = ? AND player_id = ? AND status = \'alive\''
        );
        $runnerUpRoomStmt = $this->pdo->prepare(
            'UPDATE bp_room_players SET status = \'eliminated\'
             WHERE room_id = ? AND player_id = ? AND status <> \'left\''
        );

        foreach ($alive as $index => $row) {
            $playerId = (int) $row['player_id'];
            if ($index === 0) {
                $winnerStmt->execute([(int) $match['id'], $playerId]);
            } else {
                $runnerUpStmt->execute([$index + 1, $now, (int) $match['id'], $playerId]);
                $runnerUpRoomStmt->execute([(int) $room['id'], $playerId]);
            }
        }

        $this->pdo->prepare(
            'UPDATE bp_matches
             SET status = \'finished\', alive_count = 1, winner_player_id = ?, finished_at = ?,
                 current_turn_id = NULL, current_player_id = NULL
             WHERE id = ?'
        )->execute([$winnerId, $now, (int) $match['id']]);

        $this->updateStats((int) $match['id'], $now);

        $retention = (int) BombPartyConfig::get('room.finished_retention_seconds', 3600);
        $this->pdo->prepare(
            'UPDATE bp_rooms
             SET status = \'finished\', expires_at = ?, state_version = state_version + 1
             WHERE id = ?'
        )->execute([BombPartyClock::addSeconds($now, $retention), (int) $room['id']]);
    }

    /**
     * Alive participants of a match ordered for a time-limit finish:
     * most lives remaining, then most valid words, then seat order.
     *
     * @return array<int, array<string, mixed>>
     */
    private function aliveRanking(int $matchId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT player_id, seat_no, lives_remaining, words_valid
             FROM bp_match_players
             WHERE match_id = ? AND status = \'alive\'
             ORDER BY lives_remaining DESC, words_valid DESC, seat_no ASC'
        );
        $stmt->execute([$matchId]);

        return $stmt->fetchAll();
    }

    /**
     * Abandon the match: no winner, no stats.
     *
     * @param array<string, mixed> $room
     * @param array<string, mixed> $match
     */
    private function abandonMatchLocked(array $room, array $match, string $now): void
    {
        $turn = $this->lockTurnById((int) ($match['current_turn_id'] ?? 0));
        if ($turn !== null && $turn['status'] === 'active') {
            $this->pdo->prepare(
                'UPDATE bp_turns SET status = \'expired\', resolution = \'match_end\', resolved_at = ?
                 WHERE id = ? AND status = \'active\''
            )->execute([$now, (int) $turn['id']]);
        }

        $this->pdo->prepare(
            'UPDATE bp_match_players
             SET status = \'eliminated\', lives_remaining = 0, placement = NULL, eliminated_reason = \'abandoned\', eliminated_at = ?
             WHERE match_id = ? AND status = \'alive\''
        )->execute([$now, (int) $match['id']]);

        $this->pdo->prepare(
            'UPDATE bp_matches
             SET status = \'abandoned\', alive_count = 0, winner_player_id = NULL, finished_at = ?, current_turn_id = NULL
             WHERE id = ?'
        )->execute([$now, (int) $match['id']]);

        $retention = (int) BombPartyConfig::get('room.finished_retention_seconds', 3600);
        $this->pdo->prepare(
            'UPDATE bp_rooms
             SET status = \'abandoned\', expires_at = ?, state_version = state_version + 1
             WHERE id = ?'
        )->execute([BombPartyClock::addSeconds($now, $retention), (int) $room['id']]);
    }

    /**
     * Update all-time statistics for the participants of a finished match.
     */
    private function updateStats(int $matchId, string $now): void
    {
        $participants = $this->getMatchPlayers($matchId);

        $stmt = $this->pdo->prepare(
            'INSERT INTO bp_player_stats
                (player_id, matches_played, wins, eliminations, words_valid, best_placement, updated_at)
             VALUES (?, 1, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                matches_played = matches_played + 1,
                wins = wins + VALUES(wins),
                eliminations = eliminations + VALUES(eliminations),
                words_valid = words_valid + VALUES(words_valid),
                best_placement = LEAST(COALESCE(best_placement, 255), VALUES(best_placement)),
                updated_at = VALUES(updated_at)'
        );

        foreach ($participants as $participant) {
            $placement = $participant['placement'] !== null ? (int) $participant['placement'] : null;
            if ($placement === null) {
                continue;
            }

            $isWinner = (string) $participant['status'] === 'winner';
            $stmt->execute([
                (int) $participant['player_id'],
                $isWinner ? 1 : 0,
                $isWinner ? 0 : 1,
                (int) $participant['words_valid'],
                $placement,
                $now,
            ]);
        }
    }

    /**
     * @return array<int, int>
     */
    private function alivePlayerIds(int $matchId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT player_id FROM bp_match_players WHERE match_id = ? AND status = \'alive\' ORDER BY seat_no ASC'
        );
        $stmt->execute([$matchId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * The next alive player in seat order, wrapping around.
     */
    private function nextAlivePlayer(int $matchId, int $currentPlayerId): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT player_id, seat_no FROM bp_match_players
             WHERE match_id = ? AND status = \'alive\' ORDER BY seat_no ASC'
        );
        $stmt->execute([$matchId]);
        $rows = $stmt->fetchAll();

        $currentSeat = null;
        foreach ($rows as $row) {
            if ((int) $row['player_id'] === $currentPlayerId) {
                $currentSeat = (int) $row['seat_no'];
            }
        }
        if ($currentSeat === null) {
            return $rows === [] ? null : (int) $rows[0]['player_id'];
        }

        foreach ($rows as $row) {
            if ((int) $row['seat_no'] > $currentSeat) {
                return (int) $row['player_id'];
            }
        }

        return (int) $rows[0]['player_id'];
    }

    /**
     * Active players of a room ordered by seat.
     *
     * @return array<int, array<string, mixed>>
     */
    private function activePlayers(int $roomId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT player_id, seat_no, ready FROM bp_room_players
             WHERE room_id = ? AND role = \'player\' AND status = \'active\'
             ORDER BY seat_no ASC'
        );
        $stmt->execute([$roomId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findWordByAction(int $playerId, string $clientActionId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, match_id, turn_id, word FROM bp_words WHERE player_id = ? AND client_action_id = ? LIMIT 1'
        );
        $stmt->execute([$playerId, $clientActionId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRoomByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRoomById(int $roomId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE id = ? LIMIT 1');
        $stmt->execute([$roomId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockRoomByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE code = ? FOR UPDATE');
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockRoomById(int $roomId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE id = ? FOR UPDATE');
        $stmt->execute([$roomId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockMatchById(int $matchId): ?array
    {
        if ($matchId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM bp_matches WHERE id = ? FOR UPDATE');
        $stmt->execute([$matchId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockTurnById(int $turnId): ?array
    {
        if ($turnId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM bp_turns WHERE id = ? FOR UPDATE');
        $stmt->execute([$turnId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockMembership(int $roomId, int $playerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM bp_room_players WHERE room_id = ? AND player_id = ? FOR UPDATE'
        );
        $stmt->execute([$roomId, $playerId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    private function transferHost(int $roomId): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT player_id FROM bp_room_players
             WHERE room_id = ? AND role = \'player\' AND status = \'active\'
             ORDER BY joined_at ASC, id ASC LIMIT 1'
        );
        $stmt->execute([$roomId]);
        $nextHost = $stmt->fetchColumn();

        if ($nextHost === false) {
            return;
        }

        $this->pdo->prepare('UPDATE bp_rooms SET host_player_id = ? WHERE id = ?')
            ->execute([(int) $nextHost, $roomId]);
    }

    private function bumpStateVersion(int $roomId): void
    {
        $this->pdo->prepare('UPDATE bp_rooms SET state_version = state_version + 1 WHERE id = ?')
            ->execute([$roomId]);
    }

    /**
     * Remaining milliseconds of the current fuse.
     *
     * @param array<string, mixed> $turn
     */
    private function remainingMs(array $turn, string $now): int
    {
        $deadline = (string) $turn['hard_deadline_at'];
        if ($deadline <= $now) {
            return 0;
        }

        return max(0, BombPartyClock::millisecondsBetween($now, $deadline));
    }

    /**
     * @return array<string, int>
     */
    private function settingsSnapshot(array $room): array
    {
        return [
            'handoff_ms' => (int) BombPartyConfig::get('timer.handoff_ms', 0),
            'countdown_ms' => (int) BombPartyConfig::get('timer.countdown_ms', 5000),
            'fuse_min_ms' => (int) BombPartyConfig::get('timer.fuse_min_ms', 15000),
            'fuse_max_ms' => (int) BombPartyConfig::get('timer.fuse_max_ms', 28000),
            'network_grace_ms' => (int) BombPartyConfig::get('timer.network_grace_ms', 500),
            'starting_lives' => BombPartyConfig::startingLives(),
            'max_match_seconds' => (int) BombPartyConfig::get('match.max_match_seconds', 3600),
            'language' => BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT)),
        ];
    }

    private function isDuplicateKey(PDOException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }

    private function isDeadlock(Throwable $exception): bool
    {
        if (!$exception instanceof PDOException) {
            return false;
        }

        return (string) ($exception->errorInfo[0] ?? '') === '40001'
            || (int) ($exception->errorInfo[1] ?? 0) === 1213;
    }

    /**
     * Run a callback inside a transaction with bounded deadlock retries.
     *
     * @param callable(): mixed $callback
     * @return mixed
     */
    private function transaction(callable $callback)
    {
        $attempt = 0;
        while (true) {
            $attempt++;
            $this->pdo->beginTransaction();
            try {
                $result = $callback();
                $this->pdo->commit();

                return $result;
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if ($attempt < 3 && $this->isDeadlock($exception)) {
                    usleep(random_int(50000, 150000));
                    continue;
                }

                throw $exception;
            }
        }
    }
}
