<?php

namespace App\Files;

/**
 * The words of a file or folder name, as the filename rules see them (docs/SPEC.md,
 * "Release 4: Import Stricken und Häkeln", Zusammengeschriebene Wörter): split at every
 * character that is neither letter nor digit, at a change from lower to upper case after
 * at least two lower-case letters ("AnleitungSockenwunder" → Anleitung, Sockenwunder;
 * "eBook" stays one word) and between letters and digits
 * ("Sockenwunder1" → Sockenwunder, 1; "A0" → A, 0). Keywords are split the same way, so
 * "a0" still matches "A0-Wilma" and "v2" matches "final_v2".
 */
final class NameWords
{
    private const SPLIT = '/[^\p{L}\p{N}]+|(?<=\p{Ll}{2})(?=\p{Lu})|(?<=\p{L})(?=\p{N})|(?<=\p{N})(?=\p{L})/u';

    /**
     * @return list<string> the words, in their original spelling
     */
    public static function split(string $text): array
    {
        return preg_split(self::SPLIT, $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * The words with what separates each from the one before ('' for the first word and
     * inside joined words).
     *
     * @return list<array{word: string, before: string}>
     */
    public static function withSeparators(string $text): array
    {
        $parts = preg_split(self::SPLIT, $text, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_OFFSET_CAPTURE) ?: [];
        $words = [];
        $end = 0;
        foreach ($parts as [$word, $offset]) {
            $words[] = ['word' => $word, 'before' => substr($text, $end, $offset - $end)];
            $end = $offset + strlen($word);
        }

        return $words;
    }
}
