<?php

declare(strict_types=1);

/**
 * Phase 4.9b Bomb Party lobby HTTP checks.
 *
 * CLI only:
 *   php tools/test-bomb-party-lobby-http.php
 *
 * Starts the PHP built-in server against index.php, creates isolated guest
 * players over HTTP, and always cleans up: server stopped, QA players deleted
 * (rooms cascade), temporary local flag override removed, rate-limit files
 * cleared, games.is_active restored.
 */

use App\Helpers\RateLimiter;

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

final class HttpBrowser
{
    private string $baseUrl;

    /** @var array<string, string> */
    private array $cookies = [];

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<int, string> $extraHeaders
     * @return array{status: int, body: string, json: array<string, mixed>|array<int, mixed>|null}
     */
    public function request(string $method, string $path, ?array $json = null, array $extraHeaders = []): array
    {
        $headers = ['Accept: application/json', 'Connection: close'];
        $body = '';

        if ($json !== null) {
            $body = (string) json_encode($json);
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Content-Length: ' . strlen($body);
        }

        if ($this->cookies !== []) {
            $pairs = [];
            foreach ($this->cookies as $name => $value) {
                $pairs[] = $name . '=' . $value;
            }
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }

        foreach ($extraHeaders as $header) {
            $headers[] = $header;
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'ignore_errors' => true,
                'timeout' => 15,
                'follow_location' => 0,
            ],
        ]);

        $raw = @file_get_contents($this->baseUrl . $path, false, $context);
        $raw = is_string($raw) ? $raw : '';

        $status = 0;
        $setCookies = [];
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches) === 1) {
                $status = (int) $matches[1];
                continue;
            }
            if (stripos($line, 'Set-Cookie:') === 0) {
                $setCookies[] = trim(substr($line, strlen('Set-Cookie:')));
            }
        }

        foreach ($setCookies as $cookie) {
            $pair = explode(';', $cookie, 2)[0];
            $eq = strpos($pair, '=');
            if ($eq !== false) {
                $this->cookies[trim(substr($pair, 0, $eq))] = trim(substr($pair, $eq + 1));
            }
        }

        $decoded = json_decode($raw, true);

        return [
            'status' => $status,
            'body' => $raw,
            'json' => is_array($decoded) ? $decoded : null,
        ];
    }

    public function csrf(): string
    {
        $response = $this->request('GET', '/');
        if (preg_match('/name="csrf-token" content="([a-f0-9]{64})"/', $response['body'], $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    /**
     * @return array<string, mixed>|null player payload
     */
    public function setNickname(string $nickname): ?array
    {
        $token = $this->csrf();
        $response = $this->request(
            'POST',
            '/player/identity',
            ['nickname' => $nickname, '_token' => $token],
            ['X-CSRF-Token: ' . $token]
        );

        return is_array($response['json']) && isset($response['json']['player']) ? $response['json']['player'] : null;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function postJson(string $path, array $payload, ?string $csrf = null): array
    {
        $headers = [];
        if ($csrf !== null) {
            $payload['_token'] = $csrf;
            $headers[] = 'X-CSRF-Token: ' . $csrf;
        }

        $response = $this->request('POST', $path, $payload, $headers);

        return array_merge($response, ['json' => $response['json'] ?? []]);
    }
}

/**
 * @return array{process: resource, port: int, log: string}|null
 */
function startServer(string $root, int $port): ?array
{
    $command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port
        . ' -t ' . escapeshellarg($root) . ' ' . escapeshellarg($root . '/index.php');

    // Server output goes to a file, never to an undrained pipe: the built-in
    // server is single-threaded and blocks once a pipe buffer fills.
    $logFile = rtrim(sys_get_temp_dir(), '/\\') . '/bp-http-server-' . getmypid() . '.log';
    $descriptors = [
        1 => ['file', $logFile, 'a'],
        2 => ['file', $logFile, 'a'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $root, null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        return null;
    }

    $deadline = microtime(true) + 10;
    while (microtime(true) < $deadline) {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.25);
        if (is_resource($socket)) {
            fclose($socket);

            return ['process' => $process, 'port' => $port, 'log' => $logFile];
        }
        usleep(100000);
    }

    proc_terminate($process);
    proc_close($process);
    @unlink($logFile);

    return null;
}

$pdo = db();
$overrideFile = $root . '/config/bomb_party.local.php';
$createdPlayerIds = [];
$server = null;
$gameWasActive = null;

RateLimiter::clearBuckets(['bp_create_', 'bp_join_', 'bp_ready_', 'bp_host_']);
putenv('PLAYGROUND_BASE_PATH=');

try {
    if (is_file($overrideFile)) {
        throw new RuntimeException('config/bomb_party.local.php already exists; remove it before running QA.');
    }

    $server = startServer($root, random_int(8100, 8990));
    if ($server === null) {
        throw new RuntimeException('Could not start the PHP built-in server.');
    }
    $baseUrl = 'http://127.0.0.1:' . $server['port'];

    // -----------------------------------------------------------------------
    // A. Feature flag off (default configuration)
    // -----------------------------------------------------------------------
    $host = new HttpBrowser($baseUrl);
    $hostToken = $host->csrf();
    check('csrf token available', strlen($hostToken), 64);

    $flagOffPage = $host->request('GET', '/games/bomb-party/play');
    check('page is 404 while flag off', $flagOffPage['status'], 404);

    $flagOffApi = $host->postJson('/api/bomb-party/rooms', ['max_players' => 8], $hostToken);
    check('api is 404 while flag off', $flagOffApi['status'], 404);
    check('api disabled code', $flagOffApi['json']['code'] ?? '', 'FEATURE_DISABLED');

    // -----------------------------------------------------------------------
    // B. Enable locally for QA (temporary, removed in finally)
    // -----------------------------------------------------------------------
    file_put_contents($overrideFile, "<?php\n\nreturn ['enabled' => true];\n");
    $gameWasActive = (int) $pdo->query("SELECT is_active FROM games WHERE slug = 'bomb-party'")->fetchColumn();
    $pdo->exec("UPDATE games SET is_active = 1 WHERE slug = 'bomb-party'");

    // Missing CSRF
    $noCsrf = $host->postJson('/api/bomb-party/rooms', ['max_players' => 8]);
    check('create without csrf is 403', $noCsrf['status'], 403);
    check('create without csrf code', $noCsrf['json']['code'] ?? '', 'CSRF_INVALID');

    // CSRF valid but no guest identity
    $anonymous = new HttpBrowser($baseUrl);
    $anonymousToken = $anonymous->csrf();
    $noGuest = $anonymous->postJson('/api/bomb-party/rooms', ['max_players' => 8], $anonymousToken);
    check('create without guest identity is 401', $noGuest['status'], 401);
    check('create without guest code', $noGuest['json']['code'] ?? '', 'GUEST_IDENTITY_REQUIRED');

    // Guest identity creation over HTTP
    $hostPlayer = $host->setNickname('QA Host ' . bin2hex(random_bytes(3)));
    check('guest identity created', is_array($hostPlayer) && (int) ($hostPlayer['id'] ?? 0) > 0, true);
    $hostId = is_array($hostPlayer) ? (int) $hostPlayer['id'] : 0;
    if ($hostId > 0) {
        $createdPlayerIds[] = $hostId;
    }

    $created = $host->postJson('/api/bomb-party/rooms', ['max_players' => 8], $hostToken);
    check('create room is 201', $created['status'], 201);
    $roomCode = (string) ($created['json']['room']['code'] ?? '');
    check('created code is 6 digits', preg_match('/^\d{6}$/', $roomCode), 1);
    check('created state version', is_int($created['json']['state_version'] ?? null), true);

    $duplicateCreate = $host->postJson('/api/bomb-party/rooms', ['max_players' => 8], $hostToken);
    check('duplicate create is 409', $duplicateCreate['status'], 409);
    check('duplicate create code', $duplicateCreate['json']['code'] ?? '', 'ALREADY_IN_ROOM');
    check('duplicate create returns room code', $duplicateCreate['json']['room_code'] ?? '', $roomCode);

    // Second guest
    $guest = new HttpBrowser($baseUrl);
    $guestPlayer = $guest->setNickname('QA Guest ' . bin2hex(random_bytes(3)));
    $guestId = is_array($guestPlayer) ? (int) ($guestPlayer['id'] ?? 0) : 0;
    if ($guestId > 0) {
        $createdPlayerIds[] = $guestId;
    }
    $guestToken = $guest->csrf();

    $invalidCode = $guest->postJson('/api/bomb-party/rooms/join', ['code' => '12ab'], $guestToken);
    check('join invalid code is 422', $invalidCode['status'], 422);
    check('join invalid code error', $invalidCode['json']['code'] ?? '', 'INVALID_ROOM_CODE');

    $missingRoom = $guest->postJson('/api/bomb-party/rooms/join', ['code' => '000000'], $guestToken);
    check('join unknown room is 404', $missingRoom['status'], 404);
    check('join unknown room code', $missingRoom['json']['code'] ?? '', 'ROOM_NOT_FOUND');

    $joined = $guest->postJson('/api/bomb-party/rooms/join', ['code' => $roomCode], $guestToken);
    check('join room is 200', $joined['status'], 200);
    check('join as player', $joined['json']['joined_as'] ?? '', 'player');

    $joinedAgain = $guest->postJson('/api/bomb-party/rooms/join', ['code' => $roomCode], $guestToken);
    check('duplicate join is 200', $joinedAgain['status'], 200);
    check('duplicate join flagged', $joinedAgain['json']['duplicate'] ?? false, true);

    // State poll
    $state = $guest->request('GET', '/api/bomb-party/rooms/' . $roomCode . '/state');
    check('state poll is 200', $state['status'], 200);
    check('state poll has 2 players', count($state['json']['players'] ?? []), 2);
    check('state poll lobby interval', $state['json']['next_poll_ms'] ?? 0, 4000);
    check('state poll hides other player token data', array_key_exists('guest_token_hash', $state['json']['players'][0] ?? []), false);

    $tooFast = $guest->request('GET', '/api/bomb-party/rooms/' . $roomCode . '/state');
    check('poll faster than 1s is 429', $tooFast['status'], 429);

    // Non-member poll
    $outsider = new HttpBrowser($baseUrl);
    $outsiderPlayer = $outsider->setNickname('QA Outsider ' . bin2hex(random_bytes(3)));
    $outsiderId = is_array($outsiderPlayer) ? (int) ($outsiderPlayer['id'] ?? 0) : 0;
    if ($outsiderId > 0) {
        $createdPlayerIds[] = $outsiderId;
    }
    $nonMemberPoll = $outsider->request('GET', '/api/bomb-party/rooms/' . $roomCode . '/state');
    check('non-member poll is 403', $nonMemberPoll['status'], 403);
    check('non-member poll code', $nonMemberPoll['json']['code'] ?? '', 'NOT_A_MEMBER');

    // Ready
    $guestReady = $guest->postJson('/api/bomb-party/rooms/' . $roomCode . '/ready', ['ready' => true], $guestToken);
    check('ready is 200', $guestReady['status'], 200);
    check('ready value', $guestReady['json']['ready'] ?? false, true);

    $outsiderReady = $outsider->postJson('/api/bomb-party/rooms/' . $roomCode . '/ready', ['ready' => true], $outsider->csrf());
    check('non-member ready is 403', $outsiderReady['status'], 403);

    // Start guards
    $nonHostStart = $guest->postJson('/api/bomb-party/rooms/' . $roomCode . '/start', [], $guestToken);
    check('non-host start is 403', $nonHostStart['status'], 403);
    check('non-host start code', $nonHostStart['json']['code'] ?? '', 'NOT_HOST');

    // Phase 4.9c: start is real. The host has not ready'd yet, so the match
    // cannot start; the guard now reports the unready players.
    $hostStart = $host->postJson('/api/bomb-party/rooms/' . $roomCode . '/start', [], $hostToken);
    check('host start with unready host is 409', $hostStart['status'], 409);
    check('host start unready code', $hostStart['json']['code'] ?? '', 'PLAYERS_NOT_READY');

    // Close
    $nonHostClose = $guest->postJson('/api/bomb-party/rooms/' . $roomCode . '/close', [], $guestToken);
    check('non-host close is 403', $nonHostClose['status'], 403);

    // Leave is idempotent
    $leave = $guest->postJson('/api/bomb-party/rooms/' . $roomCode . '/leave', [], $guestToken);
    check('leave is 200', $leave['status'], 200);
    $leaveAgain = $guest->postJson('/api/bomb-party/rooms/' . $roomCode . '/leave', [], $guestToken);
    check('leave again is 200', $leaveAgain['status'], 200);

    $hostClose = $host->postJson('/api/bomb-party/rooms/' . $roomCode . '/close', [], $hostToken);
    check('host close is 200', $hostClose['status'], 200);

    $closedPoll = $host->request('GET', '/api/bomb-party/rooms/' . $roomCode . '/state');
    check('closed room poll is 410', $closedPoll['status'], 410);

    // -----------------------------------------------------------------------
    // C. Page renders when flag on and game row temporarily active
    // -----------------------------------------------------------------------
    $page = $host->request('GET', '/games/bomb-party/play');
    check('lobby page is 200 when enabled', $page['status'], 200);
    check('lobby page has root', strpos($page['body'], 'data-bp-root') !== false, true);
    check('lobby page loads bomb party module', strpos($page['body'], 'games/bomb-party/game.js') !== false, true);
    check('lobby page skips game bridge', strpos($page['body'], 'game-bridge.js') === false, true);
    check('lobby page is noindex', strpos($page['body'], 'noindex') !== false, true);

    $pdo->exec("UPDATE games SET is_active = 0 WHERE slug = 'bomb-party'");
    $pageInactive = $host->request('GET', '/games/bomb-party/play');
    check('lobby page is 404 when game inactive', $pageInactive['status'], 404);

    // -----------------------------------------------------------------------
    // D. Join rate limit (last: exhausts the per-IP bucket)
    // -----------------------------------------------------------------------
    // Re-enable the game row so this remains a room/rate-limit check rather
    // than another feature-gate check.
    $pdo->exec("UPDATE games SET is_active = 1 WHERE slug = 'bomb-party'");
    $sawRateLimit = false;
    $joinStatuses = [];
    for ($i = 0; $i < 15 && !$sawRateLimit; $i++) {
        $startedAt = microtime(true);
        $attempt = $guest->postJson('/api/bomb-party/rooms/join', ['code' => '000000'], $guestToken);
        $elapsed = (int) round((microtime(true) - $startedAt) * 1000);
        $joinStatuses[] = $attempt['status'] . ':' . (string) ($attempt['json']['code'] ?? '-') . ':' . $elapsed . 'ms';
        if ($attempt['status'] === 429) {
            $sawRateLimit = true;
            check('join rate limit has retry_after', isset($attempt['json']['retry_after']), true);
        }
    }
    if (!$sawRateLimit) {
        fwrite(STDOUT, 'join attempts: ' . implode(', ', $joinStatuses) . PHP_EOL);
        fwrite(STDOUT, 'server log: ' . (string) @file_get_contents($server['log']) . PHP_EOL);
    }
    check('join rate limit triggers', $sawRateLimit, true);
} finally {
    if ($server !== null) {
        proc_terminate($server['process']);
        proc_close($server['process']);
        @unlink($server['log']);
    }

    if ($gameWasActive !== null) {
        $stmt = $pdo->prepare("UPDATE games SET is_active = ? WHERE slug = 'bomb-party'");
        $stmt->execute([$gameWasActive]);
    }

    if (is_file($overrideFile)) {
        unlink($overrideFile);
    }

    if ($createdPlayerIds !== []) {
        $placeholders = implode(',', array_fill(0, count($createdPlayerIds), '?'));
        $stmt = $pdo->prepare('DELETE FROM players WHERE id IN (' . $placeholders . ')');
        $stmt->execute($createdPlayerIds);
    }

    RateLimiter::clearBuckets(['bp_create_', 'bp_join_', 'bp_ready_', 'bp_host_']);
    putenv('PLAYGROUND_BASE_PATH');
}

check(
    'no QA rooms remain',
    (int) $pdo->query('SELECT COUNT(*) FROM bp_rooms')->fetchColumn(),
    0
);
check(
    'QA players removed',
    $createdPlayerIds === [] ? 0 : (int) $pdo->query('SELECT COUNT(*) FROM players WHERE id IN (' . implode(',', $createdPlayerIds) . ')')->fetchColumn(),
    0
);

fwrite(STDOUT, PHP_EOL . 'Passed: ' . $pass . ', Failed: ' . $fail . PHP_EOL);
if ($fail > 0) {
    fwrite(STDOUT, 'Failures: ' . implode(', ', $failures) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'ALL CHECKS PASSED' . PHP_EOL);
exit(0);
