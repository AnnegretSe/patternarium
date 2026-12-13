<?php

namespace App\Files;

/**
 * Suggests the language of a pattern file from words in its name (docs/SPEC.md,
 * "Release 4: Import Stricken und Häkeln", Sprache): "Wolkenschal deutsch.pdf" is German.
 * Words are compared like the filename keywords (case and umlauts folded); a short code
 * configured in upper case (DE, EN) matches only in upper case. Letters and digits are
 * split ("suomeksi1"). Nothing is suggested without a match or when the name names two
 * languages.
 */
final class LanguageSuggester
{
    /**
     * @param  array<string, list<string>>  $languages  config('import.languages'): code => words
     */
    public function __construct(private readonly array $languages) {}

    /**
     * @return list<string> the known language codes, in configured order
     */
    public function codes(): array
    {
        return array_keys($this->languages);
    }

    public function suggest(string $filename): ?string
    {
        $raw = preg_split('/[^\p{L}\p{N}]+|(?<=\p{L})(?=\p{N})|(?<=\p{N})(?=\p{L})/u', pathinfo($filename, PATHINFO_FILENAME), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $folded = array_map($this->fold(...), $raw);

        $found = [];
        foreach ($this->languages as $code => $words) {
            foreach ($words as $word) {
                $isCode = mb_strlen($word) <= 3 && mb_strtoupper($word) === $word;
                $hit = $isCode ? in_array($word, $raw, true) : in_array($this->fold($word), $folded, true);
                if ($hit) {
                    $found[] = $code;
                    break;
                }
            }
        }

        return count($found) === 1 ? $found[0] : null;
    }

    /** The language's name in the UI language ("Deutsch", "English"); the upper-case code when unknown. */
    public static function label(string $code): string
    {
        $key = "files.languages.{$code}";

        return __($key) !== $key ? __($key) : mb_strtoupper($code);
    }

    private function fold(string $word): string
    {
        return strtr(mb_strtolower($word), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'ç' => 'c']);
    }
}
