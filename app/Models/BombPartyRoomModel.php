<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\BombPartyClock;
use App\Helpers\BombPartyConfig;
use App\Helpers\BombPartyLanguage;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use Throwable;

/**
 * Bomb Party room and lobby persistence.
 *
 * Lock order for every membership mutation (documented in
 * docs/BOMB_PARTY_ARCHITECTURE.md section 6.8):
 *   players -> bp_rooms -> bp_matches -> bp_turns -> bp_match_players -> bp_words
 *
 * Lobby operations never touch bp_matches or later tables; the row in
 * bp_rooms is the serialization point per room.
 */
class BombPartyRoomModel
{
    private const UTC = 'UTC';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    // -----------------------------------------------------------------
    // Reads
    // -----------------------------------------------------------------

    /**
     * @return array<string, mixed>|null
     */
    public function findRoomByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);

        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Active membership (waiting/playing, not past expiry) for a player.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveMembership(int $playerId, string $now): ?array
    {
        $sql = '
            SELECT rp.id AS membership_id, rp.room_id, rp.player_id, rp.role, rp.status,
                   rp.ready, rp.seat_no, rp.joined_at,
                   r.id AS room_row_id, r.code, r.status AS room_status, r.expires_at, r.host_player_id
            FROM bp_room_players rp
            INNER JOIN bp_rooms r ON r.id = rp.room_id
            WHERE rp.player_id = :player_id
              AND rp.status <> \'left\'
              AND r.status IN (\'waiting\', \'playing\')
              AND r.expires_at > :now
            ORDER BY rp.id DESC
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':player_id' => $playerId, ':now' => $now]);

        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Members of a room, players first by seat then spectators.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMembers(int $roomId): array
    {
        $sql = '
            SELECT rp.player_id, rp.role, rp.status, rp.ready, rp.seat_no, rp.joined_at,
                   p.nickname
            FROM bp_room_players rp
            INNER JOIN players p ON p.id = rp.player_id
            WHERE rp.room_id = :room_id
              AND rp.status <> \'left\'
            ORDER BY (rp.role = \'spectator\') ASC, rp.seat_no ASC, rp.joined_at ASC, rp.player_id ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':room_id' => $roomId]);

        return $stmt->fetchAll();
    }

    /**
     * Count active players (role player, status active).
     */
    public function countActivePlayers(int $roomId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM bp_room_players WHERE room_id = ? AND role = \'player\' AND status = \'active\''
        );
        $stmt->execute([$roomId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count non-expired waiting or playing rooms for the runtime cap.
     */
    public function countActiveRooms(string $now): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM bp_rooms
             WHERE status IN (\'waiting\', \'playing\') AND expires_at > ?'
        );
        $stmt->execute([$now]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count active rooms with a locking/current read inside a transaction.
     *
     * A plain aggregate COUNT can use an older REPEATABLE READ snapshot after
     * waiting for the shared room-cap lock, allowing a concurrent creator to
     * be invisible. Locking rows avoids that stale-snapshot race.
     */
    private function countActiveRoomsForUpdate(string $now): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM bp_rooms
             WHERE status IN (\'waiting\', \'playing\') AND expires_at > ?
             FOR UPDATE'
        );
        $stmt->execute([$now]);

        return count($stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Count external spectators.
     */
    public function countSpectators(int $roomId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM bp_room_players WHERE room_id = ? AND role = \'spectator\' AND status <> \'left\''
        );
        $stmt->execute([$roomId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * List public waiting rooms that can still accept players.
     *
     * Returns rooms with status 'waiting', not past expiry, and with at least
     * one free player seat. Ordered by created_at DESC (newest first).
     * Host nickname is included for display. Sensitive fields (player IDs,
     * tokens) are never returned.
     *
     * @param int $limit Maximum number of rooms to return.
     * @return array<int, array<string, mixed>>
     */
    public function listWaitingRooms(int $limit = 20): array
    {
        $maxLimit = max(1, min(50, $limit));
        $now = request_now_db();

        $sql = '
            SELECT
                r.id,
                r.code,
                r.status,
                r.max_players,
                r.language,
                r.created_at,
                r.expires_at,
                p.nickname AS host_nickname,
                (
                    SELECT COUNT(*)
                    FROM bp_room_players rp
                    WHERE rp.room_id = r.id
                      AND rp.role = \'player\'
                      AND rp.status = \'active\'
                ) AS player_count
            FROM bp_rooms r
            INNER JOIN players p ON p.id = r.host_player_id
            WHERE r.status = \'waiting\'
              AND r.expires_at > ?
            HAVING player_count < r.max_players
            ORDER BY r.created_at DESC
            LIMIT ?
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$now, $maxLimit]);

        $rows = $stmt->fetchAll();
        $rooms = [];
        foreach ($rows as $row) {
            $rooms[] = [
                'id' => (int) $row['id'],
                'code' => (string) $row['code'],
                'status' => (string) $row['status'],
                'host_nickname' => (string) ($row['host_nickname'] ?? 'Host'),
                'player_count' => (int) ($row['player_count'] ?? 0),
                'max_players' => (int) $row['max_players'],
                'language' => BombPartyLanguage::assertValid((string) ($row['language'] ?? BombPartyLanguage::DEFAULT)),
            ];
        }

        return $rooms;
    }

    // -----------------------------------------------------------------
    // Mutations
    // -----------------------------------------------------------------

    /**
     * Create a room for the player, or report their existing active room.
     *
     * The active-room cap defaults to the current configuration. A caller may
     * provide an explicit positive cap for isolated test fixtures.
     *
     * @return array{status: string, code?: string}
     */
    public function createRoom(int $playerId, int $maxPlayers, string $now, ?int $maxActiveRooms = null, string $language = BombPartyLanguage::DEFAULT): array
    {
        $language = BombPartyLanguage::assertValid($language);
        $effectiveRoomCap = $maxActiveRooms ?? BombPartyConfig::activeRoomLimit();
        if ($effectiveRoomCap < 1) {
            throw new \InvalidArgumentException('maxActiveRooms must be at least 1.');
        }

        return $this->transaction(function () use ($playerId, $maxPlayers, $now, $effectiveRoomCap, $language): array {
            if (!$this->lockPlayer($playerId)) {
                return ['status' => 'player_missing'];
            }

            $existing = $this->findActiveMembership($playerId, $now);
            if ($existing !== null) {
                return ['status' => 'already_in_room', 'code' => (string) $existing['code']];
            }

            // Serialize the active-room cap through the stable Bomb Party game
            // row. Without this shared lock, two concurrent creates could both
            // observe capacity and over-allocate the configured room limit.
            if (!$this->lockRoomCap()) {
                return ['status' => 'room_cap_unavailable'];
            }

            if ($this->countActiveRoomsForUpdate($now) >= $effectiveRoomCap) {
                return ['status' => 'room_cap_reached'];
            }

            $expiresAt = $this->addSeconds($now, (int) BombPartyConfig::get('room.lobby_ttl_seconds', 1800));

            for ($attempt = 0; $attempt < 10; $attempt++) {
                $code = (string) random_int(100000, 999999);

                try {
                    $stmt = $this->pdo->prepare(
                        'INSERT INTO bp_rooms (code, host_player_id, status, max_players, language, state_version, last_activity_at, expires_at)
                         VALUES (?, ?, \'waiting\', ?, ?, 1, ?, ?)'
                    );
                    $stmt->execute([$code, $playerId, $maxPlayers, $language, $now, $expiresAt]);
                } catch (PDOException $exception) {
                    if ($this->isDuplicateKey($exception)) {
                        continue;
                    }
                    throw $exception;
                }

                $roomId = (int) $this->pdo->lastInsertId();
                $stmt = $this->pdo->prepare(
                    'INSERT INTO bp_room_players (room_id, player_id, role, status, ready, seat_no)
                     VALUES (?, ?, \'player\', \'active\', 0, 0)'
                );
                $stmt->execute([$roomId, $playerId]);

                return ['status' => 'created', 'code' => $code];
            }

            return ['status' => 'code_generation_failed'];
        });
    }

    /**
     * Join a room by code as player (if lobby has room) or spectator.
     *
     * @return array{status: string, role?: string}
     */
    public function joinRoom(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            if (!$this->lockPlayer($playerId)) {
                return ['status' => 'player_missing'];
            }

            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }

            if ($this->roomIsClosed($room)) {
                return ['status' => 'room_closed'];
            }

            if ($this->isPastExpiry($room, $now)) {
                $this->markExpiredLocked((int) $room['id'], $now);
                return ['status' => 'room_closed'];
            }

            $membership = $this->lockMembership((int) $room['id'], $playerId);
            if ($membership !== null) {
                if ($membership['status'] === 'left') {
                    return ['status' => 'room_closed'];
                }

                return ['status' => 'already_member', 'role' => (string) $membership['role']];
            }

            $other = $this->findActiveMembership($playerId, $now);
            if ($other !== null) {
                return ['status' => 'already_in_other_room'];
            }

            $maxPlayers = (int) $room['max_players'];
            $activePlayers = $this->countActivePlayers((int) $room['id']);

            if ($room['status'] === 'waiting' && $activePlayers < $maxPlayers) {
                $seat = $this->firstFreeSeat((int) $room['id'], $maxPlayers);
                $stmt = $this->pdo->prepare(
                    'INSERT INTO bp_room_players (room_id, player_id, role, status, ready, seat_no)
                     VALUES (?, ?, \'player\', \'active\', 0, ?)'
                );
                $stmt->execute([(int) $room['id'], $playerId, $seat]);
                $this->bumpStateVersion((int) $room['id']);

                return ['status' => 'joined', 'role' => 'player'];
            }

            $maxSpectators = (int) BombPartyConfig::get('limits.max_spectators_per_room', 8);
            if ($this->countSpectators((int) $room['id']) >= $maxSpectators) {
                return ['status' => 'room_full'];
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO bp_room_players (room_id, player_id, role, status, ready, seat_no)
                 VALUES (?, ?, \'spectator\', \'active\', 0, NULL)'
            );
            $stmt->execute([(int) $room['id'], $playerId]);
            $this->bumpStateVersion((int) $room['id']);

            return ['status' => 'joined', 'role' => 'spectator'];
        });
    }

    /**
     * Set the ready flag for a player in the lobby.
     *
     * @return array{status: string, ready?: bool}
     */
    public function setReady(int $playerId, string $code, bool $ready, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $ready, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if ($this->roomIsClosed($room) || $this->isPastExpiry($room, $now)) {
                return ['status' => 'room_closed'];
            }

            $membership = $this->lockMembership((int) $room['id'], $playerId);
            if ($membership === null || $membership['status'] === 'left') {
                return ['status' => 'not_member'];
            }
            if ($membership['role'] !== 'player') {
                return ['status' => 'not_player'];
            }
            if ($room['status'] !== 'waiting') {
                return ['status' => 'room_not_waiting'];
            }

            $current = (int) $membership['ready'] === 1;
            if ($current !== $ready) {
                $stmt = $this->pdo->prepare('UPDATE bp_room_players SET ready = ? WHERE id = ?');
                $stmt->execute([$ready ? 1 : 0, (int) $membership['id']]);
                $this->bumpStateVersion((int) $room['id']);
            }

            return ['status' => 'ok', 'ready' => $ready];
        });
    }

    /**
     * Leave the room. Idempotent: a missing room or membership still reports left.
     *
     * @return array{status: string, room_closed?: bool}
     */
    public function leaveRoom(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            $this->lockPlayer($playerId);

            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'left', 'room_closed' => true];
            }

            $membership = $this->lockMembership((int) $room['id'], $playerId);
            if ($membership === null) {
                return ['status' => 'left', 'room_closed' => false];
            }

            if ($room['status'] === 'playing') {
                // Forfeit during a match belongs to the 4.9c turn engine.
                return ['status' => 'match_in_progress'];
            }

            $stmt = $this->pdo->prepare('DELETE FROM bp_room_players WHERE id = ?');
            $stmt->execute([(int) $membership['id']]);

            $countStmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM bp_room_players WHERE room_id = ? AND role = \'player\' AND status = \'active\''
            );
            $countStmt->execute([(int) $room['id']]);
            $remainingPlayers = (int) $countStmt->fetchColumn();

            $roomClosed = false;
            if ($room['status'] === 'waiting') {
                if ($remainingPlayers === 0) {
                    $retention = (int) BombPartyConfig::get('room.finished_retention_seconds', 3600);
                    $stmt = $this->pdo->prepare(
                        'UPDATE bp_rooms SET status = \'abandoned\', expires_at = ?, state_version = state_version + 1 WHERE id = ?'
                    );
                    $stmt->execute([$this->addSeconds($now, $retention), (int) $room['id']]);
                    $roomClosed = true;
                } else {
                    if ((int) $room['host_player_id'] === $playerId) {
                        $this->transferHost((int) $room['id']);
                    }
                    $this->bumpStateVersion((int) $room['id']);
                }
            } else {
                $this->bumpStateVersion((int) $room['id']);
            }

            return ['status' => 'left', 'room_closed' => $roomClosed];
        });
    }

    /**
     * Host closes the room.
     *
     * @return array{status: string}
     */
    public function closeRoom(int $playerId, string $code, string $now): array
    {
        return $this->transaction(function () use ($playerId, $code, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }

            if ((int) $room['host_player_id'] !== $playerId) {
                return ['status' => 'not_host'];
            }

            if (in_array($room['status'], ['abandoned', 'expired'], true)) {
                return ['status' => 'already_closed'];
            }

            if ($room['status'] === 'playing') {
                // Closing a running match belongs to the match engine.
                return ['status' => 'match_in_progress'];
            }

            $retention = (int) BombPartyConfig::get('room.finished_retention_seconds', 3600);
            $stmt = $this->pdo->prepare(
                'UPDATE bp_rooms SET status = \'abandoned\', expires_at = ?, state_version = state_version + 1 WHERE id = ?'
            );
            $stmt->execute([$this->addSeconds($now, $retention), (int) $room['id']]);

            return ['status' => 'closed'];
        });
    }

    /**
     * Host kicks a member out of the lobby (Phase 4.9d).
     *
     * Lobby-only, per docs/BOMB_PARTY_ARCHITECTURE.md section 6: during a match
     * a player leaves via forfeit instead. The host cannot kick themselves. The
     * kicked player's membership row is removed, freeing the seat and ensuring
     * they can no longer affect the room.
     *
     * @return array{status: string}
     */
    public function kickPlayer(int $hostId, string $code, int $targetPlayerId, string $now): array
    {
        return $this->transaction(function () use ($hostId, $code, $targetPlayerId, $now): array {
            $room = $this->lockRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
            if ($this->roomIsClosed($room) || $this->isPastExpiry($room, $now)) {
                return ['status' => 'room_closed'];
            }
            if ((int) $room['host_player_id'] !== $hostId) {
                return ['status' => 'not_host'];
            }
            if ($room['status'] !== 'waiting') {
                return ['status' => 'room_not_waiting'];
            }
            if ($targetPlayerId === $hostId) {
                return ['status' => 'cannot_kick_host'];
            }

            $membership = $this->lockMembership((int) $room['id'], $targetPlayerId);
            if ($membership === null || $membership['status'] === 'left') {
                return ['status' => 'not_member'];
            }

            $this->pdo->prepare('DELETE FROM bp_room_players WHERE id = ?')
                ->execute([(int) $membership['id']]);
            $this->bumpStateVersion((int) $room['id']);

            return ['status' => 'kicked'];
        });
    }

    // -----------------------------------------------------------------
    // State polling
    // -----------------------------------------------------------------

    /**
     * Read the room state for a member.
     *
     * @return array{status: string, state?: array<string, mixed>}
     */
    public function pollRoom(int $playerId, string $code, ?int $sinceVersion, string $now): array
    {
        $room = $this->findRoomByCode($code);
        if ($room === null) {
            return ['status' => 'room_not_found'];
        }

        if ($room['status'] === 'playing') {
            // The match engine settles overdue turns and the absolute match
            // limit. It is the only writer of match state.
            $this->matchModel()->resolveDueTurn((int) $room['id'], $now);
            $room = $this->findRoomByCode($code);
            if ($room === null) {
                return ['status' => 'room_not_found'];
            }
        } elseif ($this->isPastExpiry($room, $now) && $room['status'] === 'waiting') {
            $this->expireRoom((int) $room['id'], $now);
            return ['status' => 'room_closed'];
        }

        $hasMatch = (int) ($room['active_match_id'] ?? 0) > 0;
        if ($room['status'] === 'expired' || ($room['status'] === 'abandoned' && !$hasMatch)) {
            return ['status' => 'room_closed'];
        }

        $membership = $this->findMembership((int) $room['id'], $playerId);
        if ($membership === null || $membership['status'] === 'left') {
            return ['status' => 'not_member'];
        }

        $this->touchPresence((int) $room['id'], $playerId, $now);

        if ($sinceVersion !== null && $sinceVersion >= (int) $room['state_version']) {
            return [
                'status' => 'unchanged',
                'state' => [
                    'state_version' => (int) $room['state_version'],
                    'server_time' => $this->isoUtc($now),
                    'next_poll_ms' => $this->nextPollMs($room, $membership, $now),
                ],
            ];
        }

        return [
            'status' => 'ok',
            'state' => $this->buildState($room, $membership, $now),
        ];
    }

    /**
     * Build the full state payload for a member.
     *
     * @return array<string, mixed>
     */
    public function buildStateForPlayer(int $playerId, string $code, string $now): ?array
    {
        $room = $this->findRoomByCode($code);
        if ($room === null) {
            return null;
        }

        $membership = $this->findMembership((int) $room['id'], $playerId);
        if ($membership === null || $membership['status'] === 'left') {
            return null;
        }

        return $this->buildState($room, $membership, $now);
    }

    /**
     * Lazy expiry for one room. Returns true when the room was expired.
     */
    public function expireRoom(int $roomId, string $now): bool
    {
        $room = $this->findRoomById($roomId);
        if ($room !== null && $room['status'] === 'playing') {
            // The match engine abandons the match and the room together.
            $result = $this->matchModel()->expireMatch($roomId, $now);

            return (string) ($result['status'] ?? '') === 'match_expired';
        }

        return $this->transaction(function () use ($roomId, $now): bool {
            $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE id = ? FOR UPDATE');
            $stmt->execute([$roomId]);
            $room = $stmt->fetch();

            if (!is_array($room) || !in_array($room['status'], ['waiting', 'playing'], true) || !$this->isPastExpiry($room, $now)) {
                return false;
            }

            $this->markExpiredLocked($roomId, $now);

            return true;
        });
    }

    /**
     * Probabilistic lazy sweep: expire due rooms and delete retained ones.
     */
    public function maybeSweep(string $now): void
    {
        $probability = max(1, (int) BombPartyConfig::get('cleanup.sweep_probability', 20));
        if (random_int(1, $probability) !== 1) {
            return;
        }

        try {
            $limit = max(1, (int) BombPartyConfig::get('cleanup.max_rooms_per_sweep', 20));

            $stmt = $this->pdo->prepare(
                'SELECT id FROM bp_rooms
                 WHERE status IN (\'waiting\', \'playing\') AND expires_at <= ?
                 ORDER BY id ASC LIMIT ' . $limit
            );
            $stmt->execute([$now]);
            $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) {
                $this->expireRoom((int) $id, $now);
            }

            $stmt = $this->pdo->prepare(
                'DELETE FROM bp_rooms
                 WHERE status IN (\'expired\', \'abandoned\', \'finished\') AND expires_at <= ?
                 ORDER BY id ASC LIMIT ' . $limit
            );
            $stmt->execute([$now]);
        } catch (Throwable $exception) {
            // Best-effort maintenance must never break a lobby request.
            error_log('[Bomb Party] lazy sweep skipped: ' . $exception->getMessage());
        }
    }

    // -----------------------------------------------------------------
    // Internals
    // -----------------------------------------------------------------

    /**
     * Update presence at most every 30 seconds.
     *
     * `updated_at` is kept unchanged on purpose: lobby poll backoff is based
     * on the last visible state change, not on presence touches.
     */
    private function touchPresence(int $roomId, int $playerId, string $now): void
    {
        $threshold = $this->addSeconds($now, -30);

        $stmt = $this->pdo->prepare(
            'UPDATE bp_room_players SET last_seen_at = ?
             WHERE room_id = ? AND player_id = ? AND last_seen_at < ?'
        );
        $stmt->execute([$now, $roomId, $playerId, $threshold]);

        $stmt = $this->pdo->prepare(
            'UPDATE bp_rooms SET last_activity_at = ?, updated_at = updated_at
             WHERE id = ? AND last_activity_at < ?'
        );
        $stmt->execute([$now, $roomId, $threshold]);
    }

    /**
     * @param array<string, mixed> $room
     * @param array<string, mixed> $membership
     * @return array<string, mixed>
     */
    private function buildState(array $room, array $membership, string $now): array
    {
        $members = $this->getMembers((int) $room['id']);
        $players = [];
        foreach ($members as $member) {
            $players[] = [
                'player_id' => (int) $member['player_id'],
                'nickname' => (string) $member['nickname'],
                'role' => (string) $member['role'],
                'status' => (string) $member['status'],
                'ready' => (int) $member['ready'] === 1,
                'seat_no' => $member['seat_no'] !== null ? (int) $member['seat_no'] : null,
                'is_host' => (int) $member['player_id'] === (int) $room['host_player_id'],
            ];
        }

        return $this->matchModel()->enrichState([
            'state_version' => (int) $room['state_version'],
            'server_time' => $this->isoUtc($now),
            'next_poll_ms' => $this->nextPollMs($room, $membership, $now),
            'room' => [
                'code' => (string) $room['code'],
                'status' => (string) $room['status'],
                'host_player_id' => (int) $room['host_player_id'],
                'max_players' => (int) $room['max_players'],
                'language' => BombPartyLanguage::assertValid((string) ($room['language'] ?? BombPartyLanguage::DEFAULT)),
            ],
            'you' => [
                'player_id' => (int) $membership['player_id'],
                'nickname' => (string) ($this->nickname((int) $membership['player_id']) ?? 'Player'),
                'role' => (string) $membership['role'],
                'status' => (string) $membership['status'],
                'ready' => (int) $membership['ready'] === 1,
                'seat_no' => $membership['seat_no'] !== null ? (int) $membership['seat_no'] : null,
                'is_host' => (int) $membership['player_id'] === (int) $room['host_player_id'],
            ],
            'players' => $players,
            'match' => null,
            'words' => [],
            'result' => null,
            'rematch' => null,
        ], $room, $now);
    }

    /**
     * @param array<string, mixed> $room
     * @param array<string, mixed> $membership
     */
    private function nextPollMs(array $room, array $membership, string $now): int
    {
        // A finished room keeps a slow poll while the result is shown so a
        // rematch request is noticed by every member; it speeds up to the
        // waiting cadence while a rematch window is open. This matches
        // docs/BOMB_PARTY_ARCHITECTURE.md section 8.1 ("Finished: stop unless
        // the user is viewing result/rematch"). Abandoned/expired rooms stop.
        if ($room['status'] === 'finished') {
            if ($this->matchModel()->rematchPending($room, $now)) {
                return (int) BombPartyConfig::get('poll.waiting_ms', 4000);
            }

            return (int) BombPartyConfig::get('poll.result_ms', 8000);
        }

        if (in_array($room['status'], ['abandoned', 'expired'], true)) {
            return 0;
        }

        // While a match runs the interval depends on the player role.
        $matchInterval = $this->matchModel()->pollIntervalFor($room, $membership, $now);
        if ($matchInterval !== null) {
            return $matchInterval;
        }

        if ($membership['role'] === 'spectator' || $membership['status'] === 'eliminated') {
            return (int) BombPartyConfig::get('poll.spectator_ms', 12000);
        }

        if ($room['status'] === 'waiting') {
            $idleSeconds = $this->secondsBetween((string) $room['updated_at'], $now);
            $backoffAfter = (array) BombPartyConfig::get('poll.lobby_backoff_after_seconds', [60, 180]);
            $backoffValues = (array) BombPartyConfig::get('poll.lobby_backoff_ms', [8000, 15000]);

            if (isset($backoffAfter[1], $backoffValues[1]) && $idleSeconds >= (int) $backoffAfter[1]) {
                return (int) $backoffValues[1];
            }
            if (isset($backoffAfter[0], $backoffValues[0]) && $idleSeconds >= (int) $backoffAfter[0]) {
                return (int) $backoffValues[0];
            }

            return (int) BombPartyConfig::get('poll.lobby_ms', 4000);
        }

        return (int) BombPartyConfig::get('poll.waiting_ms', 4000);
    }

    private function nickname(int $playerId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT nickname FROM players WHERE id = ? LIMIT 1');
        $stmt->execute([$playerId]);
        $nickname = $stmt->fetchColumn();

        return is_string($nickname) ? $nickname : null;
    }

    private function lockPlayer(int $playerId): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM players WHERE id = ? FOR UPDATE');
        $stmt->execute([$playerId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Serialize room-cap checks on a stable, existing database row.
     */
    private function lockRoomCap(): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM games WHERE slug = ? FOR UPDATE');
        $stmt->execute(['bomb-party']);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRoomById(int $roomId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE id = ? LIMIT 1');
        $stmt->execute([$roomId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Match engine bound to the same connection.
     */
    private function matchModel(): BombPartyMatchModel
    {
        return new BombPartyMatchModel($this->pdo);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockRoomByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bp_rooms WHERE code = ? FOR UPDATE');
        $stmt->execute([$code]);
        $room = $stmt->fetch();

        return is_array($room) ? $room : null;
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

    /**
     * @return array<string, mixed>|null
     */
    private function findMembership(int $roomId, int $playerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM bp_room_players WHERE room_id = ? AND player_id = ? LIMIT 1'
        );
        $stmt->execute([$roomId, $playerId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    private function firstFreeSeat(int $roomId, int $maxPlayers): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT seat_no FROM bp_room_players WHERE room_id = ? AND seat_no IS NOT NULL'
        );
        $stmt->execute([$roomId]);
        $used = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        for ($seat = 0; $seat < $maxPlayers; $seat++) {
            if (!in_array($seat, $used, true)) {
                return $seat;
            }
        }

        return 0;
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

        $update = $this->pdo->prepare('UPDATE bp_rooms SET host_player_id = ? WHERE id = ?');
        $update->execute([(int) $nextHost, $roomId]);
    }

    private function bumpStateVersion(int $roomId): void
    {
        $stmt = $this->pdo->prepare('UPDATE bp_rooms SET state_version = state_version + 1 WHERE id = ?');
        $stmt->execute([$roomId]);
    }

    private function markExpiredLocked(int $roomId, string $now): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE bp_rooms SET status = \'expired\', state_version = state_version + 1
             WHERE id = ? AND status IN (\'waiting\', \'playing\')'
        );
        $stmt->execute([$roomId]);
    }

    /**
     * @param array<string, mixed> $room
     */
    private function roomIsClosed(array $room): bool
    {
        return in_array($room['status'], ['finished', 'abandoned', 'expired'], true);
    }

    /**
     * @param array<string, mixed> $room
     */
    private function isPastExpiry(array $room, string $now): bool
    {
        return (string) $room['expires_at'] <= $now;
    }

    private function addSeconds(string $dbTime, int $seconds): string
    {
        return BombPartyClock::addSeconds($dbTime, $seconds);
    }

    private function secondsBetween(string $from, string $to): int
    {
        return BombPartyClock::secondsBetween($from, $to);
    }

    private function isoUtc(string $dbTime): string
    {
        return BombPartyClock::toIso($dbTime);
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
