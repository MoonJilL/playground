<?php
/**
 * Generate English prompts for Bomb Party from the English dictionary.
 *
 * Source: English Speller Database (ESDL/SCOWLv2)
 *   https://github.com/en-wl/wordlist
 * License: MIT-like (Copyright 2000-2026 Kevin Atkinson)
 *
 * Prompt criteria:
 * - 2 or 3 letters
 * - Must have at least min_prompt_word_count (30) valid words in dictionary
 * - Balanced distribution: 70% 2-letter, 30% 3-letter (per lexicon config)
 * - No duplicate prompts
 */

declare(strict_types=1);

$rootDir = dirname(__DIR__);
$dictFile = $rootDir . '/database/seeds/bomb-party/dictionary/bomb_party_dictionary_en_001.sql';
$outputFile = $rootDir . '/database/seeds/bomb-party/prompts/bomb_party_prompts_en_001.sql';
$reportFile = $rootDir . '/prompt_build_report.txt';

$minPromptWordCount = (int) ($argv[1] ?? 30);
$promptLengths = [2, 3];
$promptMixPercent = [70, 30]; // 70% 2-letter, 30% 3-letter

if (!is_file($dictFile)) {
    fwrite(STDERR, "Dictionary file not found: $dictFile\n");
    exit(1);
}

// Parse dictionary words from SQL file
$words = [];
$handle = fopen($dictFile, 'r');
if (!$handle) {
    fwrite(STDERR, "Cannot open dictionary file\n");
    exit(1);
}

while (($line = fgets($handle)) !== false) {
    if (!preg_match("/^\s*\('([^']+)',(\d+),(\d+),'en'\)/", $line, $m)) {
        continue;
    }
    $words[] = $m[1];
}
fclose($handle);

echo "Loaded " . count($words) . " English words\n";

// Build map: prompt => count of words containing it
$promptCounts = [];
$promptWords = [];

foreach ($words as $word) {
    $wordLen = strlen($word);
    foreach ($promptLengths as $plen) {
        if ($wordLen < $plen) {
            continue;
        }
        for ($i = 0; $i <= $wordLen - $plen; $i++) {
            $prompt = substr($word, $i, $plen);
            if (!isset($promptCounts[$prompt])) {
                $promptCounts[$prompt] = 0;
                $promptWords[$prompt] = [];
            }
            $promptCounts[$prompt]++;
            $promptWords[$prompt][] = $word;
        }
    }
}

// Filter prompts: must have at least minPromptWordCount words
$eligiblePrompts = [];
foreach ($promptCounts as $prompt => $count) {
    if ($count >= $minPromptWordCount) {
        $eligiblePrompts[$prompt] = $count;
    }
}

echo "Eligible prompts (>= $minPromptWordCount words): " . count($eligiblePrompts) . "\n";

// Select prompts with balanced distribution
// Target: 70% 2-letter, 30% 3-letter
$twoLetterPrompts = [];
$threeLetterPrompts = [];

foreach ($eligiblePrompts as $prompt => $count) {
    if (strlen($prompt) === 2) {
        $twoLetterPrompts[$prompt] = $count;
    } elseif (strlen($prompt) === 3) {
        $threeLetterPrompts[$prompt] = $count;
    }
}

echo "2-letter eligible: " . count($twoLetterPrompts) . "\n";
echo "3-letter eligible: " . count($threeLetterPrompts) . "\n";

// Sort by word count (most versatile first)
arsort($twoLetterPrompts);
arsort($threeLetterPrompts);

// Calculate target counts
$totalTarget = min(200, count($eligiblePrompts)); // Cap at 200 prompts for seed
$targetTwoLetter = (int) round($totalTarget * $promptMixPercent[0] / 100);
$targetThreeLetter = $totalTarget - $targetTwoLetter;

$targetTwoLetter = min($targetTwoLetter, count($twoLetterPrompts));
$targetThreeLetter = min($targetThreeLetter, count($threeLetterPrompts));

$selectedPrompts = [];

// Select top 2-letter prompts
$i = 0;
foreach ($twoLetterPrompts as $prompt => $count) {
    if ($i >= $targetTwoLetter) {
        break;
    }
    $selectedPrompts[$prompt] = $count;
    $i++;
}

// Select top 3-letter prompts
$i = 0;
foreach ($threeLetterPrompts as $prompt => $count) {
    if ($i >= $targetThreeLetter) {
        break;
    }
    $selectedPrompts[$prompt] = $count;
    $i++;
}

// Sort alphabetically for stable output
ksort($selectedPrompts);

echo "Selected prompts: " . count($selectedPrompts) . "\n";
echo "  2-letter: " . $targetTwoLetter . "\n";
echo "  3-letter: " . $targetThreeLetter . "\n";

// Verify each prompt has valid words
$verifiedPrompts = [];
foreach ($selectedPrompts as $prompt => $count) {
    $wordList = $promptWords[$prompt];
    // Verify all words exist in our dictionary (they should, since we built from it)
    $validWordCount = count(array_unique($wordList));
    if ($validWordCount >= $minPromptWordCount) {
        $verifiedPrompts[$prompt] = $validWordCount;
    }
}

echo "Verified prompts: " . count($verifiedPrompts) . "\n";

// Generate SQL
$sqlLines = [];
$sqlLines[] = '-- Bomb Party English Prompts Seed';
$sqlLines[] = '-- Source: English Speller Database (ESDB, formerly SCOWLv2)';
$sqlLines[] = '--   https://github.com/en-wl/wordlist';
$sqlLines[] = '-- License: MIT-like (Copyright 2000-2026 Kevin Atkinson)';
$sqlLines[] = '-- Prompts generated from English dictionary words';
$sqlLines[] = '-- Each prompt has at least ' . $minPromptWordCount . ' valid words';
$sqlLines[] = '-- Table: bp_prompts (prompt, word_count, is_active, language)';
$sqlLines[] = '-- Generated: ' . date('Y-m-d H:i:s') . ' UTC';
$sqlLines[] = '';
$sqlLines[] = 'INSERT INTO `bp_prompts` (`prompt`, `word_count`, `is_active`, `language`) VALUES';

$valueLines = [];
foreach ($verifiedPrompts as $prompt => $wordCount) {
    $valueLines[] = "    ('" . $prompt . "'," . $wordCount . ",1,'en')";
}

$sqlLines[] = implode(",\n", $valueLines);
$sqlLines[] = ';';

file_put_contents($outputFile, implode("\n", $sqlLines) . "\n");

// Write report
$report = [];
$report[] = "ESDB English Prompts Build Report";
$report[] = "===================================";
$report[] = "Source: https://github.com/en-wl/wordlist (ESDB/SCOWLv2)";
$report[] = "License: MIT-like (Copyright 2000-2026 Kevin Atkinson)";
$report[] = "Dictionary words: " . count($words);
$report[] = "Min prompt word count: $minPromptWordCount";
$report[] = "Eligible prompts: " . count($eligiblePrompts);
$report[] = "  2-letter eligible: " . count($twoLetterPrompts);
$report[] = "  3-letter eligible: " . count($threeLetterPrompts);
$report[] = "Selected prompts: " . count($verifiedPrompts);
$report[] = "  2-letter selected: " . $targetTwoLetter;
$report[] = "  3-letter selected: " . $targetThreeLetter;
$report[] = "";
$report[] = "Selected prompts (prompt => word_count):";
foreach ($verifiedPrompts as $prompt => $count) {
    $report[] = "  $prompt => $count";
}

file_put_contents($reportFile, implode("\n", $report) . "\n");

echo "Prompt build complete.\n";
echo "Verified prompts: " . count($verifiedPrompts) . "\n";
echo "Output: $outputFile\n";
echo "Report: $reportFile\n";
