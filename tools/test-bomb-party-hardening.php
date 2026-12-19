<?php

declare(strict_types=1);

/**
 * Phase 4.9d Bomb Party hardening integration checks.
 *
 * CLI only:
 *   php tools/test-bomb-party-hardening.php
 *
 * Covers rematch, kick, multi-tab / race safety, reconnect, idempotency,
 * rematch expiry and match-completion invariants, plus targeted regression of
 * the 4.9a/b/c surfaces that 4.9d touches.
 *
 * Uses the local database from config/database.local.php. Creates isolated QA
 * players/rooms/matches and deletes them at the end (bp_rooms children cascade,
 * bp_player_stats cascades on player delete). Time is simulated by passing
 * explicit `$now` values; two real PHP worker processes exercise true
 * concurrent submit / timeout races.
 */

use App\Helpers\BombPartyClock;
use App\Helpers\BombPartyConfig;
use App\Helpers\BombPartyDictionary;
use App\Models\BombPartyMatchModel;
use App\Models\BombPartyRoomModel;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);

require $root . '/app/Helpers/functions.php';
require $root . '/config/database.php';

spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = $root . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// ---------------------------------------------------------------------------
// Worker modes: real concurrency for race tests.
// ---------------------------------------------------------------------------
$workerMode = null;
$workerArgs = [];

foreach (array_slice($argv, 1) as $arg) {
    if (strncmp($arg, '--worker=', 9) === 0) {
        $workerMode = substr($arg, 9);
    } elseif (strncmp($arg, '--', 2) === 0 && strpos($arg, '=') !== false) {
        [$key, $value] = explode('=', substr($arg, 2), 2);
        $workerArgs[$key] = $value;
    }
}

if ($workerMode === 'submit') {
    waitForBarrierArg($workerArgs);
    $model = new BombPartyMatchModel();
    $result = $model->submitWord(
        (int) $workerArgs['player'],
        (string) $workerArgs['code'],
        (int) $workerArgs['turn'],
        (string) $workerArgs['word'],
        (string) $workerArgs['action'],
        (string) $workerArgs['now']
    );
    fwrite(STDOUT, json_encode($result));
    exit(0);
}

if ($workerMode === 'timeout') {
    waitForBarrierArg($workerArgs);
    $model = new BombPartyMatchModel();
    $result = $model->resolveDueTurn((int) $workerArgs['room'], (string) $workerArgs['now']);
    fwrite(STDOUT, json_encode($result));
    exit(0);
}

/**
 * Workers block until the barrier file appears so both start at the same time.
 */
function waitForBarrierArg(array $args): void
{
    $barrier = $args['barrier'] ?? '';
    if ($barrier === '') {
        return;
    }
    $deadline = microtime(true) + 10;
    while (!is_file($barrier) && microtime(true) < $deadline) {
        usleep(10000);
    }
}

// ---------------------------------------------------------------------------
// Test harness
// ---------------------------------------------------------------------------
$pass = 0;
$fail = 0;
$failures = [];

/**
 * @param mixed $actual
 * @param mixed $expected
 */
function check(string $name, $actual, $expected): void
{
    global $pass, $fail, $failures;

    if ($actual === $expected) {
        $pass++;
        fwrite(STDOUT, '[PASS] ' . $name . PHP_EOL);
        return;
    }

    $fail++;
    $failures[] = $name;
    fwrite(STDOUT, '[FAIL] ' . $name . ' (expected ' . var_export($expected, true)
        . ', got ' . var_export($actual, true) . ')' . PHP_EOL);
}

function checkTrue(string $name, bool $actual): void
{
    check($name, $actual, true);
}

function qaPlayer(PDO $pdo, string $label): int
{
    $stmt = $pdo->prepare('INSERT INTO players (nickname, guest_token_hash) VALUES (?, ?)');
    $stmt->execute([$label, hash('sha256', bin2hex(random_bytes(32)))]);

    return (int) $pdo->lastInsertId();
}

function runSqlFile(PDO $pdo, string $path): void
{
    $buffer = '';
    foreach (preg_split('/\r\n|\r|\n/', (string) file_get_contents($path)) ?: [] as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strncmp($trimmed, '--', 2) === 0) {
            continue;
        }
        $buffer .= $line . "\n";
        if (substr(rtrim($line), -1) === ';') {
            $statement = $pdo->query($buffer);
            if ($statement instanceof PDOStatement) {
                $statement->fetchAll();
                $statement->closeCursor();
            }
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') {
        $statement = $pdo->query($buffer);
        if ($statement instanceof PDOStatement) {
            $statement->fetchAll();
            $statement->closeCursor();
        }
    }
}

/**
 * @param array<string, string> $extraArgs
 * @return array{process: resource, pipes: array<int, resource>}
 */
function spawnWorker(string $mode, array $extraArgs, string $barrier): array
{
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --worker=' . $mode;
    foreach ($extraArgs as $key => $value) {
        $command .= ' --' . $key . '=' . escapeshellarg((string) $value);
    }
    $command .= ' --barrier=' . escapeshellarg($barrier);

    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open($command, $descriptors, $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start worker.');
    }

    return ['process' => $process, 'pipes' => $pipes];
}

/**
 * @param array{process: resource, pipes: array<int, resource>} $worker
 * @return array{exit: int, stdout: string, stderr: string}
 */
function finishWorker(array $worker): array
{
    $stdout = (string) stream_get_contents($worker['pipes'][1]);
    $stderr = (string) stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    $exit = proc_close($worker['process']);

    return ['exit' => $exit, 'stdout' => $stdout, 'stderr' => $stderr];
}

/**
 * @return array{code: string, result: array<string, mixed>}
 */
function startReadyMatch(BombPartyRoomModel $roomModel, array $playerIds, string $now): array
{
    $hostId = $playerIds[0];
    $count = count($playerIds);

    $created = $roomModel->createRoom($hostId, $count, $now, 100);
    $code = (string) $created['code'];

    foreach (array_slice($playerIds, 1) as $playerId) {
        $roomModel->joinRoom($playerId, $code, $now);
    }
    foreach ($playerIds as $playerId) {
        $roomModel->setReady($playerId, $code, true, $now);
    }

    $matchModel = new BombPartyMatchModel();
    $result = $matchModel->startMatch($hostId, $code, $now);

    return ['code' => $code, 'result' => $result];
}

/**
 * @return array<string, mixed>|null
 */
function roomOf(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM bp_rooms WHERE code = ? LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

/**
 * @return array<string, mixed>|null
 */
function matchOfRoom(PDO $pdo, string $code): ?array
{
    $room = roomOf($pdo, $code);
    if ($room === null || (int) $room['active_match_id'] <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM bp_matches WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $room['active_match_id']]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

/**
 * @return array<string, mixed>|null
 */
function turnOf(PDO $pdo, int $turnId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM bp_turns WHERE id = ? LIMIT 1');
    $stmt->execute([$turnId]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

/**
 * @return array<int, array<string, mixed>>
 */
function turnsOfMatch(PDO $pdo, int $matchId): array
{
    $stmt = $pdo->prepare('SELECT * FROM bp_turns WHERE match_id = ? ORDER BY turn_no ASC');
    $stmt->execute([$matchId]);

    return $stmt->fetchAll();
}

function countWords(PDO $pdo, int $matchId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bp_words WHERE match_id = ?');
    $stmt->execute([$matchId]);

    return (int) $stmt->fetchColumn();
}

function findValidWord(PDO $pdo, string $prompt): string
{
    $stmt = $pdo->prepare('SELECT word FROM bp_dictionary WHERE word LIKE ? LIMIT 50');
    $stmt->execute(['%' . $prompt . '%']);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $word) {
        $word = (string) $word;
        if (BombPartyDictionary::isValidFormat($word) && BombPartyDictionary::containsPrompt($word, $prompt)) {
            return $word;
        }
    }

    throw new RuntimeException('No dictionary word for prompt "' . $prompt . '".');
}

function newActionId(): string
{
    return bin2hex(random_bytes(16));
}

/**
 * Resolve overdue turns until the match finishes. Unlike a forfeit this keeps
 * the players' room memberships (status 'eliminated', not 'left') and never
 * transfers host, so the room stays rematch-eligible. With Phase 9E-2 lives a
 * two-player match needs up to five timeouts (3 for one player, 2 for the other).
 */
function finishMatchByTimeout(PDO $pdo, BombPartyMatchModel $matchModel, string $code): void
{
    for ($guard = 0; $guard < 20; $guard++) {
        $match = matchOfRoom($pdo, $code);
        if ($match === null || $match['status'] !== 'playing') {
            return;
        }
        $turn = turnOf($pdo, (int) $match['current_turn_id']);
        $past = BombPartyClock::addMilliseconds((string) $turn['hard_deadline_at'], 1000);
        $matchModel->resolveDueTurn((int) roomOf($pdo, $code)['id'], $past);
    }
}

/**
 * Finish a two-player match by timing out the current player, leaving the
 * other as winner. Returns [code, finishedMatchId, winnerId, loserId].
 *
 * @return array{0: string, 1: int, 2: int, 3: int}
 */
function finishTwoPlayerMatch(PDO $pdo, BombPartyRoomModel $roomModel, BombPartyMatchModel $matchModel, int $pA, int $pB, string $now): array
{
    $started = startReadyMatch($roomModel, [$pA, $pB], $now);
    $code = $started['code'];
    $match = matchOfRoom($pdo, $code);
    $matchId = (int) $match['id'];
    $current = (int) $match['current_player_id'];
    $loser = $current;
    $winner = $current === $pA ? $pB : $pA;

    finishMatchByTimeout($pdo, $matchModel, $code);

    return [$code, $matchId, $winner, $loser];
}

$pdo = db();
$baseline = [];
foreach (['players', 'categories', 'games', 'scores', 'score_submissions', 'game_reviews'] as $table) {
    $baseline[$table] = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
}
$dictionaryCount = (int) $pdo->query('SELECT COUNT(*) FROM bp_dictionary')->fetchColumn();
$promptCount = (int) $pdo->query('SELECT COUNT(*) FROM bp_prompts')->fetchColumn();

/** @var array<int, int> $qaPlayerIds */
$qaPlayerIds = [];

try {
    // -----------------------------------------------------------------------
    // Migration (idempotent)
    // -----------------------------------------------------------------------
    $migration = $root . '/database/migrations/2026-12-17_phase-4.9d_bomb_party_rematch.sql';
    $migrationError = null;
    try {
        runSqlFile($pdo, $migration);
        runSqlFile($pdo, $migration);
    } catch (Throwable $exception) {
        $migrationError = $exception->getMessage();
    }
    check('4.9d migration re-runs without error', $migrationError, null);
    checkTrue(
        'bp_rooms.rematch_expires_at column exists',
        (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bp_rooms' AND COLUMN_NAME = 'rematch_expires_at'"
        )->fetchColumn() === 1
    );

    $roomModel = new BombPartyRoomModel($pdo);
    $matchModel = new BombPartyMatchModel($pdo);
    $T0 = request_now_db();

    $pool = [];
    for ($i = 0; $i < 30; $i++) {
        $pool[] = qaPlayer($pdo, 'QA Harden ' . $i);
    }
    $qaPlayerIds = $pool;
    $cursor = 0;
    $take = static function (int $n) use (&$pool, &$cursor): array {
        $slice = array_slice($pool, $cursor, $n);
        $cursor += $n;

        return $slice;
    };

    // =======================================================================
    // A. Rematch
    // =======================================================================
    [$rHost, $rOther] = $take(2);
    [$remCode, $remMatchId, $remWinner, $remLoser] = finishTwoPlayerMatch($pdo, $roomModel, $matchModel, $rHost, $rOther, $T0);

    check('rematch precondition: match finished', matchOfRoom($pdo, $remCode)['status'], 'finished');
    check('rematch precondition: room finished', roomOf($pdo, $remCode)['status'], 'finished');
    $oldMatchSnapshot = matchOfRoom($pdo, $remCode);
    $oldWinnerId = (int) $oldMatchSnapshot['winner_player_id'];

    // Non-host cannot request a rematch.
    $nonHostRematch = $matchModel->requestRematch($rOther, $remCode, $T0);
    check('rematch rejects non-host', $nonHostRematch['status'], 'not_host');

    // Rematch only from a finished match (try on a waiting room).
    [$wHost] = $take(1);
    $waitRoom = $roomModel->createRoom($wHost, 2, $T0, 100);
    $waitCode = (string) $waitRoom['code'];
    $waitRematch = $matchModel->requestRematch($wHost, $waitCode, $T0);
    check('rematch needs finished match', $waitRematch['status'], 'match_not_finished');

    // Host opens the rematch window.
    $openRematch = $matchModel->requestRematch($rHost, $remCode, $T0);
    check('host opens rematch', $openRematch['status'], 'ok');
    check('rematch not a refresh on first open', $openRematch['refreshed'], false);
    $remRoom = roomOf($pdo, $remCode);
    checkTrue('rematch_expires_at set', $remRoom['rematch_expires_at'] !== null);
    checkTrue('rematch expiry in the future', (string) $remRoom['rematch_expires_at'] > $T0);

    // State exposes the rematch block.
    $remState = $roomModel->buildStateForPlayer($rHost, $remCode, $T0);
    checkTrue('state has rematch block', isset($remState['rematch']));
    check('state rematch pending', $remState['rematch']['pending'], true);
    check('state rematch eligible count', $remState['rematch']['eligible_count'], 2);
    check('state rematch ready count', $remState['rematch']['ready_count'], 0);

    // A player readies up; not all ready yet -> still finished.
    $readyOther = $matchModel->readyForRematch($rOther, $remCode, true, $T0);
    check('other player readies', $readyOther['status'], 'ok');
    check('match still finished after one ready', matchOfRoom($pdo, $remCode)['status'], 'finished');
    $remState2 = $roomModel->buildStateForPlayer($rHost, $remCode, $T0);
    check('rematch ready count after one', $remState2['rematch']['ready_count'], 1);
    check('you_ready for other', $roomModel->buildStateForPlayer($rOther, $remCode, $T0)['rematch']['you_ready'], true);

    // Idempotent refresh keeps readiness.
    $refresh = $matchModel->requestRematch($rHost, $remCode, $T0);
    check('rematch refresh ok', $refresh['status'], 'ok');
    check('rematch refresh flagged', $refresh['refreshed'], true);
    $remState3 = $roomModel->buildStateForPlayer($rHost, $remCode, $T0);
    check('refresh keeps ready count', $remState3['rematch']['ready_count'], 1);

    // Last player readies -> auto-start.
    $readyHost = $matchModel->readyForRematch($rHost, $remCode, true, $T0);
    check('host readies triggers start', $readyHost['status'], 'started');
    $newRoom = roomOf($pdo, $remCode);
    check('room back to playing', $newRoom['status'], 'playing');
    checkTrue('rematch_expires_at cleared', $newRoom['rematch_expires_at'] === null);
    $newMatch = matchOfRoom($pdo, $remCode);
    $newMatchId = (int) $newMatch['id'];
    checkTrue('new match id differs', $newMatchId !== $remMatchId);
    check('new match playing', $newMatch['status'], 'playing');
    check('new match alive count', (int) $newMatch['alive_count'], 2);
    check('new match turn count', (int) $newMatch['turn_count'], 1);

    // Previous match result is unchanged.
    $oldMatchNow = $pdo->prepare('SELECT * FROM bp_matches WHERE id = ?');
    $oldMatchNow->execute([$remMatchId]);
    $oldMatchNow = $oldMatchNow->fetch();
    check('old match still finished', $oldMatchNow['status'], 'finished');
    check('old match winner unchanged', (int) $oldMatchNow['winner_player_id'], $oldWinnerId);
    check('old match finished_at unchanged', $oldMatchNow['finished_at'], $oldMatchSnapshot['finished_at']);

    // New match participants are fresh rows and lives reset to 3.
    $newParticipants = $pdo->prepare('SELECT COUNT(*) FROM bp_match_players WHERE match_id = ?');
    $newParticipants->execute([$newMatchId]);
    check('new match has 2 participants', (int) $newParticipants->fetchColumn(), 2);
    $newLives = $pdo->prepare('SELECT lives_remaining FROM bp_match_players WHERE match_id = ?');
    $newLives->execute([$newMatchId]);
    check('rematch resets lives to 3', array_values(array_unique(array_map('intval', $newLives->fetchAll(PDO::FETCH_COLUMN)))), [3]);
    $oldParticipants = $pdo->prepare('SELECT COUNT(*) FROM bp_match_players WHERE match_id = ?');
    $oldParticipants->execute([$remMatchId]);
    check('old match participants intact', (int) $oldParticipants->fetchColumn(), 2);

    // Double-rematch guard: readying again after the new match started is rejected.
    $lateReady = $matchModel->readyForRematch($rHost, $remCode, true, $T0);
    check('ready after rematch started rejected', $lateReady['status'], 'rematch_not_pending');

    // =======================================================================
    // B. Rematch stats are recorded separately per finished match
    // =======================================================================
    // Finish the new match by timeout, then confirm stats accumulate.
    finishMatchByTimeout($pdo, $matchModel, $remCode);

    // Both players finished two matches. Who won each is random, so verify the
    // accumulated totals instead of a specific player: two matches, two wins
    // and two eliminations across the pair, with no double counting.
    $statsA = $pdo->prepare('SELECT matches_played, wins, eliminations FROM bp_player_stats WHERE player_id = ?');
    $statsA->execute([$remWinner]);
    $statsA = $statsA->fetch();
    $statsB = $pdo->prepare('SELECT matches_played, wins, eliminations FROM bp_player_stats WHERE player_id = ?');
    $statsB->execute([$remLoser]);
    $statsB = $statsB->fetch();

    check('rematch stats: player A played two', (int) $statsA['matches_played'], 2);
    check('rematch stats: player B played two', (int) $statsB['matches_played'], 2);
    check('rematch stats: total wins', (int) $statsA['wins'] + (int) $statsB['wins'], 2);
    check('rematch stats: total eliminations', (int) $statsA['eliminations'] + (int) $statsB['eliminations'], 2);

    // =======================================================================
    // C. Rematch expiry
    // =======================================================================
    [$eHost, $eOther] = $take(2);
    [$expCode] = finishTwoPlayerMatch($pdo, $roomModel, $matchModel, $eHost, $eOther, $T0);
    $matchModel->requestRematch($eHost, $expCode, $T0);
    // Force the window into the past.
    $pdo->prepare('UPDATE bp_rooms SET rematch_expires_at = ? WHERE code = ?')
        ->execute([BombPartyClock::addSeconds($T0, -5), $expCode]);

    $expiredReady = $matchModel->readyForRematch($eOther, $expCode, true, $T0);
    check('ready after expiry rejected', $expiredReady['status'], 'rematch_not_pending');

    $expRoom = roomOf($pdo, $expCode);
    check('room still finished after expiry', $expRoom['status'], 'finished');
    $expPoll = $roomModel->pollRoom($eHost, $expCode, null, $T0);
    // Phase 4.9d: a finished room slow-polls (result_ms) rather than stopping,
    // so a later rematch request is still noticed.
    check(
        'finished room slow-polls after rematch expiry',
        (int) $expPoll['state']['next_poll_ms'],
        (int) BombPartyConfig::get('poll.result_ms', 8000)
    );

    // A fresh rematch request after expiry works again.
    $reopen = $matchModel->requestRematch($eHost, $expCode, $T0);
    check('rematch can be reopened after expiry', $reopen['status'], 'ok');
    check('reopen resets readiness', $reopen['refreshed'], false);

    // Rematch needs at least 2 eligible players.
    [$sHost, $sGone] = $take(2);
    [$soloCode] = finishTwoPlayerMatch($pdo, $roomModel, $matchModel, $sHost, $sGone, $T0);
    // Make the other player leave so only the host is eligible.
    $roomModel->leaveRoom($sGone, $soloCode, $T0);
    $soloRematch = $matchModel->requestRematch($sHost, $soloCode, $T0);
    check('rematch needs 2 players', $soloRematch['status'], 'invalid_player_count');

    // Spectator cannot rematch-ready.
    [$vHost, $vPlayer, $vSpec] = $take(3);
    $specRoom = $roomModel->createRoom($vHost, 2, $T0, 100);
    $specCode = (string) $specRoom['code'];
    $roomModel->joinRoom($vPlayer, $specCode, $T0);
    $roomModel->joinRoom($vSpec, $specCode, $T0); // full -> spectator
    $roomModel->setReady($vHost, $specCode, true, $T0);
    $roomModel->setReady($vPlayer, $specCode, true, $T0);
    $specStart = $matchModel->startMatch($vHost, $specCode, $T0);
    $specRoleStmt = $pdo->prepare('SELECT role FROM bp_room_players WHERE room_id = ? AND player_id = ?');
    $specRoleStmt->execute([(int) roomOf($pdo, $specCode)['id'], $vSpec]);
    check('3rd player is spectator', $specRoleStmt->fetchColumn(), 'spectator');
    // Finish the match (by timeout) to open a rematch.
    finishMatchByTimeout($pdo, $matchModel, $specCode);
    // The spectator may still be in the room; they cannot ready a rematch.
    $specRematchOpen = $matchModel->requestRematch($vHost, $specCode, $T0);
    check('spectator room rematch opens', $specRematchOpen['status'], 'ok');
    $specReady = $matchModel->readyForRematch($vSpec, $specCode, true, $T0);
    check('spectator cannot ready rematch', $specReady['status'], 'not_player');

    // =======================================================================
    // D. Kick (lobby only, host only)
    // =======================================================================
    [$kHost, $kP1, $kP2] = $take(3);
    $kickRoom = $roomModel->createRoom($kHost, 8, $T0, 100);
    $kickCode = (string) $kickRoom['code'];
    $roomModel->joinRoom($kP1, $kickCode, $T0);
    $roomModel->joinRoom($kP2, $kickCode, $T0);
    $kickRoomId = (int) roomOf($pdo, $kickCode)['id'];

    // Non-host cannot kick.
    $nonHostKick = $roomModel->kickPlayer($kP1, $kickCode, $kP2, $T0);
    check('kick rejects non-host', $nonHostKick['status'], 'not_host');

    // Host cannot kick themselves.
    $selfKick = $roomModel->kickPlayer($kHost, $kickCode, $kHost, $T0);
    check('host cannot kick self', $selfKick['status'], 'cannot_kick_host');

    // Kick a non-member.
    [$kOutsider] = $take(1);
    $outsiderKick = $roomModel->kickPlayer($kHost, $kickCode, $kOutsider, $T0);
    check('kick non-member rejected', $outsiderKick['status'], 'not_member');

    // Host kicks a player.
    $kickVersionBefore = (int) roomOf($pdo, $kickCode)['state_version'];
    $kicked = $roomModel->kickPlayer($kHost, $kickCode, $kP2, $T0);
    check('host kicks player', $kicked['status'], 'kicked');
    $kickedMemberStmt = $pdo->prepare('SELECT COUNT(*) FROM bp_room_players WHERE room_id = ? AND player_id = ?');
    $kickedMemberStmt->execute([$kickRoomId, $kP2]);
    check('kicked membership removed', (int) $kickedMemberStmt->fetchColumn(), 0);
    check('kick bumps state version', (int) roomOf($pdo, $kickCode)['state_version'], $kickVersionBefore + 1);

    // Kicked player can no longer act in the room.
    $kickedPoll = $roomModel->pollRoom($kP2, $kickCode, null, $T0);
    check('kicked player poll rejected', $kickedPoll['status'], 'not_member');
    $kickedReady = $roomModel->setReady($kP2, $kickCode, true, $T0);
    check('kicked player cannot ready', $kickedReady['status'], 'not_member');

    // The freed seat can be reused by a new joiner.
    [$kNew] = $take(1);
    $rejoin = $roomModel->joinRoom($kNew, $kickCode, $T0);
    check('freed seat reusable', $rejoin['status'], 'joined');
    check('rejoin is player', $rejoin['role'], 'player');

    // Kick is rejected during a match. Use fresh players so the host is not
    // still tied to the previous lobby room.
    [$kmHost, $kmP1] = $take(2);
    $kickMatchRoom = $roomModel->createRoom($kmHost, 8, $T0, 100);
    $kickMatchCode = (string) $kickMatchRoom['code'];
    $roomModel->joinRoom($kmP1, $kickMatchCode, $T0);
    $roomModel->setReady($kmHost, $kickMatchCode, true, $T0);
    $roomModel->setReady($kmP1, $kickMatchCode, true, $T0);
    $matchModel->startMatch($kmHost, $kickMatchCode, $T0);
    check('kick-during-match precondition: playing', matchOfRoom($pdo, $kickMatchCode)['status'], 'playing');
    $kickDuringMatch = $roomModel->kickPlayer($kmHost, $kickMatchCode, $kmP1, $T0);
    check('kick rejected during match', $kickDuringMatch['status'], 'room_not_waiting');

    // =======================================================================
    // E. Reconnect
    // =======================================================================
    [$cHost, $cOther] = $take(2);
    $reCode = startReadyMatch($roomModel, [$cHost, $cOther], $T0)['code'];
    $reMembership = $roomModel->findActiveMembership($cOther, $T0);
    check('reconnect finds membership', (string) ($reMembership['code'] ?? ''), $reCode);
    $rePoll = $roomModel->pollRoom($cOther, $reCode, null, $T0);
    check('reconnect poll ok', $rePoll['status'], 'ok');
    checkTrue('reconnect poll has match', isset($rePoll['state']['match']));

    // =======================================================================
    // F. Idempotency (word retry)
    // =======================================================================
    [$iHost, $iOther] = $take(2);
    $idCode = startReadyMatch($roomModel, [$iHost, $iOther], $T0)['code'];
    $idMatch = matchOfRoom($pdo, $idCode);
    $idTurn = turnOf($pdo, (int) $idMatch['current_turn_id']);
    $idPlayer = (int) $idMatch['current_player_id'];
    $idWord = findValidWord($pdo, (string) $idTurn['prompt']);
    $idAction = newActionId();
    $idReady = BombPartyClock::addMilliseconds((string) $idTurn['ready_at'], 100);

    $idFirst = $matchModel->submitWord($idPlayer, $idCode, (int) $idTurn['id'], $idWord, $idAction, $idReady);
    check('idempotent first accepted', $idFirst['status'], 'accepted');
    $idRetry = $matchModel->submitWord($idPlayer, $idCode, (int) $idTurn['id'], $idWord, $idAction, $idReady);
    check('idempotent retry duplicate', $idRetry['status'], 'duplicate');
    check('idempotent retry adds no word', countWords($pdo, (int) $idMatch['id']), 1);

    // =======================================================================
    // G. Concurrency: two real workers submit the same turn at once
    // =======================================================================
    [$xHost, $xOther] = $take(2);
    $raceCode = startReadyMatch($roomModel, [$xHost, $xOther], $T0)['code'];
    $raceMatch = matchOfRoom($pdo, $raceCode);
    $raceMatchId = (int) $raceMatch['id'];
    $raceTurn = turnOf($pdo, (int) $raceMatch['current_turn_id']);
    $racePlayer = (int) $raceMatch['current_player_id'];
    $raceWord = findValidWord($pdo, (string) $raceTurn['prompt']);
    $raceNow = BombPartyClock::addMilliseconds((string) $raceTurn['ready_at'], 100);

    $barrier = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bp-hard-barrier-' . bin2hex(random_bytes(4));

    $workerA = spawnWorker('submit', [
        'player' => $racePlayer,
        'code' => $raceCode,
        'turn' => (int) $raceTurn['id'],
        'word' => $raceWord,
        'action' => newActionId(),
        'now' => $raceNow,
        'barrier' => $barrier,
    ], $barrier);
    $workerB = spawnWorker('submit', [
        'player' => $racePlayer,
        'code' => $raceCode,
        'turn' => (int) $raceTurn['id'],
        'word' => $raceWord,
        'action' => newActionId(),
        'now' => $raceNow,
        'barrier' => $barrier,
    ], $barrier);

    usleep(250000);
    file_put_contents($barrier, 'go');
    // Workers wait on the barrier internally.
    $resA = finishWorker($workerA);
    $resB = finishWorker($workerB);
    @unlink($barrier);

    check('submit worker A exit', $resA['exit'], 0);
    check('submit worker B exit', $resB['exit'], 0);
    if ($resA['exit'] !== 0) {
        fwrite(STDOUT, 'worker A stderr: ' . trim($resA['stderr']) . PHP_EOL);
    }
    if ($resB['exit'] !== 0) {
        fwrite(STDOUT, 'worker B stderr: ' . trim($resB['stderr']) . PHP_EOL);
    }

    $decA = json_decode($resA['stdout'], true);
    $decB = json_decode($resB['stdout'], true);
    $statusA = is_array($decA) ? ($decA['status'] ?? '') : '';
    $statusB = is_array($decB) ? ($decB['status'] ?? '') : '';
    $acceptedCount = count(array_filter([$statusA, $statusB], static fn ($s) => $s === 'accepted'));
    check('concurrent submit: exactly one accepted', $acceptedCount, 1);
    check('concurrent submit: one word stored', countWords($pdo, $raceMatchId), 1);

    // =======================================================================
    // H. Concurrency: two real workers resolve the same overdue turn
    // =======================================================================
    [$yHost, $yOther] = $take(2);
    $toCode = startReadyMatch($roomModel, [$yHost, $yOther], $T0)['code'];
    $toMatch = matchOfRoom($pdo, $toCode);
    $toMatchId = (int) $toMatch['id'];
    $toTurn = turnOf($pdo, (int) $toMatch['current_turn_id']);
    $toRoomId = (int) roomOf($pdo, $toCode)['id'];
    $toPast = BombPartyClock::addMilliseconds((string) $toTurn['hard_deadline_at'], 1000);

    $barrier2 = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bp-hard-barrier2-' . bin2hex(random_bytes(4));
    $toWorkerA = spawnWorker('timeout', ['room' => $toRoomId, 'now' => $toPast, 'barrier' => $barrier2], $barrier2);
    $toWorkerB = spawnWorker('timeout', ['room' => $toRoomId, 'now' => $toPast, 'barrier' => $barrier2], $barrier2);

    usleep(250000);
    file_put_contents($barrier2, 'go');
    $toResA = finishWorker($toWorkerA);
    $toResB = finishWorker($toWorkerB);
    @unlink($barrier2);

    check('timeout worker A exit', $toResA['exit'], 0);
    check('timeout worker B exit', $toResB['exit'], 0);

    $toDecA = json_decode($toResA['stdout'], true);
    $toDecB = json_decode($toResB['stdout'], true);
    $toStatusA = is_array($toDecA) ? ($toDecA['status'] ?? '') : '';
    $toStatusB = is_array($toDecB) ? ($toDecB['status'] ?? '') : '';
    $resolvedCount = count(array_filter([$toStatusA, $toStatusB], static fn ($s) => $s === 'resolved'));
    check('concurrent timeout: exactly one resolved', $resolvedCount, 1);

    // With Phase 9E-2 lives one timeout only costs one life: no elimination
    // and no double decrement even though two workers raced.
    $toLoserLives = $pdo->prepare('SELECT lives_remaining, status FROM bp_match_players WHERE match_id = ? AND player_id = ?');
    $toLoserLives->execute([$toMatchId, (int) $toTurn['player_id']]);
    $toLoserRow = $toLoserLives->fetch();
    check('concurrent timeout: one life lost only', (int) $toLoserRow['lives_remaining'], 2);
    check('concurrent timeout: still alive', $toLoserRow['status'], 'alive');
    $toElim = $pdo->prepare('SELECT COUNT(*) FROM bp_match_players WHERE match_id = ? AND status = \'eliminated\'');
    $toElim->execute([$toMatchId]);
    check('concurrent timeout: no elimination on first timeout', (int) $toElim->fetchColumn(), 0);
    check('concurrent timeout: match still playing', matchOfRoom($pdo, $toCode)['status'], 'playing');

    // =======================================================================
    // I. Targeted regression (4.9b/4.9c surfaces touched by 4.9d)
    // =======================================================================
    check('feature flag default false', BombPartyConfig::enabled(), false);
    $invariantOk = true;
    try {
        BombPartyConfig::assertInvariants(BombPartyConfig::all());
    } catch (Throwable $exception) {
        $invariantOk = false;
    }
    check('config invariants hold', $invariantOk, true);

    // Lobby ready still works in a waiting room (setReady unchanged path).
    [$gHost, $gOther] = $take(2);
    $gCode = startReadyMatch($roomModel, [$gHost, $gOther], BombPartyClock::addSeconds($T0, 5))['code'];
    check('regression: fresh match starts', matchOfRoom($pdo, $gCode)['status'], 'playing');
} finally {
    if ($qaPlayerIds !== []) {
        $placeholders = implode(',', array_fill(0, count($qaPlayerIds), '?'));
        $stmt = $pdo->prepare('DELETE FROM players WHERE id IN (' . $placeholders . ')');
        $stmt->execute($qaPlayerIds);
    }
}

// ---------------------------------------------------------------------------
// QA cleanup verification
// ---------------------------------------------------------------------------
check('no QA rooms remain', (int) $pdo->query('SELECT COUNT(*) FROM bp_rooms')->fetchColumn(), 0);
check('no QA memberships remain', (int) $pdo->query('SELECT COUNT(*) FROM bp_room_players')->fetchColumn(), 0);
check('no QA matches remain', (int) $pdo->query('SELECT COUNT(*) FROM bp_matches')->fetchColumn(), 0);
check('no QA turns remain', (int) $pdo->query('SELECT COUNT(*) FROM bp_turns')->fetchColumn(), 0);
check('no QA words remain', (int) $pdo->query('SELECT COUNT(*) FROM bp_words')->fetchColumn(), 0);
check('no QA match players remain', (int) $pdo->query('SELECT COUNT(*) FROM bp_match_players')->fetchColumn(), 0);
check('dictionary unchanged', (int) $pdo->query('SELECT COUNT(*) FROM bp_dictionary')->fetchColumn(), $dictionaryCount);
check('prompts unchanged', (int) $pdo->query('SELECT COUNT(*) FROM bp_prompts')->fetchColumn(), $promptCount);

$platformAfter = [];
foreach (['players', 'categories', 'games', 'scores', 'score_submissions', 'game_reviews'] as $table) {
    $platformAfter[$table] = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
}
check('platform table counts unchanged', $platformAfter, $baseline);

fwrite(STDOUT, PHP_EOL . 'Passed: ' . $pass . ', Failed: ' . $fail . PHP_EOL);
if ($fail > 0) {
    fwrite(STDOUT, 'Failures: ' . implode(', ', $failures) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'ALL CHECKS PASSED' . PHP_EOL);
exit(0);