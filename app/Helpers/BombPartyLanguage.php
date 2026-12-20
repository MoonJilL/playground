<?php

declare(strict_types=1);

namespace App\Helpers;

use InvalidArgumentException;

/**
 * Supported Bomb Party room languages.
 *
 * A room language is chosen once when a room is created and is then the
 * server-side source of truth for prompts and dictionary validation for the
 * whole room/match lifecycle. Invalid input is rejected, never coerced.
 */
final class BombPartyLanguage
{
    public const DEFAULT = 'id';

    /** @var array<int, string> */
    public const SUPPORTED = ['id', 'en'];

    /** @var array<string, string> */
    private const LABELS = [
        'id' => 'Indonesian',
        'en' => 'English',
    ];

    /**
     * Whether the value is exactly one of the supported room languages.
     *
     * @param mixed $language
     */
    public static function isValid($language): bool
    {
        return is_string($language) && in_array($language, self::SUPPORTED, true);
    }

    /**
     * Return a validated language tag or reject invalid input.
     *
     * @param mixed $language
     * @throws InvalidArgumentException
     */
    public static function assertValid($language): string
    {
        if (!self::isValid($language)) {
            throw new InvalidArgumentException('Bomb Party language must be "id" or "en".');
        }

        return $language;
    }

    /**
     * Display labels keyed by language tag.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return self::LABELS;
    }

    /**
     * Human-readable display label for a supported language.
     *
     * @throws InvalidArgumentException
     */
    public static function label(string $language): string
    {
        $language = self::assertValid($language);

        return self::LABELS[$language];
    }
}
