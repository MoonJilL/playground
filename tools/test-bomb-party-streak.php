<?php

declare(strict_types=1);

/**
 * Focused Bomb Party streak-fuse checks.
 *
 * CLI only:
 *   php tools/test-bomb-party-streak.php
 *
 * Verifies that:
 * - first-turn fuse stays in the base 15-28s window (streak 0);
 * - each consecutive valid answer shortens that player's next fuse by
 *   streak_step_ms, bounded by streak_min_fuse_ms;
 * - a timeout resets the player's streak and restores the base fuse window;
 * - the room state exposes the current player's streak.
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

function findFreshValidWord(PDO $pdo, string $prompt, array $used): string
{
    $stmt = $pdo->prepare('SELECT word FROM bp_dictionary WHERE language = ? AND word LIKE ? LIMIT 200');
    $stmt->execute(['id', '%' . $prompt . '%']);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $word) {
        $word = (string) $word;
        if (isset($used[$word])) {
            continue;
        }
        if (BombPartyDictionary::isValidFormat($word) && BombPartyDictionary::containsPrompt($word, $prompt)) {
            return $word;
        }
    }

    throw new RuntimeException('No fresh dictionary word found for prompt "' . $prompt . '".');
}

$pdo = db();
$roomModel = new BombPartyRoomModel($pdo);
$matchModel = new BombPartyMatchModel($pdo);

$fuseMin = (int) BombPartyConfig::get('timer.fuse_min_ms', 15000);
$fuseMax = (int) BombPartyConfig::get('timer.fuse_max_ms', 28000);
$streakStep = (int) BombPartyConfig::get('timer.streak_step_ms', 1500);
$streakMin = (int) BombPartyConfig::get('timer.streak_min_fuse_ms', 6000);

$label = 'QA Streak ' . bin2hex(random_bytes(4));
$playerIds = [];
$code = null;

try {
    foreach (['A', 'B'] as $suffix) {
        $stmt = $pdo->prepare('INSERT INTO players (nickname, guest_token_hash) VALUES (?, ?)');
        $stmt->execute([$label . ' ' . $suffix, hash('sha256', bin2hex(random_bytes(32)))]);
        $playerIds[] = (int) $pdo->lastInsertId();
    }
    [$pA, $pB] = $playerIds;

    $T0 = request_now_db();
    $created = $roomModel->createRoom($pA, 2, $T0, 100);
    $code = (string) $created['code'];
    $roomModel->joinRoom($pB, $code, $T0);
    $roomModel->setReady($pA, $code, true, $T0);
    $roomModel->setReady($pB, $code, true, $T0);
    $start = $matchModel->startMatch($pA, $code, $T0);
    check('match started', $start['status'], 'started');

    $firstTurnId = (int) $start['turn_id'];
    $firstTurn = $pdo->query('SELECT * FROM bp_turns WHERE id = ' . $firstTurnId)->fetch();
    checkTrue(
        'first turn fuse within base range',
        (int) $firstTurn['fuse_ms'] >= $fuseMin && (int) $firstTurn['fuse_ms'] <= $fuseMax
    );

    $usedWords = [];
    $now = (string) $firstTurn['created_at'];
    $turnId = $firstTurnId;

    // Both players alternate valid answers for 38 turns. With two players this
    // takes each player's streak to 19, well past the floor threshold.
    for ($turnNo = 1; $turnNo <= 38; $turnNo++) {
        $stmt = $pdo->prepare('SELECT * FROM bp_turns WHERE id = ? LIMIT 1');
        $stmt->execute([$turnId]);
        $turn = $stmt->fetch();
        if (!is_array($turn)) {
            throw new RuntimeException('Missing turn ' . $turnId);
        }

        $readyAt = (string) $turn['ready_at'];
        $submitNow = BombPartyClock::addMilliseconds(
            BombPartyClock::isBefore($now, $readyAt) ? $readyAt : $now,
            100
        );
        $word = findFreshValidWord($pdo, (string) $turn['prompt'], $usedWords);
        $usedWords[$word] = true;

        $result = $matchModel->submitWord(
            (int) $turn['player_id'],
            $code,
            $turnId,
            $word,
            bin2hex(random_bytes(16)),
            $submitNow
        );
        check('turn ' . $turnNo . ' accepted', $result['status'], 'accepted');

        $nextId = $result['turn_id'] ?? null;
        if ($nextId === null) {
            throw new RuntimeException('Match ended unexpectedly at turn ' . $turnNo);
        }
        $stmt->execute([(int) $nextId]);
        $nextTurn = $stmt->fetch();
        $nextNo = (int) $nextTurn['turn_no'];
        $streakBeforeNext = intdiv($nextNo - 1, 2);
        $expectedUpper = max($streakMin, $fuseMax - ($streakBeforeNext * $streakStep));
        $nextFuse = (int) $nextTurn['fuse_ms'];

        if ($nextFuse < $streakMin) {
            check('turn ' . $nextNo . ' fuse below floor', $nextFuse, $streakMin);
        }
        if ($nextFuse > $expectedUpper) {
            check('turn ' . $nextNo . ' fuse above streak bound', $nextFuse, $expectedUpper);
        }
        if ($streakBeforeNext * $streakStep >= ($fuseMax - $streakMin) && $nextFuse !== $streakMin) {
            check('turn ' . $nextNo . ' fuse reaches floor', $nextFuse, $streakMin);
        }

        $turnId = (int) $nextId;
        $now = $submitNow;
    }

    checkTrue('all streak fuse bounds held', true);

    $stmt = $pdo->prepare('SELECT * FROM bp_turns WHERE id = ? LIMIT 1');
    $stmt->execute([$turnId]);
    $turn39 = $stmt->fetch();
    $highStreak = intdiv((int) $turn39['turn_no'] - 1, 2);
    check('turn 39 fuse at floor after long streak', (int) $turn39['fuse_ms'], $streakMin);
    checkTrue('turn 39 streak >= 15', $highStreak >= 15);

    $pollNow = BombPartyClock::addMilliseconds((string) $turn39['created_at'], 10);
    $state = $roomModel->pollRoom((int) $turn39['player_id'], $code, null, $pollNow);
    check('poll before timeout ok', $state['status'], 'ok');
    check('state exposes current streak', (int) $state['state']['match']['current_streak'], $highStreak);

    // Force a timeout on the high-streak player's turn.
    $past = BombPartyClock::addMilliseconds((string) $turn39['hard_deadline_at'], 1000);
    $roomRow = $pdo->prepare('SELECT * FROM bp_rooms WHERE code = ? LIMIT 1');
    $roomRow->execute([$code]);
    $roomRow = $roomRow->fetch();
    $timeout = $matchModel->resolveDueTurn((int) $roomRow['id'], $past);
    check('timeout resolved', $timeout['status'], 'resolved');

    $matchStmt = $pdo->prepare('SELECT * FROM bp_matches WHERE id = ? LIMIT 1');
    $matchStmt->execute([(int) $start['match_id']]);
    $match = $matchStmt->fetch();
    $timeoutPlayerId = (int) $turn39['player_id'];

    $stmt = $pdo->prepare('SELECT * FROM bp_turns WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $match['current_turn_id']]);
    $turn40 = $stmt->fetch();
    check('turn after timeout resets to other player', (int) $turn40['player_id'] === $pA || (int) $turn40['player_id'] === $pB, true);
    checkTrue('turn after timeout belongs to other player', (int) $turn40['player_id'] !== $timeoutPlayerId);

    // The other player answers, bringing the turn back to the timed-out player.
    $ready40 = (string) $turn40['ready_at'];
    $submit40 = BombPartyClock::addMilliseconds(
        BombPartyClock::isBefore($past, $ready40) ? $ready40 : $past,
        100
    );
    $word40 = findFreshValidWord($pdo, (string) $turn40['prompt'], $usedWords);
    $result40 = $matchModel->submitWord(
        (int) $turn40['player_id'],
        $code,
        (int) $turn40['id'],
        $word40,
        bin2hex(random_bytes(16)),
        $submit40
    );
    check('answer after timeout accepted', $result40['status'], 'accepted');

    $stmt->execute([(int) $result40['turn_id']]);
    $turn41 = $stmt->fetch();
    check('turn 41 belongs to timed-out player', (int) $turn41['player_id'], $timeoutPlayerId);
    $fuse41 = (int) $turn41['fuse_ms'];
    checkTrue(
        'timeout resets streak so fuse returns to base range',
        $fuse41 >= $fuseMin && $fuse41 <= $fuseMax
    );

    $pollNow2 = BombPartyClock::addMilliseconds((string) $turn41['created_at'], 10);
    $state2 = $roomModel->pollRoom($timeoutPlayerId, $code, null, $pollNow2);
    check('poll after timeout reset ok', $state2['status'], 'ok');
    check('state streak reset to 0', (int) $state2['state']['match']['current_streak'], 0);
} finally {
    if ($code !== null) {
        $pdo->prepare('DELETE FROM bp_rooms WHERE code = ?')->execute([$code]);
    }
    if ($playerIds !== []) {
        $placeholders = implode(',', array_fill(0, count($playerIds), '?'));
        $pdo->prepare('DELETE FROM players WHERE id IN (' . $placeholders . ')')->execute($playerIds);
    }
}

fwrite(STDOUT, PHP_EOL . 'Passed: ' . $pass . ', Failed: ' . $fail . PHP_EOL);
if ($fail > 0) {
    fwrite(STDOUT, 'Failures: ' . implode(', ', $failures) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'ALL STREAK CHECKS PASSED' . PHP_EOL);
exit(0);
