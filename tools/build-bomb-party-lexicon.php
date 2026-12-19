<?php

declare(strict_types=1);

/**
 * Bomb Party lexicon builder (source-agnostic).
 *
 * Reads either:
 *   (a) a Hunspell .dic/.aff pair, applying prefix/suffix affix expansion, or
 *   (b) a plain word-per-line UTF-8 file.
 *
 * Then normalizes, filters to ^[a-z]{3,32}$, deduplicates, caps the output,
 * computes 2- and 3-letter prompt counts, and emits idempotent SQL seed chunks.
 *
 * Usage (Windows XAMPP):
 *   php tools/build-bomb-party-lexicon.php
 *   php tools/build-bomb-party-lexicon.php --words=path/to/words.txt
 *   php tools/build-bomb-party-lexicon.php --dic=... --aff=... --out-dir=... --max-words=400000
 *   php tools/build-bomb-party-lexicon.php --load
 *
 * This is a CLI tool only. It is not reachable over HTTP.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('memory_limit', '512M');
ini_set('serialize_precision', '-1');

final class BombPartyLexiconBuilder
{
    private const CHUNK_ROWS = 500;
    private const CHUNK_BYTES = 1900000;

    /** @var string short|long|num|utf-8 */
    private string $flagType = 'short';

    /** @var array<string, array<int, array{strip: string, add: string, cont: array<int, string>, cond: string}>> */
    private array $prefixes = [];

    /** @var array<string, array<int, array{strip: string, add: string, cont: array<int, string>, cond: string}>> */
    private array $suffixes = [];

    /** @var array<string, array<string, bool>> */
    private array $crossProduct = ['PFX' => [], 'SFX' => []];

    private ?string $circumfixFlag = null;
    private ?string $needAffixFlag = null;
    private ?string $onlyInCompoundFlag = null;
    private ?string $forbiddenWordFlag = null;
    private int $maxWords;

    /** @var array<string, int> */
    private array $stats = [
        'entries_read' => 0,
        'roots_expandable' => 0,
        'forms_root' => 0,
        'forms_prefix' => 0,
        'forms_suffix' => 0,
        'forms_prefix_suffix' => 0,
        'forms_plain_list' => 0,
        'rejected_flags' => 0,
        'rejected_format' => 0,
    ];

    public function __construct(int $maxWords)
    {
        if ($maxWords < 1) {
            throw new RuntimeException('max-words must be >= 1.');
        }
        $this->maxWords = $maxWords;
    }

    public function loadAff(string $path): void
    {
        $content = $this->readFile($path);
        foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $raw) {
            $line = $raw;
            $hash = strpos($line, '#');
            if ($hash !== false) {
                $line = substr($line, 0, $hash);
            }
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = preg_split('/\s+/', $line) ?: [];
            $directive = strtoupper((string) ($parts[0] ?? ''));

            if ($directive === 'FLAG') {
                $this->flagType = strtolower((string) ($parts[1] ?? 'short'));
                continue;
            }
            if ($directive === 'SET') {
                // Ignored on purpose: input is always read as UTF-8.
                continue;
            }
            if ($directive === 'CIRCUMFIX') {
                $this->circumfixFlag = (string) ($parts[1] ?? '');
                continue;
            }
            if ($directive === 'NEEDAFFIX') {
                $this->needAffixFlag = (string) ($parts[1] ?? '');
                continue;
            }
            if ($directive === 'ONLYINCOMPOUND') {
                $this->onlyInCompoundFlag = (string) ($parts[1] ?? '');
                continue;
            }
            if ($directive === 'FORBIDDENWORD') {
                $this->forbiddenWordFlag = (string) ($parts[1] ?? '');
                continue;
            }
            if ($directive !== 'PFX' && $directive !== 'SFX') {
                continue;
            }

            $flag = (string) ($parts[1] ?? '');
            if ($flag === '') {
                continue;
            }

            // Header: PFX flag Y|N count
            if (isset($parts[2], $parts[3])
                && ($parts[2] === 'Y' || $parts[2] === 'N')
                && ctype_digit((string) $parts[3])
            ) {
                $this->crossProduct[$directive][$flag] = $parts[2] === 'Y';
                continue;
            }

            // Rule: PFX flag strip add condition [morph...]
            if (!isset($parts[4])) {
                continue;
            }

            $strip = $parts[2] === '0' ? '' : (string) $parts[2];
            [$add, $cont] = $this->parseAddField((string) $parts[3]);
            $rule = [
                'strip' => $strip,
                'add' => $add,
                'cont' => $cont,
                'cond' => (string) $parts[4],
            ];

            if ($directive === 'PFX') {
                $this->prefixes[$flag][] = $rule;
            } else {
                $this->suffixes[$flag][] = $rule;
            }
        }
    }

    /**
     * @return array<int, array{0: string, 1: array<int, string>}>
     */
    public function loadDic(string $path): array
    {
        $content = $this->readFile($path);
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $entries = [];

        foreach ($lines as $index => $raw) {
            if ($index === 0) {
                continue; // Hunspell entry count header.
            }
            $line = rtrim($raw, "\r\n");
            if (trim($line) === '') {
                continue;
            }

            // Morphological fields are tab-separated after the word/flags field.
            $tab = strpos($line, "\t");
            $field = trim($tab === false ? $line : substr($line, 0, $tab));
            if ($field === '') {
                continue;
            }

            $word = $field;
            $flagsString = '';
            $slash = strrpos($field, '/');
            if ($slash !== false) {
                $word = substr($field, 0, $slash);
                $flagsString = substr($field, $slash + 1);
            }

            $word = str_replace('\\/', '/', $word);
            $entries[] = [$word, $this->splitFlags($flagsString)];
            $this->stats['entries_read']++;
        }

        return $entries;
    }

    /**
     * @return array<int, string>
     */
    public function loadWordList(string $path): array
    {
        $content = $this->readFile($path);
        $words = [];
        foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $raw) {
            $line = trim($raw);
            if ($line === '' || strncmp($line, '#', 1) === 0) {
                continue;
            }
            $words[] = $line;
            $this->stats['entries_read']++;
        }

        return $words;
    }

    /**
     * Expand Hunspell entries into final words.
     *
     * @param array<int, array{0: string, 1: array<int, string>}> $entries
     * @return array<string, bool> word => is_common
     */
    public function expand(array $entries): array
    {
        /** @var array<string, bool> $forms */
        $forms = [];

        foreach ($entries as $entry) {
            [$root, $rootFlags] = $entry;

            // Only plain lowercase ASCII roots can produce allowed words.
            // This drops proper nouns, multiword entries, abbreviations,
            // and affix fragments before expansion.
            if (preg_match('/^[a-z]+$/', $root) !== 1) {
                $this->stats['rejected_format']++;
                continue;
            }

            $this->stats['roots_expandable']++;

            if (!$this->hasBlockingFlag($rootFlags)
                && ($this->needAffixFlag === null || !in_array($this->needAffixFlag, $rootFlags, true))
            ) {
                if ($this->addForm($forms, $root, true)) {
                    $this->stats['forms_root']++;
                }
            }

            foreach ($rootFlags as $prefixFlag) {
                foreach ($this->prefixes[$prefixFlag] ?? [] as $prefixRule) {
                    $applied = $this->applyPrefix($root, $prefixRule);
                    if ($applied === null) {
                        continue;
                    }
                    [$prefixed, $prefixCont] = $applied;
                    $this->consider($forms, $prefixed, $rootFlags, $prefixCont, false, 'forms_prefix');

                    foreach ($this->mergeFlags($rootFlags, $prefixCont) as $suffixFlag) {
                        if (!$this->crossAllowed($prefixFlag, $suffixFlag)) {
                            continue;
                        }
                        foreach ($this->suffixes[$suffixFlag] ?? [] as $suffixRule) {
                            $appliedPair = $this->applySuffix($prefixed, $suffixRule);
                            if ($appliedPair === null) {
                                continue;
                            }
                            [$final, $suffixCont] = $appliedPair;
                            $paired = $this->circumfixPaired($prefixCont, $suffixCont);
                            if ($paired === null) {
                                continue;
                            }
                            $this->consider($forms, $final, $rootFlags, $this->mergeFlags($prefixCont, $suffixCont), $paired, 'forms_prefix_suffix');
                        }
                    }
                }
            }

            foreach ($rootFlags as $suffixFlag) {
                foreach ($this->suffixes[$suffixFlag] ?? [] as $suffixRule) {
                    $applied = $this->applySuffix($root, $suffixRule);
                    if ($applied === null) {
                        continue;
                    }
                    [$suffixed, $suffixCont] = $applied;
                    $this->consider($forms, $suffixed, $rootFlags, $suffixCont, false, 'forms_suffix');

                    foreach ($this->mergeFlags($rootFlags, $suffixCont) as $prefixFlag) {
                        if (!$this->crossAllowed($prefixFlag, $suffixFlag)) {
                            continue;
                        }
                        foreach ($this->prefixes[$prefixFlag] ?? [] as $prefixRule) {
                            $appliedPair = $this->applyPrefix($suffixed, $prefixRule);
                            if ($appliedPair === null) {
                                continue;
                            }
                            [$final, $prefixCont] = $appliedPair;
                            $paired = $this->circumfixPaired($prefixCont, $suffixCont);
                            if ($paired === null) {
                                continue;
                            }
                            $this->consider($forms, $final, $rootFlags, $this->mergeFlags($prefixCont, $suffixCont), $paired, 'forms_prefix_suffix');
                        }
                    }
                }
            }
        }

        return $forms;
    }

    /**
     * Add a final word-per-line list.
     *
     * @param array<int, string> $words
     * @return array<string, bool>
     */
    public function plainList(array $words): array
    {
        /** @var array<string, bool> $forms */
        $forms = [];
        foreach ($words as $word) {
            if ($this->addForm($forms, $word, true)) {
                $this->stats['forms_plain_list']++;
            }
        }

        return $forms;
    }

    /**
     * Count how many final words contain each 2- and 3-letter prompt.
     *
     * Returns `total` (all dictionary words) and `common` (`is_common = 1`)
     * candidates per prompt. Both are counted at most once per word.
     *
     * @param array<string, bool> $forms word => isCommon
     * @param array<int, int> $promptLengths
     * @return array<string, array{total: int, common: int}>
     */
    public function countPrompts(array $forms, array $promptLengths): array
    {
        /** @var array<string, array{total: int, common: int}> $counts */
        $counts = [];

        foreach ($forms as $word => $isCommon) {
            $length = strlen($word);
            foreach ($promptLengths as $promptLength) {
                if ($promptLength < 1 || $promptLength > $length) {
                    continue;
                }
                $seen = [];
                $last = $length - $promptLength;
                for ($i = 0; $i <= $last; $i++) {
                    $prompt = substr($word, $i, $promptLength);
                    if (isset($seen[$prompt])) {
                        continue; // count each word at most once per prompt
                    }
                    $seen[$prompt] = true;
                    if (!isset($counts[$prompt])) {
                        $counts[$prompt] = ['total' => 0, 'common' => 0];
                    }
                    $counts[$prompt]['total']++;
                    if ($isCommon) {
                        $counts[$prompt]['common']++;
                    }
                }
            }
        }

        return $counts;
    }

    /**
     * Build every prompt combination for the given lengths, with counts.
     *
     * @param array<string, array{total: int, common: int}> $counts
     * @param array<int, int> $promptLengths
     * @return array<string, array{total: int, common: int}>
     */
    public function allPromptCombinations(array $counts, array $promptLengths): array
    {
        $alphabet = str_split('abcdefghijklmnopqrstuvwxyz');
        $result = [];

        foreach ($promptLengths as $promptLength) {
            $combinations = [''];
            for ($i = 0; $i < $promptLength; $i++) {
                $next = [];
                foreach ($combinations as $prefix) {
                    foreach ($alphabet as $letter) {
                        $next[] = $prefix . $letter;
                    }
                }
                $combinations = $next;
            }
            foreach ($combinations as $prompt) {
                $stat = $counts[$prompt] ?? ['total' => 0, 'common' => 0];
                $result[$prompt] = ['total' => (int) $stat['total'], 'common' => (int) $stat['common']];
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * Write dictionary seed chunks.
     *
     * @param array<string, bool> $forms
     * @return array<int, array{file: string, rows: int, bytes: int}>
     */
    public function emitDictionary(array $forms, string $outputDir, string $header): array
    {
        ksort($forms);
        $rows = [];
        foreach ($forms as $word => $isCommon) {
            $rows[] = "('" . $word . "'," . strlen($word) . ',' . ($isCommon ? 1 : 0) . ')';
        }

        return $this->emitChunks(
            $rows,
            $outputDir,
            'bomb_party_dictionary_',
            $header,
            static function (array $chunk): string {
                return "INSERT INTO `bp_dictionary` (`word`, `word_len`, `is_common`) VALUES\n"
                    . implode(",\n", $chunk)
                    . "\nON DUPLICATE KEY UPDATE `word_len` = VALUES(`word_len`), `is_common` = VALUES(`is_common`);";
            }
        );
    }

    /**
     * Write prompt seed chunks.
     *
     * A prompt is active only when it has enough total candidates AND enough
     * everyday/common candidates. `word_count` stays the total count.
     *
     * @param array<string, array{total: int, common: int}> $prompts
     * @return array<int, array{file: string, rows: int, bytes: int}>
     */
    public function emitPrompts(
        array $prompts,
        int $minWordCount,
        int $minCommonWords,
        string $outputDir,
        string $header
    ): array {
        $rows = [];
        foreach ($prompts as $prompt => $stat) {
            $count = (int) $stat['total'];
            $common = (int) $stat['common'];
            $active = $count >= $minWordCount && $common >= $minCommonWords ? 1 : 0;
            $rows[] = "('" . $prompt . "'," . $count . ',' . $active . ')';
        }

        return $this->emitChunks(
            $rows,
            $outputDir,
            'bomb_party_prompts_',
            $header,
            static function (array $chunk): string {
                return "INSERT INTO `bp_prompts` (`prompt`, `word_count`, `is_active`) VALUES\n"
                    . implode(",\n", $chunk)
                    . "\nON DUPLICATE KEY UPDATE `word_count` = VALUES(`word_count`), `is_active` = VALUES(`is_active`);";
            }
        );
    }

    /**
     * @param array<int, string> $rows
     * @param callable(array<int, string>): string $statementBuilder
     * @return array<int, array{file: string, rows: int, bytes: int}>
     */
    private function emitChunks(
        array $rows,
        string $outputDir,
        string $filePrefix,
        string $header,
        callable $statementBuilder
    ): array {
        if (!is_dir($outputDir) && !mkdir($outputDir, 0775, true) && !is_dir($outputDir)) {
            throw new RuntimeException('Cannot create output directory: ' . $outputDir);
        }

        // Remove previously generated chunks so stale parts cannot be re-imported.
        foreach (glob($outputDir . '/' . $filePrefix . '*.sql') ?: [] as $old) {
            unlink($old);
        }

        $manifest = [];
        $chunkIndex = 0;
        $rowCount = count($rows);
        $offset = 0;

        do {
            $chunkIndex++;
            $filename = sprintf('%s%03d.sql', $filePrefix, $chunkIndex);
            $path = $outputDir . '/' . $filename;
            $content = $header . "\n-- Part " . $chunkIndex . "\n\n";
            $rowsInFile = 0;

            while ($offset < $rowCount) {
                $chunk = array_slice($rows, $offset, self::CHUNK_ROWS);
                $statement = $statementBuilder($chunk) . "\n";
                if ($rowsInFile > 0 && strlen($content) + strlen($statement) > self::CHUNK_BYTES) {
                    break;
                }
                $content .= $statement;
                $offset += count($chunk);
                $rowsInFile += count($chunk);
            }

            file_put_contents($path, $content);
            $manifest[] = ['file' => $filename, 'rows' => $rowsInFile, 'bytes' => strlen($content)];
        } while ($offset < $rowCount);

        return $manifest;
    }

    /**
     * @return array<string, int>
     */
    public function stats(): array
    {
        return $this->stats;
    }

    public function maxWords(): int
    {
        return $this->maxWords;
    }

    /**
     * @param array<string, bool> $forms
     */
    private function addForm(array &$forms, string $form, bool $isCommon = false): bool
    {
        $form = strtolower($form);

        if (preg_match('/^[a-z]{3,32}$/', $form) !== 1) {
            return false;
        }

        if (isset($forms[$form])) {
            if ($isCommon) {
                $forms[$form] = true;
            }

            return false;
        }

        if (count($forms) >= $this->maxWords) {
            throw new RuntimeException(
                'Lexicon cap exceeded: more than ' . $this->maxWords
                . ' unique words after filtering. Reduce expansion depth or raise lexicon.max_words.'
            );
        }

        $forms[$form] = $isCommon;

        return true;
    }

    /**
     * @param array<string, bool> $forms
     * @param array<int, string> $baseFlags
     * @param array<int, string> $contFlags
     */
    private function consider(
        array &$forms,
        string $word,
        array $baseFlags,
        array $contFlags,
        bool $circumfixPaired,
        string $statKey
    ): void {
        if ($this->hasBlockingFlag($baseFlags) || $this->hasBlockingFlag($contFlags)) {
            $this->stats['rejected_flags']++;
            return;
        }

        if ($this->needAffixFlag !== null && in_array($this->needAffixFlag, $contFlags, true)) {
            $this->stats['rejected_flags']++;
            return;
        }

        if ($this->circumfixFlag !== null
            && in_array($this->circumfixFlag, $contFlags, true)
            && !$circumfixPaired
        ) {
            $this->stats['rejected_flags']++;
            return;
        }

        if ($this->addForm($forms, $word)) {
            $this->stats[$statKey]++;
        }
    }

    /**
     * @param array<int, string> $flags
     */
    private function hasBlockingFlag(array $flags): bool
    {
        if ($this->onlyInCompoundFlag !== null && in_array($this->onlyInCompoundFlag, $flags, true)) {
            return true;
        }

        if ($this->forbiddenWordFlag !== null && in_array($this->forbiddenWordFlag, $flags, true)) {
            return true;
        }

        return false;
    }

    /**
     * @param array<int, string> $prefixCont
     * @param array<int, string> $suffixCont
     * @return bool|null null when circumfix pairing is invalid
     */
    private function circumfixPaired(array $prefixCont, array $suffixCont): ?bool
    {
        if ($this->circumfixFlag === null) {
            return false;
        }

        $inPrefix = in_array($this->circumfixFlag, $prefixCont, true);
        $inSuffix = in_array($this->circumfixFlag, $suffixCont, true);

        if ($inPrefix !== $inSuffix) {
            return null;
        }

        return $inPrefix && $inSuffix;
    }

    /**
     * @param array<int, string> $flagsA
     * @param array<int, string> $flagsB
     * @return array<int, string>
     */
    private function mergeFlags(array $flagsA, array $flagsB): array
    {
        return array_values(array_unique(array_merge($flagsA, $flagsB)));
    }

    private function crossAllowed(string $prefixFlag, string $suffixFlag): bool
    {
        return ($this->crossProduct['PFX'][$prefixFlag] ?? false)
            && ($this->crossProduct['SFX'][$suffixFlag] ?? false);
    }

    /**
     * @param array{strip: string, add: string, cont: array<int, string>, cond: string} $rule
     * @return array{0: string, 1: array<int, string>}|null
     */
    private function applyPrefix(string $word, array $rule): ?array
    {
        if (!$this->matchesCondition($rule['cond'], $word, true)) {
            return null;
        }

        if ($rule['strip'] !== '') {
            $stripLength = strlen($rule['strip']);
            if (strncmp($word, $rule['strip'], $stripLength) !== 0) {
                return null;
            }
            $word = substr($word, $stripLength);
        }

        return [$rule['add'] . $word, $rule['cont']];
    }

    /**
     * @param array{strip: string, add: string, cont: array<int, string>, cond: string} $rule
     * @return array{0: string, 1: array<int, string>}|null
     */
    private function applySuffix(string $word, array $rule): ?array
    {
        if (!$this->matchesCondition($rule['cond'], $word, false)) {
            return null;
        }

        if ($rule['strip'] !== '') {
            $stripLength = strlen($rule['strip']);
            if ($stripLength > strlen($word) || substr($word, -$stripLength) !== $rule['strip']) {
                return null;
            }
            $word = substr($word, 0, -$stripLength);
        }

        return [$word . $rule['add'], $rule['cont']];
    }

    private function matchesCondition(string $condition, string $word, bool $isPrefix): bool
    {
        if ($condition === '' || $condition === '.') {
            return true;
        }

        $pattern = $isPrefix ? '/^(?:' . $condition . ')/' : '/(?:' . $condition . ')$/';

        return preg_match($pattern, $word) === 1;
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function parseAddField(string $field): array
    {
        if ($field === '0' || $field === '') {
            return ['', []];
        }

        $slash = strrpos($field, '/');
        if ($slash === false) {
            return [$field, []];
        }

        $add = substr($field, 0, $slash);
        $cont = $this->splitFlags(substr($field, $slash + 1));

        return [$add === '0' ? '' : $add, $cont];
    }

    /**
     * @return array<int, string>
     */
    private function splitFlags(string $flags): array
    {
        if ($flags === '') {
            return [];
        }

        switch ($this->flagType) {
            case 'long':
                return str_split($flags, 2);
            case 'num':
                return array_values(array_filter(explode(',', $flags), static function (string $flag): bool {
                    return $flag !== '';
                }));
            case 'utf-8':
                return preg_split('//u', $flags, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            default:
                return str_split($flags);
        }
    }

    private function readFile(string $path): string
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('File not readable: ' . $path);
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('File not readable: ' . $path);
        }

        // Strip a UTF-8 BOM if present.
        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        }

        return $content;
    }
}

/**
 * Split generated SQL into individual statements.
 *
 * @return array<int, string>
 */
function bp_split_sql(string $sql): array
{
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
 * Load generated seed files into the configured database.
 *
 * @param array<int, string> $files
 */
function bp_load_sql_files(PDO $pdo, array $files): void
{
    foreach ($files as $file) {
        $sql = (string) file_get_contents($file);
        $statements = bp_split_sql($sql);
        $pdo->beginTransaction();
        try {
            foreach ($statements as $statement) {
                $pdo->exec($statement);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
        fwrite(STDOUT, 'Loaded ' . count($statements) . ' statements from ' . basename($file) . PHP_EOL);
    }
}

// ---------------------------------------------------------------------------
// CLI entry point
// ---------------------------------------------------------------------------

$root = dirname(__DIR__);
$projectConfig = require $root . '/config/bomb_party.php';

$options = getopt('', ['dic:', 'aff:', 'words:', 'out-dir:', 'max-words:', 'load', 'help']);

if (isset($options['help'])) {
    fwrite(STDOUT, <<<TXT
Bomb Party lexicon builder

Options:
  --dic=PATH       Hunspell .dic file (default: database/data/bomb-party/hunspell-id/id_ID.dic)
  --aff=PATH       Hunspell .aff file (default: database/data/bomb-party/hunspell-id/id_ID.aff)
  --words=PATH     Plain word-per-line file (overrides --dic/--aff)
  --out-dir=PATH   Output directory (default: database/seeds/bomb-party)
  --max-words=N    Unique word cap (default: config value {$projectConfig['lexicon']['max_words']})
  --load           Load generated SQL into the configured local database
  --help           Show this help

TXT
    );
    exit(0);
}

$maxWords = isset($options['max-words'])
    ? (int) $options['max-words']
    : (int) ($projectConfig['lexicon']['max_words'] ?? 400000);
$outDir = isset($options['out-dir'])
    ? (string) $options['out-dir']
    : $root . '/database/seeds/bomb-party';
$promptLengths = array_map('intval', (array) ($projectConfig['lexicon']['prompt_lengths'] ?? [2, 3]));
$minPromptWords = (int) ($projectConfig['lexicon']['min_prompt_word_count'] ?? 30);
$minPromptCommon = (int) ($projectConfig['lexicon']['min_prompt_common_words'] ?? 8);
$acceptanceWords = array_values(array_map('strval', (array) ($projectConfig['lexicon']['acceptance_words'] ?? [])));

$builder = new BombPartyLexiconBuilder($maxWords);
$sourceLabel = '';
$sourceHashes = [];

try {
    if (isset($options['words'])) {
        $wordsPath = (string) $options['words'];
        $sourceLabel = 'plain word list: ' . basename($wordsPath);
        $sourceHashes[basename($wordsPath)] = hash_file('sha256', $wordsPath) ?: '';
        $forms = $builder->plainList($builder->loadWordList($wordsPath));
    } else {
        $dicPath = isset($options['dic'])
            ? (string) $options['dic']
            : $root . '/database/data/bomb-party/hunspell-id/id_ID.dic';
        $affPath = isset($options['aff'])
            ? (string) $options['aff']
            : $root . '/database/data/bomb-party/hunspell-id/id_ID.aff';

        $sourceLabel = 'Hunspell: ' . basename($dicPath) . ' + ' . basename($affPath);
        $sourceHashes[basename($dicPath)] = hash_file('sha256', $dicPath) ?: '';
        $sourceHashes[basename($affPath)] = hash_file('sha256', $affPath) ?: '';

        $builder->loadAff($affPath);
        $forms = $builder->expand($builder->loadDic($dicPath));
    }
} catch (RuntimeException $exception) {
    fwrite(STDERR, 'BUILD FAILED: ' . $exception->getMessage() . PHP_EOL);
    exit(2);
}

$wordCount = count($forms);
$counts = $builder->countPrompts($forms, $promptLengths);
$prompts = $builder->allPromptCombinations($counts, $promptLengths);
$activePrompts = 0;
foreach ($prompts as $stat) {
    if ($stat['total'] >= $minPromptWords && $stat['common'] >= $minPromptCommon) {
        $activePrompts++;
    }
}

$missingAcceptance = [];
foreach ($acceptanceWords as $word) {
    if (!isset($forms[$word])) {
        $missingAcceptance[] = $word;
    }
}
$acceptancePassed = count($acceptanceWords) - count($missingAcceptance);
$acceptanceStrict = !isset($options['words']);

$licenseHeader = <<<TXT
-- Bomb Party Dictionary Seed (MODIFIED hunspell-id data)
-- License: LGPL-3.0-only
-- Source: hunspell-id id_ID.dic/id_ID.aff
-- See database/data/bomb-party/hunspell-id/NOTICE.md and CHANGES.md.
-- Generated by tools/build-bomb-party-lexicon.php; do not edit manually.
TXT;

$dictionaryHeader = $licenseHeader . "\n-- Table: bp_dictionary (word, word_len, is_common)";
$promptHeader = $licenseHeader . "\n-- Table: bp_prompts (prompt, word_count, is_active)";

$dictionaryFiles = $builder->emitDictionary($forms, $outDir . '/dictionary', $dictionaryHeader);
$promptFiles = $builder->emitPrompts($prompts, $minPromptWords, $minPromptCommon, $outDir . '/prompts', $promptHeader);

$manifest = [
    'generated_at' => gmdate('c'),
    'generator' => 'tools/build-bomb-party-lexicon.php',
    'source' => $sourceLabel,
    'source_sha256' => $sourceHashes,
    'max_words' => $maxWords,
    'words' => $wordCount,
    'prompts' => count($prompts),
    'active_prompts' => $activePrompts,
    'min_prompt_word_count' => $minPromptWords,
    'min_prompt_common_words' => $minPromptCommon,
    'prompt_balancing' => [
        'criteria' => 'total >= min_prompt_word_count AND common(is_common=1) >= min_prompt_common_words',
        'dictionary_unchanged' => true,
        'license' => 'LGPL-3.0-only',
        'source' => $sourceLabel,
    ],
    'prompt_lengths' => $promptLengths,
    'acceptance_words' => [
        'total' => count($acceptanceWords),
        'passed' => $acceptancePassed,
        'missing' => $missingAcceptance,
    ],
    'stats' => $builder->stats(),
    'files' => [
        'dictionary' => $dictionaryFiles,
        'prompts' => $promptFiles,
    ],
];
file_put_contents($outDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

$stats = $builder->stats();
fwrite(STDOUT, 'Source: ' . $sourceLabel . PHP_EOL);
fwrite(STDOUT, 'Entries read: ' . $stats['entries_read'] . PHP_EOL);
fwrite(STDOUT, 'Expandable roots: ' . $stats['roots_expandable'] . PHP_EOL);
fwrite(STDOUT, 'Words: ' . $wordCount . ' / cap ' . $maxWords . PHP_EOL);
fwrite(STDOUT, '  root: ' . $stats['forms_root']
    . ', prefix: ' . $stats['forms_prefix']
    . ', suffix: ' . $stats['forms_suffix']
    . ', prefix+suffix: ' . $stats['forms_prefix_suffix']
    . ', plain list: ' . $stats['forms_plain_list'] . PHP_EOL);
fwrite(STDOUT, 'Prompts: ' . count($prompts) . ' (' . $activePrompts . ' active with >= ' . $minPromptWords
    . ' words and >= ' . $minPromptCommon . ' common)' . PHP_EOL);
fwrite(STDOUT, 'Acceptance words: ' . $acceptancePassed . '/' . count($acceptanceWords) . PHP_EOL);
if ($missingAcceptance !== []) {
    fwrite(STDOUT, '  Missing: ' . implode(', ', $missingAcceptance) . PHP_EOL);
}
fwrite(STDOUT, 'Output: ' . $outDir . PHP_EOL);

if ($missingAcceptance !== [] && $acceptanceStrict) {
    fwrite(STDERR, 'BUILD FAILED: affix expansion did not produce all acceptance words.' . PHP_EOL);
    exit(2);
}

if (isset($options['load'])) {
    require $root . '/config/database.php';
    $files = [];
    foreach (['dictionary', 'prompts'] as $group) {
        foreach ($manifest['files'][$group] as $entry) {
            $files[] = $outDir . '/' . $group . '/' . $entry['file'];
        }
    }

    try {
        bp_load_sql_files(db(), $files);
        fwrite(STDOUT, 'Loaded into database: ' . db()->query('SELECT DATABASE()')->fetchColumn() . PHP_EOL);
        fwrite(STDOUT, 'bp_dictionary rows: ' . db()->query('SELECT COUNT(*) FROM bp_dictionary')->fetchColumn() . PHP_EOL);
        fwrite(STDOUT, 'bp_prompts rows: ' . db()->query('SELECT COUNT(*) FROM bp_prompts')->fetchColumn() . PHP_EOL);
    } catch (Throwable $exception) {
        fwrite(STDERR, 'LOAD FAILED: ' . $exception->getMessage() . PHP_EOL);
        exit(2);
    }
}

exit(0);
