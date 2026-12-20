<?php

declare(strict_types=1);

/**
 * Phase 4.9c Bomb Party match engine integration checks.
 *
 * CLI only:
 *   php tools/test-bomb-party-match.php
 *
 * Uses the local database from config/database.local.php. Creates isolated QA
 * players/rooms/matches and always deletes them at the end (bp_rooms children
 * cascade, bp_player_stats cascades on player delete).
 *
 * Time is simulated by passing explicit `$now` values to the model: a future
 * timestamp past a turn's hard deadline exercises the timeout path without
 * waiting in real time.
 *
 * A player can only belong to one active (waiting/playing) room at a time, so
 * every scenario group draws fresh players from a pool.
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

/**
 * Create a room, seat the given players, ready everyone, and start the match.
 *
 * @param array<int, int> $playerIds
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

/**
 * @return array<int, array<string, mixed>>
 */
function matchPlayersOf(PDO $pdo, int $matchId): array
{
    $stmt = $pdo->prepare('SELECT * FROM bp_match_players WHERE match_id = ? ORDER BY seat_no ASC');
    $stmt->execute([$matchId]);

    return $stmt->fetchAll();
}

/**
 * @return array<string, mixed>|null
 */
function matchPlayerRow(PDO $pdo, int $matchId, int $playerId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM bp_match_players WHERE match_id = ? AND player_id = ? LIMIT 1');
    $stmt->execute([$matchId, $playerId]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

function newActionId(): string
{
    return bin2hex(random_bytes(16));
}

/**
 * Force the current turn of a room past its hard deadline and resolve it.
 *
 * @return array{turn: array<string, mixed>, resolution: array<string, mixed>, now: string}
 */
function timeoutCurrentTurn(BombPartyMatchModel $matchModel, PDO $pdo, string $code): array
{
    $room = roomOf($pdo, $code);
    $match = matchOfRoom($pdo, $code);
    $turn = turnOf($pdo, (int) $match['current_turn_id']);
    $past = BombPartyClock::addMilliseconds((string) $turn['hard_deadline_at'], 1000);
    $resolution = $matchModel->resolveDueTurn((int) $room['id'], $past);

    return ['turn' => $turn, 'resolution' => $resolution, 'now' => $past];
}

/**
 * Find a dictionary word that contains the prompt and passes the format rule.
 */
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

    throw new RuntimeException('No dictionary word found for prompt "' . $prompt . '".');
}

/**
 * Find a dictionary word that does NOT contain the prompt (missing_prompt test).
 */
function findWordWithoutPrompt(PDO $pdo, string $prompt): string
{
    $stmt = $pdo->prepare('SELECT word FROM bp_dictionary WHERE word NOT LIKE ? LIMIT 50');
    $stmt->execute(['%' . $prompt . '%']);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $word) {
        $word = (string) $word;
        if (BombPartyDictionary::isValidFormat($word) && !BombPartyDictionary::containsPrompt($word, $prompt)) {
            return $word;
        }
    }

    throw new RuntimeException('No dictionary word without prompt "' . $prompt . '" found.');
}

/**
 * Build a valid-format word that contains the prompt but is not in the dictionary.
 */
function makeFakeWord(string $prompt, BombPartyDictionary $dictionary): string
{
    $word = $prompt . 'qqzxwv';
    $guard = 0;
    while ($dictionary->exists($word) && $guard < 10) {
        $word .= 'q';
        $guard++;
    }

    return $word;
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
    $roomModel = new BombPartyRoomModel($pdo);
    $matchModel = new BombPartyMatchModel($pdo);
    $dictionary = new BombPartyDictionary($pdo);
    $T0 = request_now_db();

    // Fresh player pool: one active room per player at a time.
    $pool = [];
    for ($i = 0; $i < 32; $i++) {
        $pool[] = qaPlayer($pdo, 'QA Match ' . $i);
    }
    $qaPlayerIds = $pool;
    $cursor = 0;
    $take = static function (int $n) use (&$pool, &$cursor): array {
        $slice = array_slice($pool, $cursor, $n);
        $cursor += $n;

        return $slice;
    };

    // -----------------------------------------------------------------------
    // 1. Match initialization guards
    // -----------------------------------------------------------------------
    [$guardHost, $guardOther, $guardSolo] = $take(3);

    $soloRoom = $roomModel->createRoom($guardSolo, 2, $T0, 100);
    $soloCode = (string) $soloRoom['code'];
    $roomModel->setReady($guardSolo, $soloCode, true, $T0);
    $soloStart = $matchModel->startMatch($guardSolo, $soloCode, $T0);
    check('start with 1 player rejected', $soloStart['status'], 'invalid_player_count');

    $nrRoom = $roomModel->createRoom($guardHost, 2, $T0, 100);
    $nrCode = (string) $nrRoom['code'];
    $roomModel->joinRoom($guardOther, $nrCode, $T0);
    $roomModel->setReady($guardHost, $nrCode, true, $T0);
    // guardOther is intentionally not ready.
    $notReadyStart = $matchModel->startMatch($guardHost, $nrCode, $T0);
    check('start with unready player rejected', $notReadyStart['status'], 'players_not_ready');
    check('not-ready reports waiting count', (int) ($notReadyStart['waiting'] ?? 0), 1);

    $nonHostStart = $matchModel->startMatch($guardOther, $nrCode, $T0);
    check('non-host cannot start', $nonHostStart['status'], 'not_host');

    // -----------------------------------------------------------------------
    // 2. Successful match start (2 players) + turn schedule
    // -----------------------------------------------------------------------
    [$pA, $pB] = $take(2);
    $start = startReadyMatch($roomModel, [$pA, $pB], $T0);
    $code = $start['code'];
    check('match start status', $start['result']['status'], 'started');
    $matchId = (int) $start['result']['match_id'];
    $firstTurnId = (int) $start['result']['turn_id'];

    $room = roomOf($pdo, $code);
    check('room now playing', $room['status'], 'playing');
    check('room active match id', (int) $room['active_match_id'], $matchId);

    $match = matchOfRoom($pdo, $code);
    check('match status playing', $match['status'], 'playing');
    check('match alive count', (int) $match['alive_count'], 2);
    check('match turn count', (int) $match['turn_count'], 1);
    check('match current turn', (int) $match['current_turn_id'], $firstTurnId);
    checkTrue('match has a current player', in_array((int) $match['current_player_id'], [$pA, $pB], true));
    checkTrue('settings json is valid', is_array(json_decode((string) $match['settings_json'], true)));

    $participants = matchPlayersOf($pdo, $matchId);
    check('two match participants', count($participants), 2);
    check(
        'participant seats unique',
        count(array_unique(array_map(static fn ($p) => (int) $p['seat_no'], $participants))),
        2
    );
    checkTrue(
        'all participants alive',
        count(array_filter($participants, static fn ($p) => $p['status'] === 'alive')) === 2
    );
    check(
        'all participants start with 3 lives',
        array_unique(array_map(static fn ($p) => (int) $p['lives_remaining'], $participants)),
        [3]
    );

    $turn = turnOf($pdo, $firstTurnId);
    check('first turn active', $turn['status'], 'active');
    check('first turn no', (int) $turn['turn_no'], 1);
    check('first turn player is current player', (int) $turn['player_id'], (int) $match['current_player_id']);
    checkTrue('first turn prompt set', preg_match('/^[a-z]{2,3}$/', (string) $turn['prompt']) === 1);
    $fuseMs = (int) $turn['fuse_ms'];
    checkTrue('fuse within range', $fuseMs >= 15000 && $fuseMs <= 28000);
    check(
        'ready_at = created_at + countdown',
        BombPartyClock::millisecondsBetween((string) $turn['created_at'], (string) $turn['ready_at']),
        5000
    );
    check(
        'bomb_deadline = ready_at + fuse',
        BombPartyClock::millisecondsBetween((string) $turn['ready_at'], (string) $turn['bomb_deadline_at']),
        $fuseMs
    );
    check(
        'hard_deadline = bomb_deadline + grace',
        BombPartyClock::millisecondsBetween((string) $turn['bomb_deadline_at'], (string) $turn['hard_deadline_at']),
        500
    );

    $doubleStart = $matchModel->startMatch($pA, $code, $T0);
    check('double start rejected', $doubleStart['status'], 'room_not_waiting');

    $currentPlayerId = (int) $match['current_player_id'];
    $otherPlayerId = $currentPlayerId === $pA ? $pB : $pA;

    // -----------------------------------------------------------------------
    // 3. Word submission — happy path
    // -----------------------------------------------------------------------
    $prompt1 = (string) $turn['prompt'];
    $word1 = findValidWord($pdo, $prompt1);

    // Phase 9E-2: the first turn starts with a server-enforced countdown.
    $tooEarly = $matchModel->submitWord(
        $currentPlayerId,
        $code,
        $firstTurnId,
        $word1,
        newActionId(),
        BombPartyClock::addMilliseconds((string) $turn['ready_at'], -1)
    );
    check('submit before ready_at rejected', $tooEarly['status'], 'turn_not_started');
    check(
        'early submit reports ready_at',
        $tooEarly['ready_at'] ?? null,
        BombPartyClock::toIso((string) $turn['ready_at'])
    );
    check('early submit leaves turn active', turnOf($pdo, $firstTurnId)['status'], 'active');

    $firstReady = BombPartyClock::addMilliseconds((string) $turn['ready_at'], 100);
    $submitOk = $matchModel->submitWord($currentPlayerId, $code, $firstTurnId, $word1, newActionId(), $firstReady);
    check('valid word accepted', $submitOk['status'], 'accepted');
    check('accepted word normalized', $submitOk['word'], BombPartyDictionary::normalize($word1));

    $wordRow = $pdo->prepare('SELECT * FROM bp_words WHERE match_id = ? AND word = ? LIMIT 1');
    $wordRow->execute([$matchId, BombPartyDictionary::normalize($word1)]);
    $wordRow = $wordRow->fetch();
    checkTrue('word persisted', is_array($wordRow));
    check('word credited to player', (int) $wordRow['player_id'], $currentPlayerId);

    $turnAfter = turnOf($pdo, $firstTurnId);
    check('first turn completed', $turnAfter['status'], 'completed');
    check('first turn resolution word', $turnAfter['resolution'], 'word');

    $secondTurns = turnsOfMatch($pdo, $matchId);
    check('second turn created', count($secondTurns), 2);
    $secondTurn = $secondTurns[1];
    check('second turn no', (int) $secondTurn['turn_no'], 2);
    check('second turn active', $secondTurn['status'], 'active');
    check('second turn goes to other player', (int) $secondTurn['player_id'], $otherPlayerId);
    checkTrue(
        'second turn created_at monotonic',
        BombPartyClock::isBefore((string) $turn['created_at'], (string) $secondTurn['created_at'])
    );
    check(
        'second turn has no countdown',
        BombPartyClock::millisecondsBetween((string) $secondTurn['created_at'], (string) $secondTurn['ready_at']),
        0
    );

    $matchAfter = matchOfRoom($pdo, $code);
    check('match current turn advanced', (int) $matchAfter['current_turn_id'], (int) $secondTurn['id']);
    check('match turn count advanced', (int) $matchAfter['turn_count'], 2);
    check('match alive count unchanged', (int) $matchAfter['alive_count'], 2);

    check('words_valid incremented', (int) matchPlayerRow($pdo, $matchId, $currentPlayerId)['words_valid'], 1);

    // Submitting again to the now-completed turn with a fresh action id.
    $completedRetry = $matchModel->submitWord($currentPlayerId, $code, $firstTurnId, $word1, newActionId(), $firstReady);
    check('submit on completed turn is turn_expired', $completedRetry['status'], 'turn_expired');

    // -----------------------------------------------------------------------
    // 4. Word submission — validation failures
    // -----------------------------------------------------------------------
    $secondTurnId = (int) $secondTurn['id'];
    $secondPrompt = (string) $secondTurn['prompt'];
    // The second turn is created from the first submission timestamp, so later
    // submissions use a clock at or past its created_at.
    $T1 = BombPartyClock::addMilliseconds((string) $secondTurn['created_at'], 100);

    // Out of turn.
    $outOfTurn = $matchModel->submitWord($currentPlayerId, $code, $secondTurnId, $word1, newActionId(), $T1);
    check('out-of-turn submit rejected', $outOfTurn['status'], 'not_your_turn');

    // Missing prompt: a real dictionary word that does not contain the prompt.
    $missingWord = findWordWithoutPrompt($pdo, $secondPrompt);
    $missing = $matchModel->submitWord($otherPlayerId, $code, $secondTurnId, $missingWord, newActionId(), $T1);
    check('missing prompt rejected', $missing['status'], 'invalid_word');
    check('missing prompt reason', $missing['reason'] ?? null, BombPartyDictionary::ERROR_NO_PROMPT);

    // Not in dictionary: contains the prompt, valid format, but not a real word.
    $fakeWord = makeFakeWord($secondPrompt, $dictionary);
    $notFound = $matchModel->submitWord($otherPlayerId, $code, $secondTurnId, $fakeWord, newActionId(), $T1);
    check('not-in-dictionary rejected', $notFound['status'], 'invalid_word');
    check('not-in-dictionary reason', $notFound['reason'] ?? null, BombPartyDictionary::ERROR_NOT_FOUND);

    // Bad format (too short).
    $badFormat = $matchModel->submitWord($otherPlayerId, $code, $secondTurnId, 'ab', newActionId(), $T1);
    check('bad format rejected', $badFormat['status'], 'invalid_word');
    check('bad format reason', $badFormat['reason'] ?? null, BombPartyDictionary::ERROR_INVALID_FORMAT);

    // Non-alpha.
    $nonAlpha = $matchModel->submitWord($otherPlayerId, $code, $secondTurnId, 'abc123', newActionId(), $T1);
    check('non-alpha rejected', $nonAlpha['status'], 'invalid_word');
    check('non-alpha reason', $nonAlpha['reason'] ?? null, BombPartyDictionary::ERROR_INVALID_FORMAT);

    // Submit with no running match.
    $noMatch = $matchModel->submitWord($guardSolo, $soloCode, $firstTurnId, $word1, newActionId(), $T0);
    check('submit without match rejected', $noMatch['status'], 'match_not_playing');

    // Duplicate word across the match: force the active prompt to a prefix of word1.
    $dupPrompt = substr($word1, 0, 3);
    $pdo->prepare('UPDATE bp_turns SET prompt = ? WHERE id = ?')->execute([$dupPrompt, $secondTurnId]);
    $dupSubmit = $matchModel->submitWord($otherPlayerId, $code, $secondTurnId, $word1, newActionId(), $T1);
    check('duplicate word rejected', $dupSubmit['status'], 'invalid_word');
    check('duplicate word reason', $dupSubmit['reason'] ?? null, BombPartyDictionary::ERROR_ALREADY_USED);

    // -----------------------------------------------------------------------
    // 5. True idempotency: same action id + same payload returns duplicate
    // -----------------------------------------------------------------------
    [$iA, $iB] = $take(2);
    $idem = startReadyMatch($roomModel, [$iA, $iB], $T0);
    $idemCode = $idem['code'];
    $idemMatch = matchOfRoom($pdo, $idemCode);
    $idemTurn = turnOf($pdo, (int) $idemMatch['current_turn_id']);
    $idemPlayer = (int) $idemMatch['current_player_id'];
    $idemWord = findValidWord($pdo, (string) $idemTurn['prompt']);
    $idemAction = newActionId();
    $idemReady = BombPartyClock::addMilliseconds((string) $idemTurn['ready_at'], 100);

    $firstSubmit = $matchModel->submitWord($idemPlayer, $idemCode, (int) $idemTurn['id'], $idemWord, $idemAction, $idemReady);
    check('idempotency first submit accepted', $firstSubmit['status'], 'accepted');
    $retrySubmit = $matchModel->submitWord($idemPlayer, $idemCode, (int) $idemTurn['id'], $idemWord, $idemAction, $idemReady);
    check('idempotency retry is duplicate', $retrySubmit['status'], 'duplicate');

    $conflict = $matchModel->submitWord($idemPlayer, $idemCode, (int) $idemTurn['id'], 'katakata', $idemAction, $idemReady);
    check('same action id different word conflicts', $conflict['status'], 'action_conflict');

    // -----------------------------------------------------------------------
    // 6. Timeout via late submit (past hard deadline) + finish + stats
    // -----------------------------------------------------------------------
    [$tA, $tB] = $take(2);
    $timeout = startReadyMatch($roomModel, [$tA, $tB], $T0);
    $timeoutCode = $timeout['code'];
    $timeoutMatch = matchOfRoom($pdo, $timeoutCode);
    $timeoutMatchId = (int) $timeoutMatch['id'];
    $timeoutTurn = turnOf($pdo, (int) $timeoutMatch['current_turn_id']);
    $timeoutPlayer = (int) $timeoutMatch['current_player_id'];
    $timeoutOther = $timeoutPlayer === $tA ? $tB : $tA;
    $pastDeadline = BombPartyClock::addMilliseconds((string) $timeoutTurn['hard_deadline_at'], 1000);

    $lateSubmit = $matchModel->submitWord(
        $timeoutPlayer,
        $timeoutCode,
        (int) $timeoutTurn['id'],
        findValidWord($pdo, (string) $timeoutTurn['prompt']),
        newActionId(),
        $pastDeadline
    );
    check('late submit returns turn_expired', $lateSubmit['status'], 'turn_expired');

    $resolvedTurn = turnOf($pdo, (int) $timeoutTurn['id']);
    check('turn expired by late submit', $resolvedTurn['status'], 'expired');
    check('turn resolution timeout', $resolvedTurn['resolution'], 'timeout');

    // Phase 9E-2: one timeout costs exactly one life. The player stays alive
    // (and the match keeps playing) until their third timeout.
    $afterFirstTimeout = matchPlayerRow($pdo, $timeoutMatchId, $timeoutPlayer);
    check('first timeout leaves 2 lives', (int) $afterFirstTimeout['lives_remaining'], 2);
    check('first timeout keeps player alive', $afterFirstTimeout['status'], 'alive');
    check('first timeout does not set eliminated_at', $afterFirstTimeout['eliminated_at'], null);
    check('first timeout does not set placement', $afterFirstTimeout['placement'], null);

    $matchAfterFirst = matchOfRoom($pdo, $timeoutCode);
    check('match still playing after first timeout', $matchAfterFirst['status'], 'playing');
    check('alive count unchanged after first timeout', (int) $matchAfterFirst['alive_count'], 2);
    check('turn passes to the other player', (int) $matchAfterFirst['current_player_id'], $timeoutOther);
    $timeoutSecondTurn = turnOf($pdo, (int) $matchAfterFirst['current_turn_id']);
    check(
        'next turn has no countdown',
        BombPartyClock::millisecondsBetween((string) $timeoutSecondTurn['created_at'], (string) $timeoutSecondTurn['ready_at']),
        0
    );

    // Turn 2: the other player times out and loses one life as well.
    $step2 = timeoutCurrentTurn($matchModel, $pdo, $timeoutCode);
    check('second timeout resolved', $step2['resolution']['status'], 'resolved');
    check('second timeout hits the other player', (int) $step2['turn']['player_id'], $timeoutOther);
    $otherAfterFirst = matchPlayerRow($pdo, $timeoutMatchId, $timeoutOther);
    check('other player down to 2 lives', (int) $otherAfterFirst['lives_remaining'], 2);
    check('other player still alive', $otherAfterFirst['status'], 'alive');
    check('match still playing after both lost one life', matchOfRoom($pdo, $timeoutCode)['status'], 'playing');

    // Turn 3: first player's second timeout leaves them alive with 1 life.
    $step3 = timeoutCurrentTurn($matchModel, $pdo, $timeoutCode);
    check('third timeout resolved', $step3['resolution']['status'], 'resolved');
    check('third timeout hits the first player', (int) $step3['turn']['player_id'], $timeoutPlayer);
    $afterSecondTimeout = matchPlayerRow($pdo, $timeoutMatchId, $timeoutPlayer);
    check('second timeout leaves 1 life', (int) $afterSecondTimeout['lives_remaining'], 1);
    check('player still alive at one life', $afterSecondTimeout['status'], 'alive');
    check('player not eliminated at one life', $afterSecondTimeout['eliminated_at'], null);
    check('match still playing at one life', matchOfRoom($pdo, $timeoutCode)['status'], 'playing');

    // Turn 4: other player's second timeout leaves them alive with 1 life.
    $step4 = timeoutCurrentTurn($matchModel, $pdo, $timeoutCode);
    check('fourth timeout resolved', $step4['resolution']['status'], 'resolved');
    check('fourth timeout hits the other player', (int) $step4['turn']['player_id'], $timeoutOther);
    $otherAfterSecond = matchPlayerRow($pdo, $timeoutMatchId, $timeoutOther);
    check('other player down to 1 life', (int) $otherAfterSecond['lives_remaining'], 1);
    check('other player still alive at one life', $otherAfterSecond['status'], 'alive');
    check('match still playing at one life each', matchOfRoom($pdo, $timeoutCode)['status'], 'playing');

    // Turn 5: first player's third timeout eliminates them at zero lives.
    $step5 = timeoutCurrentTurn($matchModel, $pdo, $timeoutCode);
    check('fifth timeout resolved', $step5['resolution']['status'], 'resolved');
    check('fifth timeout hits the first player', (int) $step5['turn']['player_id'], $timeoutPlayer);

    $eliminatedPlayer = matchPlayerRow($pdo, $timeoutMatchId, $timeoutPlayer);
    check('player eliminated at zero lives', $eliminatedPlayer['status'], 'eliminated');
    check('eliminated lives_remaining is 0', (int) $eliminatedPlayer['lives_remaining'], 0);
    check('elimination reason timeout', $eliminatedPlayer['eliminated_reason'], 'timeout');
    check(
        'eliminated_at equals bomb deadline',
        (string) $eliminatedPlayer['eliminated_at'],
        (string) $step5['turn']['bomb_deadline_at']
    );
    check('eliminated placement', (int) $eliminatedPlayer['placement'], 2);

    $roomPlayersElim = $pdo->prepare('SELECT status FROM bp_room_players WHERE room_id = ? AND player_id = ?');
    $roomPlayersElim->execute([(int) roomOf($pdo, $timeoutCode)['id'], $timeoutPlayer]);
    check('room membership marked eliminated', $roomPlayersElim->fetchColumn(), 'eliminated');

    $timeoutMatchAfter = matchOfRoom($pdo, $timeoutCode);
    check('alive count decremented', (int) $timeoutMatchAfter['alive_count'], 1);
    check('match finished after elimination', $timeoutMatchAfter['status'], 'finished');
    check('winner is the survivor', (int) $timeoutMatchAfter['winner_player_id'], $timeoutOther);

    $winnerRow = matchPlayerRow($pdo, $timeoutMatchId, $timeoutOther);
    check('winner status', $winnerRow['status'], 'winner');
    check('winner placement', (int) $winnerRow['placement'], 1);
    check('winner keeps 1 life at finish', (int) $winnerRow['lives_remaining'], 1);

    check('room finished', roomOf($pdo, $timeoutCode)['status'], 'finished');

    $statsWinner = $pdo->prepare('SELECT matches_played, wins, eliminations, best_placement FROM bp_player_stats WHERE player_id = ?');
    $statsWinner->execute([$timeoutOther]);
    $statsWinner = $statsWinner->fetch();
    check('winner stats matches_played', (int) $statsWinner['matches_played'], 1);
    check('winner stats wins', (int) $statsWinner['wins'], 1);
    check('winner stats no eliminations', (int) $statsWinner['eliminations'], 0);
    check('winner stats best_placement', (int) $statsWinner['best_placement'], 1);

    $statsLoser = $pdo->prepare('SELECT matches_played, wins, eliminations, best_placement FROM bp_player_stats WHERE player_id = ?');
    $statsLoser->execute([$timeoutPlayer]);
    $statsLoser = $statsLoser->fetch();
    check('loser stats matches_played', (int) $statsLoser['matches_played'], 1);
    check('loser stats wins', (int) $statsLoser['wins'], 0);
    check('loser stats eliminations', (int) $statsLoser['eliminations'], 1);
    check('loser stats best_placement', (int) $statsLoser['best_placement'], 2);

    // -----------------------------------------------------------------------
    // 7. Timeout idempotency and no double life loss / elimination
    // -----------------------------------------------------------------------
    [$iaA, $iaB] = $take(2);
    $idemTimeout = startReadyMatch($roomModel, [$iaA, $iaB], $T0);
    $idemTimeoutCode = $idemTimeout['code'];
    $idemTimeoutMatch = matchOfRoom($pdo, $idemTimeoutCode);
    $idemTimeoutMatchId = (int) $idemTimeoutMatch['id'];
    $idemTimeoutTurn = turnOf($pdo, (int) $idemTimeoutMatch['current_turn_id']);
    $idemTimeoutPlayer = (int) $idemTimeoutTurn['player_id'];
    $idemPast = BombPartyClock::addMilliseconds((string) $idemTimeoutTurn['hard_deadline_at'], 1000);
    $idemRoomId = (int) roomOf($pdo, $idemTimeoutCode)['id'];

    $resolve1 = $matchModel->resolveDueTurn($idemRoomId, $idemPast);
    check('first resolve resolves turn', $resolve1['status'], 'resolved');
    $resolve2 = $matchModel->resolveDueTurn($idemRoomId, $idemPast);
    check('second resolve is a no-op', $resolve2['status'], 'not_due');
    check(
        'repeat resolve does not double-decrement lives',
        (int) matchPlayerRow($pdo, $idemTimeoutMatchId, $idemTimeoutPlayer)['lives_remaining'],
        2
    );
    check('match continues after one timeout', matchOfRoom($pdo, $idemTimeoutCode)['status'], 'playing');

    // Drive the remaining turns to their deadlines until the third timeout of
    // one player eliminates them. Each timeout must decrement exactly one life.
    $timeoutCounts = [$idemTimeoutPlayer => 1];
    $finalStep = null;
    for ($guard = 0; $guard < 6; $guard++) {
        if (matchOfRoom($pdo, $idemTimeoutCode)['status'] !== 'playing') {
            break;
        }
        $step = timeoutCurrentTurn($matchModel, $pdo, $idemTimeoutCode);
        check('follow-up timeout resolved #' . ($guard + 2), $step['resolution']['status'], 'resolved');
        $actor = (int) $step['turn']['player_id'];
        $timeoutCounts[$actor] = ($timeoutCounts[$actor] ?? 0) + 1;
        $actorRow = matchPlayerRow($pdo, $idemTimeoutMatchId, $actor);
        $expectedLives = 3 - $timeoutCounts[$actor];
        check('timeout #' . $timeoutCounts[$actor] . ' decrements exactly one life', (int) $actorRow['lives_remaining'], $expectedLives);
        if ($expectedLives > 0) {
            check('timeout #' . $timeoutCounts[$actor] . ' keeps player alive', $actorRow['status'], 'alive');
        } else {
            check('third timeout eliminates player', $actorRow['status'], 'eliminated');
            check('eliminated player lives stay at zero', (int) $actorRow['lives_remaining'], 0);
            $finalStep = $step;
        }
    }

    check('elimination required exactly three timeouts', max($timeoutCounts), 3);
    check('match finished after elimination', matchOfRoom($pdo, $idemTimeoutCode)['status'], 'finished');

    // Re-resolving after the match finished must not touch lives or placements.
    $repeatPast = $finalStep !== null ? $finalStep['now'] : $idemPast;
    $resolveAgain = $matchModel->resolveDueTurn($idemRoomId, $repeatPast);
    check('resolve after finish is not_playing', $resolveAgain['status'], 'not_playing');
    check(
        'eliminated player lives stay at zero after repeat',
        (int) matchPlayerRow($pdo, $idemTimeoutMatchId, $idemTimeoutPlayer)['lives_remaining'],
        0
    );

    // A two-player timeout finish: the survivor becomes "winner", so there is
    // no "alive" row left. Verify the split instead.
    $winnerRows = $pdo->prepare('SELECT COUNT(*) FROM bp_match_players WHERE match_id = ? AND status = \'winner\'');
    $winnerRows->execute([$idemTimeoutMatchId]);
    check('exactly one winner after timeout', (int) $winnerRows->fetchColumn(), 1);

    $elimCount = $pdo->prepare('SELECT COUNT(*) FROM bp_match_players WHERE match_id = ? AND status = \'eliminated\'');
    $elimCount->execute([$idemTimeoutMatchId]);
    check('exactly one eliminated after timeout', (int) $elimCount->fetchColumn(), 1);

    $aliveCount = $pdo->prepare('SELECT COUNT(*) FROM bp_match_players WHERE match_id = ? AND status = \'alive\'');
    $aliveCount->execute([$idemTimeoutMatchId]);
    check('no alive rows after a finishing timeout', (int) $aliveCount->fetchColumn(), 0);

    // -----------------------------------------------------------------------
    // 8. Leave during match (forfeit)
    // -----------------------------------------------------------------------
    // 8a. two players: current player forfeits -> match finishes.
    [$lA, $lB] = $take(2);
    $leave = startReadyMatch($roomModel, [$lA, $lB], $T0);
    $leaveCode = $leave['code'];
    $leaveMatch = matchOfRoom($pdo, $leaveCode);
    $leaveMatchId = (int) $leaveMatch['id'];
    $leavePlayer = (int) $leaveMatch['current_player_id'];
    $leaveOther = $leavePlayer === $lA ? $lB : $lA;

    $forfeit = $matchModel->leaveDuringMatch($leavePlayer, $leaveCode, $T0);
    check('forfeit status', $forfeit['status'], 'left');

    $forfeitRow = matchPlayerRow($pdo, $leaveMatchId, $leavePlayer);
    check('forfeited player eliminated', $forfeitRow['status'], 'eliminated');
    check('forfeit reason left', $forfeitRow['eliminated_reason'], 'left');
    check('forfeit zeroes remaining lives', (int) $forfeitRow['lives_remaining'], 0);

    $leaveMatchAfter = matchOfRoom($pdo, $leaveCode);
    check('match finished after forfeit to one', (int) $leaveMatchAfter['alive_count'], 1);
    check('forfeit finished match', $leaveMatchAfter['status'], 'finished');
    check('forfeit winner', (int) $leaveMatchAfter['winner_player_id'], $leaveOther);

    // An eliminated player leaving later must not touch the match again.
    $elimLeave = $matchModel->leaveDuringMatch($leavePlayer, $leaveCode, $T0);
    check('eliminated player leave is a no-op', $elimLeave['status'], 'left');
    check(
        'eliminated leave keeps alive count',
        (int) matchOfRoom($pdo, $leaveCode)['alive_count'],
        1
    );

    // 8b. three players: a forfeit keeps the match running and skips the leaver.
    [$m1, $m2, $m3] = $take(3);
    $multi = startReadyMatch($roomModel, [$m1, $m2, $m3], $T0);
    $multiCode = $multi['code'];
    $multiMatch = matchOfRoom($pdo, $multiCode);
    $multiMatchId = (int) $multiMatch['id'];
    $multiCurrent = (int) $multiMatch['current_player_id'];

    $multiForfeit = $matchModel->leaveDuringMatch($multiCurrent, $multiCode, $T0);
    check('multi forfeit status', $multiForfeit['status'], 'left');
    $multiMatchAfter = matchOfRoom($pdo, $multiCode);
    check('multi match still playing', $multiMatchAfter['status'], 'playing');
    check('multi alive count decremented', (int) $multiMatchAfter['alive_count'], 2);

    $multiTurns = turnsOfMatch($pdo, $multiMatchId);
    check('multi created a second turn', count($multiTurns), 2);
    $multiNextTurn = $multiTurns[1];
    check('multi next turn active', $multiNextTurn['status'], 'active');
    checkTrue('multi next turn skips the leaver', (int) $multiNextTurn['player_id'] !== $multiCurrent);
    checkTrue('multi next turn player is alive', in_array((int) $multiNextTurn['player_id'], [$m1, $m2, $m3], true));

    // -----------------------------------------------------------------------
    // 9. Host closes during match -> abandoned, no winner, no stats
    // -----------------------------------------------------------------------
    [$cA, $cB] = $take(2);
    $close = startReadyMatch($roomModel, [$cA, $cB], $T0);
    $closeCode = $close['code'];
    $closeMatch = matchOfRoom($pdo, $closeCode);
    $closeMatchId = (int) $closeMatch['id'];

    $closeStatsBefore = $pdo->prepare('SELECT COUNT(*) FROM bp_player_stats WHERE player_id IN (?, ?)');
    $closeStatsBefore->execute([$cA, $cB]);
    $closeStatsBefore = (int) $closeStatsBefore->fetchColumn();

    $closed = $matchModel->closeDuringMatch($cA, $closeCode, $T0);
    check('host closes during match', $closed['status'], 'closed');

    $closeMatchAfter = matchOfRoom($pdo, $closeCode);
    check('match abandoned', $closeMatchAfter['status'], 'abandoned');
    check('abandoned has no winner', $closeMatchAfter['winner_player_id'], null);
    check('room abandoned', roomOf($pdo, $closeCode)['status'], 'abandoned');

    $closeActiveTurn = $pdo->prepare('SELECT status FROM bp_turns WHERE match_id = ? AND status = \'active\'');
    $closeActiveTurn->execute([$closeMatchId]);
    check('no active turn after abandon', $closeActiveTurn->fetch(), false);

    $closeStatsAfter = $pdo->prepare('SELECT COUNT(*) FROM bp_player_stats WHERE player_id IN (?, ?)');
    $closeStatsAfter->execute([$cA, $cB]);
    check('abandon writes no stats', (int) $closeStatsAfter->fetchColumn(), $closeStatsBefore);

    // -----------------------------------------------------------------------
    // 10. Match expiry (absolute limit) -> finished with a winner on ranking
    // -----------------------------------------------------------------------
    [$eA, $eB] = $take(2);
    $expire = startReadyMatch($roomModel, [$eA, $eB], $T0);
    $expireCode = $expire['code'];
    $expireRoomId = (int) roomOf($pdo, $expireCode)['id'];
    $longPast = BombPartyClock::addSeconds($T0, 7200);

    $expired = $matchModel->expireMatch($expireRoomId, $longPast);
    check('expire match status', $expired['status'], 'match_expired');
    $expireMatchAfter = matchOfRoom($pdo, $expireCode);
    check('expired match finished', $expireMatchAfter['status'], 'finished');
    checkTrue(
        'expired match has winner',
        in_array((int) $expireMatchAfter['winner_player_id'], [$eA, $eB], true)
    );
    check('expired match room finished', roomOf($pdo, $expireCode)['status'], 'finished');
    $expireWinnerRow = matchPlayerRow($pdo, (int) $expireMatchAfter['id'], (int) $expireMatchAfter['winner_player_id']);
    check('expired match winner placement', (int) $expireWinnerRow['placement'], 1);
    check('expired match winner status', $expireWinnerRow['status'], 'winner');
    $expireRunnerUpId = (int) $expireMatchAfter['winner_player_id'] === $eA ? $eB : $eA;
    $expireRunnerUpRow = matchPlayerRow($pdo, (int) $expireMatchAfter['id'], $expireRunnerUpId);
    check('expired match runner-up placement', (int) $expireRunnerUpRow['placement'], 2);
    check('expired match runner-up status', $expireRunnerUpRow['status'], 'eliminated');
    $expireRoomStatusStmt = $pdo->prepare('SELECT status FROM bp_room_players WHERE room_id = ? AND player_id = ?');
    $expireRoomStatusStmt->execute([$expireRoomId, $expireRunnerUpId]);
    check('expired match runner-up room status', $expireRoomStatusStmt->fetchColumn(), 'eliminated');
    $expireActiveTurn = $pdo->prepare('SELECT COUNT(*) FROM bp_turns WHERE match_id = ? AND status = \'active\'');
    $expireActiveTurn->execute([(int) $expireMatchAfter['id']]);
    check('expired match no active turn', (int) $expireActiveTurn->fetchColumn(), 0);

    // -----------------------------------------------------------------------
    // 11. Polling: intervals, enriched state, no hard_deadline leak
    // -----------------------------------------------------------------------
    [$poA, $poB] = $take(2);
    $poll = startReadyMatch($roomModel, [$poA, $poB], $T0);
    $pollCode = $poll['code'];
    $pollMatch = matchOfRoom($pdo, $pollCode);
    $pollCurrent = (int) $pollMatch['current_player_id'];
    $pollWaiting = $pollCurrent === $poA ? $poB : $poA;

    $pollCurrentRes = $roomModel->pollRoom($pollCurrent, $pollCode, null, $T0);
    check('current player poll ok', $pollCurrentRes['status'], 'ok');
    check('current player interval 2000', (int) $pollCurrentRes['state']['next_poll_ms'], 2000);

    $pollWaitingRes = $roomModel->pollRoom($pollWaiting, $pollCode, null, $T0);
    check('waiting player interval 4000', (int) $pollWaitingRes['state']['next_poll_ms'], 4000);

    $state = $pollCurrentRes['state'];
    $pollFirstPlayer = (int) turnOf($pdo, (int) $pollMatch['current_turn_id'])['player_id'];
    checkTrue('state has match block', isset($state['match']));
    checkTrue('state has words block', array_key_exists('words', $state));
    checkTrue('state has result block', array_key_exists('result', $state));
    check('state match status', $state['match']['status'], 'playing');
    checkTrue('state match prompt present', is_string($state['match']['prompt']));
    checkTrue('state match ready_at present', is_string($state['match']['ready_at']));
    checkTrue('state match bomb_deadline present', is_string($state['match']['bomb_deadline_at']));
    checkTrue('state does not leak hard_deadline', !array_key_exists('hard_deadline_at', $state['match']));
    check('state reports starting lives', (int) $state['match']['starting_lives'], 3);
    check('state reports first_player_id', (int) $state['match']['first_player_id'], $pollFirstPlayer);
    checkTrue('state flags first turn on turn 1', $state['match']['is_first_turn'], true);
    check('state you lives_remaining', (int) $state['you']['lives_remaining'], 3);

    $playerEntry = null;
    foreach ($state['players'] as $entry) {
        if ((int) $entry['player_id'] === $pollCurrent) {
            $playerEntry = $entry;
            break;
        }
    }
    checkTrue('current player flagged is_current', is_array($playerEntry) && $playerEntry['is_current'] === true);
    checkTrue('player entry has status', is_array($playerEntry) && array_key_exists('status', $playerEntry));
    checkTrue('player entry has words_valid', is_array($playerEntry) && array_key_exists('words_valid', $playerEntry));
    checkTrue('player entry has lives_remaining', is_array($playerEntry) && array_key_exists('lives_remaining', $playerEntry));
    check('player entry starts with 3 lives', is_array($playerEntry) ? (int) $playerEntry['lives_remaining'] : null, 3);

    // Eliminated player polls at spectator cadence. Now that a single timeout
    // only costs one life, drive timeouts until the first player loses all 3.
    // Use three players so the match keeps running after one elimination.
    [$elA, $elB, $elC] = $take(3);
    $elimPoll = startReadyMatch($roomModel, [$elA, $elB, $elC], $T0);
    $elimPollCode = $elimPoll['code'];
    $elimPollMatch = matchOfRoom($pdo, $elimPollCode);
    $elimPollMatchId = (int) $elimPollMatch['id'];
    $elimPollPlayer = (int) $elimPollMatch['current_player_id'];
    $elimPollNow = $T0;
    for ($guard = 0; $guard < 12; $guard++) {
        if (matchPlayerRow($pdo, $elimPollMatchId, $elimPollPlayer)['status'] === 'eliminated') {
            break;
        }
        $step = timeoutCurrentTurn($matchModel, $pdo, $elimPollCode);
        $elimPollNow = $step['now'];
    }

    check('three-player match still playing after one elimination', matchOfRoom($pdo, $elimPollCode)['status'], 'playing');
    check(
        'poll target eliminated after three timeouts',
        matchPlayerRow($pdo, $elimPollMatchId, $elimPollPlayer)['status'],
        'eliminated'
    );

    $elimPollRes = $roomModel->pollRoom($elimPollPlayer, $elimPollCode, null, $elimPollNow);
    check('eliminated player poll ok', $elimPollRes['status'], 'ok');
    check('eliminated player interval 12000', (int) $elimPollRes['state']['next_poll_ms'], 12000);
    check('eliminated player status in state', $elimPollRes['state']['you']['status'], 'eliminated');
    check('eliminated player lives in state', (int) $elimPollRes['state']['you']['lives_remaining'], 0);

    // Finished room: still returns state and slow-polls (Phase 4.9d) so a
    // rematch request is noticed while the result is on screen. Two players
    // need three timeouts each/one before the match finishes via elimination.
    [$fA, $fB] = $take(2);
    $finished = startReadyMatch($roomModel, [$fA, $fB], $T0);
    $finishedCode = $finished['code'];
    $finishedMatch = matchOfRoom($pdo, $finishedCode);
    $finishedNow = $T0;
    for ($guard = 0; $guard < 8; $guard++) {
        if (matchOfRoom($pdo, $finishedCode)['status'] !== 'playing') {
            break;
        }
        $step = timeoutCurrentTurn($matchModel, $pdo, $finishedCode);
        $finishedNow = $step['now'];
    }
    check('two-player match finishes after lives run out', matchOfRoom($pdo, $finishedCode)['status'], 'finished');

    $finishedPoll = $roomModel->pollRoom((int) $finishedMatch['current_player_id'], $finishedCode, null, $finishedNow);
    checkTrue('finished room poll returns state', $finishedPoll['status'] === 'ok');
    check(
        'finished room slow-polls for rematch',
        (int) $finishedPoll['state']['next_poll_ms'],
        (int) BombPartyConfig::get('poll.result_ms', 8000)
    );
    check('finished room result present', $finishedPoll['state']['result']['status'], 'finished');

    // -----------------------------------------------------------------------
    // 12. Reconnect: a poll after the deadline lazily resolves the turn
    // -----------------------------------------------------------------------
    [$rA, $rB, $rC] = $take(3);
    $reconnect = startReadyMatch($roomModel, [$rA, $rB, $rC], $T0);
    $reconnectCode = $reconnect['code'];
    $reconnectMatch = matchOfRoom($pdo, $reconnectCode);
    $reconnectTurn = turnOf($pdo, (int) $reconnectMatch['current_turn_id']);
    $reconnectPast = BombPartyClock::addMilliseconds((string) $reconnectTurn['hard_deadline_at'], 1000);

    $reconnectPoll = $roomModel->pollRoom((int) $reconnectMatch['current_player_id'], $reconnectCode, null, $reconnectPast);
    check('reconnect poll ok', $reconnectPoll['status'], 'ok');
    $reconnectTurnAfter = turnOf($pdo, (int) $reconnectTurn['id']);
    check('lazy poll resolved the turn', $reconnectTurnAfter['status'], 'expired');
    check('lazy poll kept match playing (3 players)', matchOfRoom($pdo, $reconnectCode)['status'], 'playing');
    check(
        'first timeout costs one life on lazy poll',
        (int) matchPlayerRow($pdo, (int) $reconnectMatch['id'], (int) $reconnectMatch['current_player_id'])['lives_remaining'],
        2
    );

    // -----------------------------------------------------------------------
    // 13. Config invariants and flag
    // -----------------------------------------------------------------------
    check('feature flag default false', BombPartyConfig::enabled(), false);
    $invariantOk = true;
    try {
        BombPartyConfig::assertInvariants(BombPartyConfig::all());
    } catch (Throwable $exception) {
        $invariantOk = false;
    }
    check('config invariants hold', $invariantOk, true);
    check('handoff ms is 0 (turn 2+ starts immediately)', (int) BombPartyConfig::get('timer.handoff_ms'), 0);
    check('first-turn countdown is 5000 ms', (int) BombPartyConfig::get('timer.countdown_ms'), 5000);
    check('fuse default min is 15000 ms', (int) BombPartyConfig::get('timer.fuse_min_ms'), 15000);
    check('fuse default max is 28000 ms', (int) BombPartyConfig::get('timer.fuse_max_ms'), 28000);
    check('streak fuse step is 1500 ms', (int) BombPartyConfig::get('timer.streak_step_ms'), 1500);
    check('streak fuse floor is 6000 ms', (int) BombPartyConfig::get('timer.streak_min_fuse_ms'), 6000);
    check('starting lives default is 3', BombPartyConfig::startingLives(), 3);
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