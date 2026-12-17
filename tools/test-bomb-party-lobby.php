<?php

declare(strict_types=1);

/**
 * Phase 4.9b Bomb Party lobby integration checks.
 *
 * CLI only:
 *   php tools/test-bomb-party-lobby.php
 *
 * Uses the local database from config/database.local.php. Creates isolated QA
 * players/rooms and always deletes them at the end (bp_rooms children cascade).
 * Also spawns two real PHP worker processes to test concurrent joins.
 */

use App\Helpers\BombPartyConfig;
use App\Helpers\RateLimiter;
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
// Worker mode: join a room after a barrier file appears (real concurrency).
// ---------------------------------------------------------------------------
$workerMode = null;
$workerCode = '';
$workerPlayer = 0;
$workerBarrier = '';

foreach (array_slice($argv, 1) as $arg) {
    if (strncmp($arg, '--worker=', 9) === 0) {
        $workerMode = substr($arg, 9);
    } elseif (strncmp($arg, '--code=', 7) === 0) {
        $workerCode = substr($arg, 7);
    } elseif (strncmp($arg, '--player=', 9) === 0) {
        $workerPlayer = (int) substr($arg, 9);
    } elseif (strncmp($arg, '--barrier=', 10) === 0) {
        $workerBarrier = substr($arg, 10);
    }
}

if ($workerMode === 'join') {
    $deadline = microtime(true) + 10;
    while (!is_file($workerBarrier) && microtime(true) < $deadline) {
        usleep(10000);
    }

    $model = new BombPartyRoomModel();
    $result = $model->joinRoom($workerPlayer, $workerCode, request_now_db());
    fwrite(STDOUT, json_encode($result));

    exit(0);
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
                // Drain and close so unbuffered results do not block the next statement.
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
 * @return array{process: resource, pipes: array<int, resource>}
 */
function spawnJoinWorker(string $code, int $playerId, string $barrier): array
{
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
        . ' --worker=join'
        . ' --code=' . escapeshellarg($code)
        . ' --player=' . $playerId
        . ' --barrier=' . escapeshellarg($barrier);

    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    // bypass_shell avoids cmd.exe quote mangling of the quoted arguments on Windows.
    $process = proc_open($command, $descriptors, $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start join worker.');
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
    $model = new BombPartyRoomModel($pdo);
    $now = request_now_db();

    // -----------------------------------------------------------------------
    // Migration (ready column, idempotent)
    // -----------------------------------------------------------------------
    $migration = $root . '/database/migrations/2026-12-15_phase-4.9b_bomb_party_lobby.sql';
    $migrationError = null;
    try {
        runSqlFile($pdo, $migration);
        runSqlFile($pdo, $migration);
    } catch (Throwable $exception) {
        $migrationError = $exception->getMessage();
    }
    check('lobby migration re-runs without error', $migrationError, null);
    checkTrue(
        'bp_room_players.ready column exists',
        (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bp_room_players' AND COLUMN_NAME = 'ready'"
        )->fetchColumn() === 1
    );

    // -----------------------------------------------------------------------
    // QA players
    // -----------------------------------------------------------------------
    $qaA = qaPlayer($pdo, 'QA Lobby A');
    $qaB = qaPlayer($pdo, 'QA Lobby B');
    $qaC = qaPlayer($pdo, 'QA Lobby C');
    $qaD = qaPlayer($pdo, 'QA Lobby D');
    $qaE = qaPlayer($pdo, 'QA Lobby E');
    $qaF = qaPlayer($pdo, 'QA Lobby F');
    $qaG = qaPlayer($pdo, 'QA Lobby G');
    $qaH = qaPlayer($pdo, 'QA Lobby H');
    $qaPlayerIds = [$qaA, $qaB, $qaC, $qaD, $qaE, $qaF, $qaG, $qaH];

    // -----------------------------------------------------------------------
    // Create room
    // -----------------------------------------------------------------------
    $created = $model->createRoom($qaA, 2, $now);
    check('create room status', $created['status'], 'created');
    $code = (string) ($created['code'] ?? '');
    checkTrue('room code is 6 digits', preg_match('/^\d{6}$/', $code) === 1);

    $room = $model->findRoomByCode($code);
    checkTrue('room row exists', $room !== null);
    check('room status waiting', $room['status'], 'waiting');
    check('room max players', (int) $room['max_players'], 2);
    check('room host', (int) $room['host_player_id'], $qaA);

    $members = $model->getMembers((int) $room['id']);
    check('creator is first member', count($members), 1);
    check('creator seat 0', (int) $members[0]['seat_no'], 0);
    check('creator role player', $members[0]['role'], 'player');

    $duplicateCreate = $model->createRoom($qaA, 2, $now);
    check('duplicate create status', $duplicateCreate['status'], 'already_in_room');
    check('duplicate create code', (string) ($duplicateCreate['code'] ?? ''), $code);

    // Start guards moved to the match engine (Phase 4.9c) and are covered by
    // tools/test-bomb-party-match.php.

    // -----------------------------------------------------------------------
    // Join, duplicate join, ready
    // -----------------------------------------------------------------------
    $joined = $model->joinRoom($qaB, $code, $now);
    check('second player joins', $joined['status'], 'joined');
    check('second player role', $joined['role'], 'player');

    $joinedAgain = $model->joinRoom($qaB, $code, $now);
    check('duplicate join is idempotent', $joinedAgain['status'], 'already_member');
    check('duplicate join keeps 2 members', count($model->getMembers((int) $room['id'])), 2);

    $reconnect = $model->findActiveMembership($qaB, $now);
    check('reconnect finds active membership', (string) ($reconnect['code'] ?? ''), $code);

    $room = $model->findRoomByCode($code);
    $versionBeforeReady = (int) $room['state_version'];
    $ready = $model->setReady($qaB, $code, true, $now);
    check('ready status', $ready['status'], 'ok');
    $room = $model->findRoomByCode($code);
    $versionAfterReady = (int) $room['state_version'];
    check('ready bumps state version', $versionAfterReady, $versionBeforeReady + 1);

    $readyRepeat = $model->setReady($qaB, $code, true, $now);
    check('ready repeat status', $readyRepeat['status'], 'ok');
    check('ready repeat does not bump version', (int) $model->findRoomByCode($code)['state_version'], $versionAfterReady);

    // Start guards are covered by the match engine suite (4.9c+).

    // -----------------------------------------------------------------------
    // Spectators
    // -----------------------------------------------------------------------
    $spectator = $model->joinRoom($qaC, $code, $now);
    check('third player becomes spectator when full', $spectator['status'], 'joined');
    check('third player spectator role', $spectator['role'], 'spectator');

    $spectatorReady = $model->setReady($qaC, $code, true, $now);
    check('spectator cannot ready', $spectatorReady['status'], 'not_player');

    $spectatorCreate = $model->createRoom($qaC, 8, $now);
    check('member cannot create another room', $spectatorCreate['status'], 'already_in_room');

    // -----------------------------------------------------------------------
    // Polling
    // -----------------------------------------------------------------------
    $pollB = $model->pollRoom($qaB, $code, null, $now);
    check('player poll ok', $pollB['status'], 'ok');
    check('lobby poll interval', (int) $pollB['state']['next_poll_ms'], 4000);
    check('poll state has no private fields', array_key_exists('players', $pollB['state']), true);
    check('poll players expose nickname only', array_keys($pollB['state']['players'][0]), [
        'player_id', 'nickname', 'role', 'status', 'ready', 'seat_no', 'is_host',
    ]);

    $pollUnchanged = $model->pollRoom($qaB, $code, (int) $pollB['state']['state_version'], $now);
    check('poll with current version is unchanged', $pollUnchanged['status'], 'unchanged');

    $pollSpectator = $model->pollRoom($qaC, $code, null, $now);
    check('spectator poll ok', $pollSpectator['status'], 'ok');
    check('spectator poll interval', (int) $pollSpectator['state']['next_poll_ms'], 12000);

    $pollNonMember = $model->pollRoom($qaD, $code, null, $now);
    check('non-member poll rejected', $pollNonMember['status'], 'not_member');

    // -----------------------------------------------------------------------
    // Host transfer and leave
    // -----------------------------------------------------------------------
    $leaveHost = $model->leaveRoom($qaA, $code, $now);
    check('host leave status', $leaveHost['status'], 'left');
    $room = $model->findRoomByCode($code);
    check('host transferred to next player', (int) $room['host_player_id'], $qaB);
    check('left player removed from room', count($model->getMembers((int) $room['id'])), 2);

    $leaveAgain = $model->leaveRoom($qaA, $code, $now);
    check('leave is idempotent', $leaveAgain['status'], 'left');

    // -----------------------------------------------------------------------
    // Close room
    // -----------------------------------------------------------------------
    $closeNonHost = $model->closeRoom($qaC, $code, $now);
    check('close rejects non-host', $closeNonHost['status'], 'not_host');

    $closeHost = $model->closeRoom($qaB, $code, $now);
    check('host closes room', $closeHost['status'], 'closed');

    $closeAgain = $model->closeRoom($qaB, $code, $now);
    check('close repeat is idempotent', $closeAgain['status'], 'already_closed');

    $pollClosed = $model->pollRoom($qaB, $code, null, $now);
    check('poll on closed room', $pollClosed['status'], 'room_closed');

    // -----------------------------------------------------------------------
    // Room expiration
    // -----------------------------------------------------------------------
    $expiring = $model->createRoom($qaE, 8, $now);
    check('expiring room created', $expiring['status'], 'created');
    $expiringCode = (string) $expiring['code'];
    $stmt = $pdo->prepare("UPDATE bp_rooms SET expires_at = '2000-01-01 00:00:00.000' WHERE code = ?");
    $stmt->execute([$expiringCode]);

    $pollExpired = $model->pollRoom($qaE, $expiringCode, null, $now);
    check('poll on expired room', $pollExpired['status'], 'room_closed');
    check('expired room marked expired', $model->findRoomByCode($expiringCode)['status'], 'expired');

    $createAfterExpiry = $model->createRoom($qaE, 8, $now);
    check('expired room does not block a new room', $createAfterExpiry['status'], 'created');

    // -----------------------------------------------------------------------
    // Unknown room code
    // -----------------------------------------------------------------------
    $joinMissing = $model->joinRoom($qaD, '000000', $now);
    check('unknown room code', $joinMissing['status'], 'room_not_found');

    // -----------------------------------------------------------------------
    // Concurrent joins (two real PHP processes)
    // -----------------------------------------------------------------------
    $concRoom = $model->createRoom($qaF, 8, request_now_db());
    check('concurrency room created', $concRoom['status'], 'created');
    $concCode = (string) $concRoom['code'];

    $barrier = rtrim(sys_get_temp_dir(), '/\\') . '/bp-barrier-' . bin2hex(random_bytes(6));
    $workerG = spawnJoinWorker($concCode, $qaG, $barrier);
    $workerH = spawnJoinWorker($concCode, $qaH, $barrier);
    usleep(250000);
    file_put_contents($barrier, 'go');

    $resultG = finishWorker($workerG);
    $resultH = finishWorker($workerH);
    @unlink($barrier);

    $decodedG = json_decode($resultG['stdout'], true);
    $decodedH = json_decode($resultH['stdout'], true);
    if ($resultG['exit'] !== 0 || $resultH['exit'] !== 0) {
        fwrite(STDOUT, 'worker G stderr: ' . trim($resultG['stderr']) . PHP_EOL);
        fwrite(STDOUT, 'worker H stderr: ' . trim($resultH['stderr']) . PHP_EOL);
    }
    check('worker G exit code', $resultG['exit'], 0);
    check('worker H exit code', $resultH['exit'], 0);
    check('worker G joined', is_array($decodedG) ? ($decodedG['status'] ?? '') : '', 'joined');
    check('worker H joined', is_array($decodedH) ? ($decodedH['status'] ?? '') : '', 'joined');

    $concMembers = $model->getMembers((int) $model->findRoomByCode($concCode)['id']);
    check('concurrent joins produce 3 members', count($concMembers), 3);
    $seats = array_map(static function (array $member): int {
        return (int) $member['seat_no'];
    }, $concMembers);
    check('concurrent seats are unique', count(array_unique($seats)), 3);

    // -----------------------------------------------------------------------
    // Rate limiter
    // -----------------------------------------------------------------------
    $bucket = 'bp_test_' . bin2hex(random_bytes(6));
    check('rate slot 1 allowed', RateLimiter::consume($bucket, 2, 60)['allowed'], true);
    check('rate slot 2 allowed', RateLimiter::consume($bucket, 2, 60)['allowed'], true);
    $denied = RateLimiter::consume($bucket, 2, 60);
    check('rate slot 3 denied', $denied['allowed'], false);
    checkTrue('rate retry_after positive', $denied['retry_after'] > 0);
    RateLimiter::clearBuckets(['bp_test_']);
    check('rate limiter bucket cleared', RateLimiter::consume($bucket, 2, 60)['allowed'], true);
    RateLimiter::clearBuckets(['bp_test_']);

    // -----------------------------------------------------------------------
    // Feature flag and invariants
    // -----------------------------------------------------------------------
    check('feature flag default false', BombPartyConfig::enabled(), false);
    $invariantOk = true;
    try {
        BombPartyConfig::assertInvariants(BombPartyConfig::all());
    } catch (Throwable $exception) {
        $invariantOk = false;
    }
    check('config invariants hold', $invariantOk, true);
} finally {
    if ($qaPlayerIds !== []) {
        $placeholders = implode(',', array_fill(0, count($qaPlayerIds), '?'));
        $stmt = $pdo->prepare('DELETE FROM players WHERE id IN (' . $placeholders . ')');
        $stmt->execute($qaPlayerIds);
    }
    RateLimiter::clearBuckets(['bp_create_', 'bp_join_', 'bp_ready_', 'bp_host_', 'bp_test_']);
}

// ---------------------------------------------------------------------------
// QA cleanup verification
// ---------------------------------------------------------------------------
check(
    'no QA rooms remain',
    (int) $pdo->query('SELECT COUNT(*) FROM bp_rooms')->fetchColumn(),
    0
);
check(
    'no QA memberships remain',
    (int) $pdo->query('SELECT COUNT(*) FROM bp_room_players')->fetchColumn(),
    0
);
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
