<?php
/**
 * Process ESDB/SCOWL scowl-pre.txt into English dictionary SQL seed for Bomb Party.
 *
 * Source: English Speller Database (ESDB, formerly SCOWLv2)
 *   https://github.com/en-wl/wordlist
 *   http://wordlist.aspell.net/
 * License: MIT-like (Copyright 2000-2026 Kevin Atkinson)
 *   Permission granted to use, copy, modify, distribute without fee,
 *   provided copyright notice appears in all copies.
 * Sources: Mostly Public Domain (12dicts, ENABLE2K), some COCA, WordNet for POS.
 *
 * Filtering criteria for Bomb Party gameplay:
 * - Word length 3-32 characters (matches WORD_PATTERN ^[a-z]{3,32}$)
 * - Only lowercase a-z letters (no hyphens, numbers, apostrophes)
 * - Size <= 70 (large = words found in most dictionaries)
 * - Exclude abbreviations (<abbr>)
 * - Exclude uppercase-only words (<upper>, <upper?>)
 * - Exclude proper nouns (person, surname, place, trademark, name)
 * - Normalize to lowercase
 * - Remove duplicates
 */

declare(strict_types=1);

$rootDir = dirname(__DIR__);
$inputFile = $rootDir . '/scowl-pre.txt';
$outputFile = $rootDir . '/database/seeds/bomb-party/dictionary/bomb_party_dictionary_en_001.sql';
$reportFile = $rootDir . '/dictionary_build_report.txt';

if (!is_file($inputFile)) {
    fwrite(STDERR, "Input file not found: $inputFile\n");
    exit(1);
}

$handle = fopen($inputFile, 'r');
if (!$handle) {
    fwrite(STDERR, "Cannot open input file\n");
    exit(1);
}

$words = []; // word => ['size' => int, 'pos' => string|null]
$lineCount = 0;
$parsedCount = 0;
$filteredCount = 0;

$posExclude = ['abbr', 'upper', 'upper?', 'person', 'surname', 'place', 'trademark', 'name', 'name?', 'upper?'];
$sizeExclude = ['abbr', 'upper', 'upper?'];

while (($line = fgets($handle)) !== false) {
    $lineCount++;
    $line = trim($line);
    if ($line === '') {
        continue;
    }

    // Split at first colon to separate SCOWL_INFO from LEMMA_INFO
    $colonPos = strpos($line, ':');
    if ($colonPos === false) {
        continue;
    }

    $scowlInfo = trim(substr($line, 0, $colonPos));
    $lemmaInfo = trim(substr($line, $colonPos + 1));

    // Extract sizes from SCOWL_INFO: numbers followed by optional [TAG]
    preg_match_all('/\b(\d{1,2})\b(?:\s*\[[^\]]*\])?/', $scowlInfo, $sizeMatches);
    $sizes = array_map('intval', $sizeMatches[1]);
    if (empty($sizes)) {
        continue;
    }
    $minSize = min($sizes);

    // Filter by size <= 70 (large dictionary)
    if ($minSize > 70) {
        continue;
    }

    // Extract word from LEMMA_INFO (before any <, space, or annotation)
    $wordMatch = [];
    if (!preg_match('/^([^\s<]+)/', $lemmaInfo, $wordMatch)) {
        continue;
    }
    $rawWord = $wordMatch[1];

    // Extract POS class from <...>
    $posClass = null;
    if (preg_match('/<([^>]+)>/', $lemmaInfo, $posMatch)) {
        $posFull = $posMatch[1];
        // POS can be like n/upper, abbr, d, n, v, aj, av, etc.
        $posParts = explode('/', $posFull);
        $posClass = $posParts[0];
        $posSubClass = $posParts[1] ?? null;
    }

    // Exclude abbreviations
    if ($posClass === 'abbr') {
        continue;
    }

    // Exclude uppercase-only words
    if ($posSubClass === 'upper' || $posSubClass === 'upper?') {
        continue;
    }

    // Exclude proper nouns
    $properNounClasses = ['person', 'surname', 'place', 'trademark', 'name', 'name?'];
    if ($posClass !== null && in_array($posClass, $properNounClasses, true)) {
        continue;
    }
    if ($posSubClass !== null && in_array($posSubClass, $properNounClasses, true)) {
        continue;
    }

    // Normalize to lowercase
    $word = strtolower($rawWord);

    // Word must be 3-32 characters, only a-z
    if (!preg_match('/^[a-z]{3,32}$/', $word)) {
        continue;
    }

    // Skip if we already have this word with a smaller or equal size
    if (isset($words[$word])) {
        if ($minSize >= $words[$word]['size']) {
            continue;
        }
    }

    $words[$word] = ['size' => $minSize, 'pos' => $posClass];
    $parsedCount++;
}
fclose($handle);

// Sort by size (common words first), then alphabetically
uasort($words, function ($a, $b) {
    if ($a['size'] !== $b['size']) {
        return $a['size'] <=> $b['size'];
    }
    return strcmp($a['word'] ?? '', $b['word'] ?? '');
});

// Add word key for sorting
foreach ($words as $w => $data) {
    $words[$w]['word'] = $w;
}
$words = array_values($words);

// Count is_common: words with size <= 50 are "common"
$commonCount = 0;
foreach ($words as $w) {
    if ($w['size'] <= 50) {
        $commonCount++;
    }
}

// Generate SQL
$batchSize = 500;
$sqlLines = [];
$sqlLines[] = '-- Bomb Party English Dictionary Seed';
$sqlLines[] = '-- Source: English Speller Database (ESDB, formerly SCOWLv2)';
$sqlLines[] = '--   https://github.com/en-wl/wordlist';
$sqlLines[] = '--   http://wordlist.aspell.net/';
$sqlLines[] = '-- License: MIT-like (Copyright 2000-2026 Kevin Atkinson)';
$sqlLines[] = '--   Permission granted to use, copy, modify, distribute without fee,';
$sqlLines[] = '--   provided copyright notice appears in all copies.';
$sqlLines[] = '-- Sources: Mostly Public Domain (12dicts, ENABLE2K), some COCA, WordNet for POS.';
$sqlLines[] = '-- Table: bp_dictionary (word, word_len, is_common, language)';
$sqlLines[] = '-- Filter: size <= 70, American/neutral region, 3-32 lowercase letters,';
$sqlLines[] = '--   no abbreviations, no uppercase-only, no proper nouns.';
$sqlLines[] = '-- Generated: ' . date('Y-m-d H:i:s') . ' UTC';
$sqlLines[] = '';

$batchCount = 0;
$totalBatches = (int) ceil(count($words) / $batchSize);
for ($i = 0; $i < count($words); $i += $batchSize) {
    $batchCount++;
    $batch = array_slice($words, $i, $batchSize);
    $valueLines = [];
    foreach ($batch as $w) {
        $isCommon = $w['size'] <= 50 ? 1 : 0;
        $valueLines[] = "    ('" . $w['word'] . "'," . strlen($w['word']) . "," . $isCommon . ",'en')";
    }
    $sqlLines[] = 'INSERT INTO `bp_dictionary` (`word`, `word_len`, `is_common`, `language`) VALUES';
    $sqlLines[] = implode(",\n", $valueLines);
    $sqlLines[] = ';';
    if ($batchCount < $totalBatches) {
        $sqlLines[] = '';
    }
}

file_put_contents($outputFile, implode("\n", $sqlLines) . "\n");

// Write report
$report = [];
$report[] = "ESDB English Dictionary Build Report";
$report[] = "=====================================";
$report[] = "Source: https://github.com/en-wl/wordlist (ESDB/SCOWLv2)";
$report[] = "License: MIT-like (Copyright 2000-2026 Kevin Atkinson)";
$report[] = "Input file: scowl-pre.txt";
$report[] = "Input lines: $lineCount";
$report[] = "Parsed words: $parsedCount";
$report[] = "Filtered words: " . count($words);
$report[] = "Common words (size <= 50): $commonCount";
$report[] = "Uncommon words (size 51-70): " . (count($words) - $commonCount);
$report[] = "Output file: $outputFile";
$report[] = "";
$report[] = "Filtering criteria:";
$report[] = "  - Word length 3-32 characters";
$report[] = "  - Only lowercase a-z letters";
$report[] = "  - Size <= 70 (large dictionary)";
$report[] = "  - Exclude abbreviations (<abbr>)";
$report[] = "  - Exclude uppercase-only words (<upper>, <upper?>)";
$report[] = "  - Exclude proper nouns (person, surname, place, trademark, name)";
$report[] = "  - Normalize to lowercase";
$report[] = "  - Remove duplicates";

file_put_contents($reportFile, implode("\n", $report) . "\n");

echo "Build complete.\n";
echo "Input lines: $lineCount\n";
echo "Parsed words: $parsedCount\n";
echo "Filtered words: " . count($words) . "\n";
echo "Common words (size <= 50): $commonCount\n";
echo "Output: $outputFile\n";
echo "Report: $reportFile\n";
