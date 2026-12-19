<?php

declare(strict_types=1);

/**
 * Phase 4.9a acceptance checks for the Bomb Party foundation.
 *
 * CLI only:
 *   php tools/test-bomb-party-foundation.php
 *
 * Uses the local database from config/database.local.php. Write checks run
 * inside a transaction that is always rolled back, so no QA data persists.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use App\Helpers\BombPartyConfig;
use App\Helpers\BombPartyDictionary;

$root = dirname(__DIR__);

require $root . '/app/Helpers/functions.php';
require $root . '/config/database.php';

spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $root . '/app/' . str_replace('\\', '/', $relative) . '.php';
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

/**
 * Split a migration file into executable statements.
 *
 * @return array<int, string>
 */
function migration_statements(string $path): array
{
    $sql = (string) file_get_contents($path);
    $statements = [];
    $buffer = '';

    foreach (preg_split('/\r\n|\r|\n/', $sql) ?: [] as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strncmp($trimmed, '--', 2) === 0) {
            continue;
        }
        $buffer .= $line . "\n";
        if (substr(rtrim($line), -1) === ';') {
            $statements[] = $buffer;
            $buffer = '';
        }
    }

    if (trim($buffer) !== '') {
        $statements[] = $buffer;
    }

    return $statements;
}

/**
 * @return array<string, int>
 */
function platform_counts(PDO $pdo): array
{
    $counts = [];
    foreach (['players', 'categories', 'games', 'scores', 'score_submissions', 'game_reviews', 'admins', 'admin_sessions', 'admin_audit_logs'] as $table) {
        $counts[$table] = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
    }

    return $counts;
}

$pdo = db();
$baseline = platform_counts($pdo);
$migrationFile = $root . '/database/migrations/2026-12-15_phase-4.9a_bomb_party_foundation.sql';
$livesMigrationFile = $root . '/database/migrations/2026-12-19_phase-9e-2_bomb_party_lives.sql';

// ---------------------------------------------------------------------------
// 1. Migration and foreign keys
// ---------------------------------------------------------------------------
$expectedTables = [
    'bp_rooms', 'bp_room_players', 'bp_matches', 'bp_match_players',
    'bp_turns', 'bp_words', 'bp_dictionary', 'bp_prompts', 'bp_player_stats',
];
foreach ($expectedTables as $table) {
    checkTrue('table exists: ' . $table, (bool) $pdo->query("SHOW TABLES LIKE '" . $table . "'")->fetchColumn());
}

$tableMeta = $pdo->query(
    "SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'bp\\_%'"
)->fetchAll(PDO::FETCH_ASSOC);
$allInnoDb = true;
$allUtf8mb4 = true;
foreach ($tableMeta as $meta) {
    $allInnoDb = $allInnoDb && $meta['ENGINE'] === 'InnoDB';
    $allUtf8mb4 = $allUtf8mb4 && strpos((string) $meta['TABLE_COLLATION'], 'utf8mb4') === 0;
}
check('all bp tables use InnoDB', $allInnoDb, true);
check('all bp tables use utf8mb4', $allUtf8mb4, true);

$expectedForeignKeys = [
    'fk_bp_rooms_host',
    'fk_bp_room_players_room',
    'fk_bp_room_players_player',
    'fk_bp_matches_room',
    'fk_bp_matches_current_player',
    'fk_bp_matches_winner',
    'fk_bp_turns_match',
    'fk_bp_turns_player',
    'fk_bp_words_match',
    'fk_bp_words_turn',
    'fk_bp_words_player',
    'fk_bp_match_players_match',
    'fk_bp_match_players_player',
    'fk_bp_player_stats_player',
];
$actualForeignKeys = $pdo->query(
    "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'bp\\_%' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
)->fetchAll(PDO::FETCH_COLUMN);
sort($actualForeignKeys);
$expectedForeignKeysSorted = $expectedForeignKeys;
sort($expectedForeignKeysSorted);
check('foreign key set', $actualForeignKeys, $expectedForeignKeysSorted);

$expectedUniqueIndexes = [
    'uq_bp_rooms_code',
    'uq_bp_room_players_room_player',
    'uq_bp_room_players_room_seat',
    'uq_bp_turns_match_turn',
    'uq_bp_words_match_word',
    'uq_bp_words_turn_player',
    'uq_bp_words_player_action',
    'uq_bp_match_players_match_player',
    'uq_bp_match_players_match_seat',
];
$actualUniqueIndexes = $pdo->query(
    "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'bp\\_%' AND NON_UNIQUE = 0 AND INDEX_NAME <> 'PRIMARY'"
)->fetchAll(PDO::FETCH_COLUMN);
sort($actualUniqueIndexes);
$expectedUniqueIndexesSorted = $expectedUniqueIndexes;
sort($expectedUniqueIndexesSorted);
check('unique index set', $actualUniqueIndexes, $expectedUniqueIndexesSorted);

// ---------------------------------------------------------------------------
// 2. Migration idempotency (re-executing the file changes nothing)
// ---------------------------------------------------------------------------
$tablesBefore = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'bp\\_%'"
)->fetchColumn();
try {
    foreach (migration_statements($migrationFile) as $statement) {
        $pdo->exec($statement);
    }
    $migrationRerunError = null;
} catch (Throwable $exception) {
    $migrationRerunError = $exception->getMessage();
}
$tablesAfter = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'bp\\_%'"
)->fetchColumn();
check('migration re-runs without error', $migrationRerunError, null);
check('migration re-run keeps 9 tables', $tablesAfter, $tablesBefore);

// Phase 9E-2 lives migration: additive column, idempotent on re-run.
checkTrue('lives migration file exists', is_file($livesMigrationFile));
$livesColumnStmt = $pdo->query(
    "SELECT COLUMN_TYPE, COLUMN_DEFAULT, IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bp_match_players' AND COLUMN_NAME = 'lives_remaining'
     LIMIT 1"
);
$livesColumnRows = $livesColumnStmt->fetchAll(PDO::FETCH_ASSOC);
$livesColumnStmt->closeCursor();
$livesColumn = $livesColumnRows[0] ?? null;
checkTrue('bp_match_players.lives_remaining exists', is_array($livesColumn));
check('lives_remaining column type', is_array($livesColumn) ? $livesColumn['COLUMN_TYPE'] : null, 'tinyint(3) unsigned');
check('lives_remaining column default', is_array($livesColumn) ? (int) $livesColumn['COLUMN_DEFAULT'] : null, 3);
check('lives_remaining is not nullable', is_array($livesColumn) ? $livesColumn['IS_NULLABLE'] : null, 'NO');

$livesMigrationRerunError = null;
try {
    foreach (migration_statements($livesMigrationFile) as $statement) {
        $pdo->exec($statement);
    }
} catch (Throwable $exception) {
    $livesMigrationRerunError = $exception->getMessage();
}
check('lives migration re-runs without error', $livesMigrationRerunError, null);
$livesCountStmt = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bp_match_players' AND COLUMN_NAME = 'lives_remaining'"
);
$livesColumnCount = (int) $livesCountStmt->fetchColumn();
$livesCountStmt->closeCursor();
check('lives migration re-run keeps one column', $livesColumnCount, 1);

// ---------------------------------------------------------------------------
// 3. Seed dictionary and prompt integrity
// ---------------------------------------------------------------------------
$dictionary = new BombPartyDictionary($pdo);
$wordTotal = $dictionary->countWords();
checkTrue('dictionary is seeded', $wordTotal > 100000);
check(
    'dictionary format violations',
    (int) $pdo->query("SELECT COUNT(*) FROM bp_dictionary WHERE word NOT REGEXP '^[a-z]{3,32}$'")->fetchColumn(),
    0
);
check(
    'dictionary word_len mismatches',
    (int) $pdo->query('SELECT COUNT(*) FROM bp_dictionary WHERE word_len <> CHAR_LENGTH(word)')->fetchColumn(),
    0
);
check(
    'dictionary has derived and root words',
    (int) $pdo->query('SELECT COUNT(DISTINCT is_common) FROM bp_dictionary')->fetchColumn(),
    2
);

$activePrompt = $dictionary->getPrompt('an');
checkTrue('prompt "an" exists', $activePrompt !== null);
checkTrue('prompt "an" is active', $activePrompt !== null && $activePrompt['is_active'] === 1);
$minPromptWords = (int) BombPartyConfig::get('lexicon.min_prompt_word_count', 30);
checkTrue('prompt "an" has >= ' . $minPromptWords . ' answers', $activePrompt !== null && $activePrompt['word_count'] >= $minPromptWords);
checkTrue('active prompt count > 0', $dictionary->countActivePrompts() > 0);
check(
    'active prompts below minimum',
    (int) $pdo->query('SELECT COUNT(*) FROM bp_prompts WHERE is_active = 1 AND word_count < ' . $minPromptWords)->fetchColumn(),
    0
);
check('prompt min word count config', $minPromptWords, 30);
check('prompt min common words config', BombPartyConfig::get('lexicon.min_prompt_common_words'), 8);

// ---------------------------------------------------------------------------
// 4. Seed idempotency (re-import one chunk of each seed)
// ---------------------------------------------------------------------------
$seedFiles = array_merge(
    glob($root . '/database/seeds/bomb-party/dictionary/bomb_party_dictionary_*.sql') ?: [],
    glob($root . '/database/seeds/bomb-party/prompts/bomb_party_prompts_*.sql') ?: []
);
checkTrue('seed files exist', count($seedFiles) >= 2);

$countsBeforeSeed = [
    'dictionary' => $wordTotal,
    'prompts' => (int) $pdo->query('SELECT COUNT(*) FROM bp_prompts')->fetchColumn(),
];
try {
    foreach (array_slice($seedFiles, 0, 1) as $seedFile) {
        foreach (migration_statements($seedFile) as $statement) {
            $pdo->exec($statement);
        }
    }
    $promptSeed = glob($root . '/database/seeds/bomb-party/prompts/bomb_party_prompts_*.sql') ?: [];
    foreach (array_slice($promptSeed, 0, 1) as $seedFile) {
        foreach (migration_statements($seedFile) as $statement) {
            $pdo->exec($statement);
        }
    }
    $seedRerunError = null;
} catch (Throwable $exception) {
    $seedRerunError = $exception->getMessage();
}
check('seed re-import without error', $seedRerunError, null);
check('dictionary count unchanged after re-import', $dictionary->countWords(), $countsBeforeSeed['dictionary']);
check(
    'prompt count unchanged after re-import',
    (int) $pdo->query('SELECT COUNT(*) FROM bp_prompts')->fetchColumn(),
    $countsBeforeSeed['prompts']
);

// ---------------------------------------------------------------------------
// 5. Affix expansion acceptance words
// ---------------------------------------------------------------------------
$acceptanceWords = (array) BombPartyConfig::get('lexicon.acceptance_words', []);
check('acceptance word configuration', count($acceptanceWords), 20);
$missing = [];
foreach ($acceptanceWords as $word) {
    if (!$dictionary->exists((string) $word)) {
        $missing[] = (string) $word;
    }
}
check('all 20 acceptance words in dictionary', $missing, []);

// ---------------------------------------------------------------------------
// 6. Word normalization, format, and length bounds
// ---------------------------------------------------------------------------
check('normalize trims and lowercases', BombPartyDictionary::normalize('  MAKAN '), 'makan');
check('3 letters valid', BombPartyDictionary::isValidFormat('abc'), true);
check('32 letters valid', BombPartyDictionary::isValidFormat(str_repeat('a', 32)), true);
check('2 letters invalid', BombPartyDictionary::isValidFormat('ab'), false);
check('33 letters invalid', BombPartyDictionary::isValidFormat(str_repeat('a', 33)), false);
check('uppercase invalid', BombPartyDictionary::isValidFormat('Makan'), false);
check('digit invalid', BombPartyDictionary::isValidFormat('makan1'), false);
check('space invalid', BombPartyDictionary::isValidFormat('ma kan'), false);
check('punctuation invalid', BombPartyDictionary::isValidFormat('makan!'), false);
check('empty invalid', BombPartyDictionary::isValidFormat(''), false);

// ---------------------------------------------------------------------------
// 7. Prompt containment (contiguous substring)
// ---------------------------------------------------------------------------
check('contains prompt "um" in rumah', BombPartyDictionary::containsPrompt('rumah', 'um'), true);
check('does not contain prompt "ik" in rumah', BombPartyDictionary::containsPrompt('rumah', 'ik'), false);
check('subsequence "mh" is not a prompt match', BombPartyDictionary::containsPrompt('rumah', 'mh'), false);
check('empty prompt never matches', BombPartyDictionary::containsPrompt('rumah', ''), false);

// ---------------------------------------------------------------------------
// 8. Dictionary lookup and duplicate word (isolated transaction, rolled back)
// ---------------------------------------------------------------------------
check('known word exists', $dictionary->exists('makan'), true);
check('unknown word missing', $dictionary->exists('zzzzzz'), false);
check('validateAnswer ok', $dictionary->validateAnswer('makan', 'ma'), ['valid' => true, 'code' => 'ok']);
check('validateAnswer bad format', $dictionary->validateAnswer('Makan', 'ma'), ['valid' => false, 'code' => BombPartyDictionary::ERROR_INVALID_FORMAT]);
check('validateAnswer missing prompt', $dictionary->validateAnswer('rumah', 'ik'), ['valid' => false, 'code' => BombPartyDictionary::ERROR_NO_PROMPT]);
check('validateAnswer not in dictionary', $dictionary->validateAnswer('zzzzzz', 'zz'), ['valid' => false, 'code' => BombPartyDictionary::ERROR_NOT_FOUND]);

$duplicateCaught = false;
$helperSawUsedWord = false;
$pdo->beginTransaction();
try {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO players (nickname, guest_token_hash) VALUES (?, ?)')
        ->execute(['QA Temp Player', hash('sha256', $token)]);
    $qaPlayerId = (int) $pdo->lastInsertId();

    $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
    $later = (new DateTimeImmutable('+20 minutes', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $pdo->prepare(
        'INSERT INTO bp_rooms (code, host_player_id, status, max_players, last_activity_at, expires_at)
         VALUES (?, ?, ?, 8, ?, ?)'
    )->execute([$code, $qaPlayerId, 'playing', $now, $later]);
    $qaRoomId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO bp_room_players (room_id, player_id, role, status, seat_no)
         VALUES (?, ?, ?, ?, 0)'
    )->execute([$qaRoomId, $qaPlayerId, 'player', 'active']);

    $pdo->prepare(
        'INSERT INTO bp_matches (room_id, status, current_player_id, alive_count, turn_count, settings_json, started_at, expires_at)
         VALUES (?, ?, ?, 1, 1, ?, ?, ?)'
    )->execute([$qaRoomId, 'playing', $qaPlayerId, '{"fuse_min_ms":15000}', $now, $later]);
    $qaMatchId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO bp_match_players (match_id, player_id, seat_no, status)
         VALUES (?, ?, 0, ?)'
    )->execute([$qaMatchId, $qaPlayerId, 'alive']);

    $pdo->prepare(
        'INSERT INTO bp_turns (match_id, turn_no, player_id, prompt, status, created_at, ready_at, fuse_ms, bomb_deadline_at, hard_deadline_at)
         VALUES (?, 1, ?, ?, ?, ?, ?, 15000, ?, ?)'
    )->execute([$qaMatchId, $qaPlayerId, 'ma', 'active', $now, $now, $later, $later]);
    $qaTurnId = (int) $pdo->lastInsertId();

    $pdo->prepare('UPDATE bp_matches SET current_turn_id = ? WHERE id = ?')->execute([$qaTurnId, $qaMatchId]);

    $actionId = bin2hex(random_bytes(16));
    $pdo->prepare(
        'INSERT INTO bp_words (match_id, turn_id, player_id, word, client_action_id) VALUES (?, ?, ?, ?, ?)'
    )->execute([$qaMatchId, $qaTurnId, $qaPlayerId, 'makan', $actionId]);

    $helperSawUsedWord = $dictionary->isWordUsedInMatch($qaMatchId, 'makan');
    check('validateAnswer duplicate', $dictionary->validateAnswer('makan', 'ma', $qaMatchId), ['valid' => false, 'code' => BombPartyDictionary::ERROR_ALREADY_USED]);

    try {
        $pdo->prepare(
            'INSERT INTO bp_words (match_id, turn_id, player_id, word, client_action_id) VALUES (?, ?, ?, ?, ?)'
        )->execute([$qaMatchId, $qaTurnId, $qaPlayerId, 'makan', bin2hex(random_bytes(16))]);
    } catch (PDOException $exception) {
        $duplicateCaught = (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }
} finally {
    $pdo->rollBack();
}

check('helper sees used word', $helperSawUsedWord, true);
check('duplicate word rejected by unique key', $duplicateCaught, true);
check(
    'QA transaction left no bp rows',
    (int) $pdo->query('SELECT (SELECT COUNT(*) FROM bp_rooms) + (SELECT COUNT(*) FROM bp_matches) + (SELECT COUNT(*) FROM bp_words)')->fetchColumn(),
    0
);

// ---------------------------------------------------------------------------
// 9. Lexicon cap enforcement (400k limit logic, exercised with a tiny cap)
// ---------------------------------------------------------------------------
$tempDir = sys_get_temp_dir() . '/bp-lexicon-test-' . bin2hex(random_bytes(4));
mkdir($tempDir, 0775, true);
$tempWords = $tempDir . '/words.txt';
file_put_contents($tempWords, "satu\ndua\ntiga\nempat\nlima\n");

$command = escapeshellarg(PHP_BINARY)
    . ' ' . escapeshellarg($root . '/tools/build-bomb-party-lexicon.php')
    . ' --words=' . escapeshellarg($tempWords)
    . ' --max-words=2'
    . ' --out-dir=' . escapeshellarg($tempDir . '/out')
    . ' 2>&1';
exec($command, $capOutput, $capExitCode);
check('cap exceeded exits non-zero', $capExitCode !== 0, true);
checkTrue('cap error message', strpos(implode("\n", $capOutput), 'Lexicon cap exceeded') !== false);

array_map('unlink', glob($tempDir . '/out/*/*.sql') ?: []);
foreach (glob($tempDir . '/out/*') ?: [] as $dir) {
    if (is_dir($dir)) {
        rmdir($dir);
    }
}
@unlink($tempDir . '/out/manifest.json');
@unlink($tempWords);
@rmdir($tempDir . '/out');
@rmdir($tempDir);

// ---------------------------------------------------------------------------
// 10. Feature flag, config values, and invariants
// ---------------------------------------------------------------------------
check('feature flag default false', BombPartyConfig::enabled(), false);
check('launch room cap', BombPartyConfig::get('limits.max_active_rooms'), 2);
check('max players per room', BombPartyConfig::get('limits.max_players_per_room'), 8);
check('handoff ms', BombPartyConfig::get('timer.handoff_ms'), 0);
check('countdown ms', BombPartyConfig::get('timer.countdown_ms'), 5000);
check('waiting poll ms', BombPartyConfig::get('poll.waiting_ms'), 4000);
check('default lives', BombPartyConfig::startingLives(), 3);

$invariantOk = true;
try {
    BombPartyConfig::assertInvariants(BombPartyConfig::all());
} catch (Throwable $exception) {
    $invariantOk = false;
}
check('default config satisfies invariants', $invariantOk, true);

$badConfig = BombPartyConfig::all();
$badConfig['timer']['handoff_ms'] = 4500;
$invariantFailed = false;
try {
    BombPartyConfig::assertInvariants($badConfig);
} catch (Throwable $exception) {
    $invariantFailed = true;
}
check('non-zero handoff rejected', $invariantFailed, true);

$badLives = BombPartyConfig::all();
$badLives['lives']['default'] = 0;
$badLivesFailed = false;
try {
    BombPartyConfig::assertInvariants($badLives);
} catch (Throwable $exception) {
    $badLivesFailed = true;
}
check('zero lives rejected', $badLivesFailed, true);

$badLivesHigh = BombPartyConfig::all();
$badLivesHigh['lives']['default'] = 11;
$badLivesHighFailed = false;
try {
    BombPartyConfig::assertInvariants($badLivesHigh);
} catch (Throwable $exception) {
    $badLivesHighFailed = true;
}
check('lives above maximum rejected', $badLivesHighFailed, true);

// ---------------------------------------------------------------------------
// 11. schema.sql synchronization
// ---------------------------------------------------------------------------
$schema = (string) file_get_contents($root . '/database/schema.sql');
$missingInSchema = [];
foreach ($expectedTables as $table) {
    if (strpos($schema, 'CREATE TABLE `' . $table . '`') === false) {
        $missingInSchema[] = $table;
    }
}
check('schema.sql contains all bp tables', $missingInSchema, []);
checkTrue('schema.sql declares lives_remaining', strpos($schema, '`lives_remaining`') !== false);

// ---------------------------------------------------------------------------
// 12. Single-player integrity
// ---------------------------------------------------------------------------
check('platform table counts unchanged', platform_counts($pdo), $baseline);

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------
fwrite(STDOUT, PHP_EOL . 'Passed: ' . $pass . ', Failed: ' . $fail . PHP_EOL);
if ($fail > 0) {
    fwrite(STDOUT, 'Failures: ' . implode(', ', $failures) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'ALL CHECKS PASSED' . PHP_EOL);
exit(0);
