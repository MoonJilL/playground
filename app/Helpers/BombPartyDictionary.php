<?php

declare(strict_types=1);

namespace App\Helpers;

use PDO;

/**
 * Server-side access to the Bomb Party dictionary and prompts.
 *
 * The dictionary is never sent to the browser. Lookups use prepared
 * statements on the bp_dictionary primary key. Prompt matching is a
 * contiguous substring check, not a subsequence check.
 */
class BombPartyDictionary
{
    public const WORD_PATTERN = '/^[a-z]{3,32}$/';

    public const ERROR_INVALID_FORMAT = 'invalid_format';
    public const ERROR_NO_PROMPT = 'missing_prompt';
    public const ERROR_NOT_FOUND = 'not_in_dictionary';
    public const ERROR_ALREADY_USED = 'already_used';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Normalize a raw word: trim surrounding whitespace and ASCII-lowercase.
     */
    public static function normalize(string $raw): string
    {
        return strtolower(trim($raw));
    }

    /**
     * Validate the normalized word format `^[a-z]{3,32}$`.
     */
    public static function isValidFormat(string $word): bool
    {
        return preg_match(self::WORD_PATTERN, $word) === 1;
    }

    /**
     * Whether the word contains the prompt as a contiguous substring.
     */
    public static function containsPrompt(string $word, string $prompt): bool
    {
        return $prompt !== '' && strpos($word, $prompt) !== false;
    }

    /**
     * Whether the word exists in the dictionary for the given language.
     *
     * @param string $language Language tag ('id', 'en'). Defaults to 'id'.
     */
    public function exists(string $word, string $language = BombPartyLanguage::DEFAULT): bool
    {
        $language = BombPartyLanguage::assertValid($language);

        $stmt = $this->pdo->prepare('SELECT 1 FROM bp_dictionary WHERE word = ? AND language = ? LIMIT 1');
        $stmt->execute([$word, $language]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Whether the word was already accepted in this match.
     */
    public function isWordUsedInMatch(int $matchId, string $word): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM bp_words WHERE match_id = ? AND word = ? LIMIT 1');
        $stmt->execute([$matchId, $word]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Fetch one prompt row for the requested room language.
     *
     * Invalid language tags are rejected before the query; missing prompts
     * still return null for supported languages.
     *
     * @return array{prompt: string, word_count: int, is_active: int}|null
     */
    public function getPrompt(string $prompt, string $language = BombPartyLanguage::DEFAULT): ?array
    {
        $language = BombPartyLanguage::assertValid($language);

        $stmt = $this->pdo->prepare(
            'SELECT prompt, word_count, is_active FROM bp_prompts WHERE prompt = ? AND language = ? LIMIT 1'
        );
        $stmt->execute([$prompt, $language]);

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return [
            'prompt' => (string) $row['prompt'],
            'word_count' => (int) $row['word_count'],
            'is_active' => (int) $row['is_active'],
        ];
    }

    /**
     * Count active prompts for the requested language that meet the minimum
     * answer count. Never mixes languages in the total.
     */
    public function countActivePrompts(string $language = BombPartyLanguage::DEFAULT): int
    {
        $language = BombPartyLanguage::assertValid($language);
        $min = (int) BombPartyConfig::get('lexicon.min_prompt_word_count', 20);
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM bp_prompts WHERE is_active = 1 AND word_count >= ? AND language = ?'
        );
        $stmt->execute([$min, $language]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Total number of words in the dictionary.
     */
    public function countWords(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM bp_dictionary')->fetchColumn();
    }

    /**
     * Validate a normalized answer against prompt, dictionary, and match history.
     *
     * Order matches docs/BOMB_PARTY_ARCHITECTURE.md section 7.2:
     * format, prompt, dictionary, uniqueness.
     *
     * @param string $language Language tag for dictionary lookup ('id', 'en').
     * @param int|null $matchId
     * @return array{valid: bool, code: string}
     */
    public function validateAnswer(string $word, string $prompt, string $language = BombPartyLanguage::DEFAULT, ?int $matchId = null): array
    {
        $language = BombPartyLanguage::assertValid($language);

        if (!self::isValidFormat($word)) {
            return ['valid' => false, 'code' => self::ERROR_INVALID_FORMAT];
        }

        if (!self::containsPrompt($word, $prompt)) {
            return ['valid' => false, 'code' => self::ERROR_NO_PROMPT];
        }

        if (!$this->exists($word, $language)) {
            return ['valid' => false, 'code' => self::ERROR_NOT_FOUND];
        }

        if ($matchId !== null && $this->isWordUsedInMatch($matchId, $word)) {
            return ['valid' => false, 'code' => self::ERROR_ALREADY_USED];
        }

        return ['valid' => true, 'code' => 'ok'];
    }
}
