<?php

namespace App\Import;

use App\Files\NameWords;
use Illuminate\Support\Str;

/**
 * The title a pattern gets on import, cleaned from its folder or file name (docs/SPEC.md,
 * "Release 4: Import Stricken und Häkeln", Import-Titel). Shop downloads come with names
 * like "1000-ABCD-465-D__Wiesental_Strickjacke_mit_Kapuze" or
 * "MUSTERWORT-in-english-last-version(1)"; the import makes "Wiesental Strickjacke mit
 * Kapuze" and "Musterwort" of them. Left out are:
 *
 * - a copy suffix at the end ("(1)") and an article-number block at the start (upper-case
 *   letters and digits joined by hyphens, at least two digits, e.g. "1000-ABCD-465-D__");
 * - every filename keyword (also those of several words, "copy shop") and the title
 *   stopwords (config/import.php: generic words, "min", "final", "last version", "v2" …);
 * - language words (config/import.php, languages) with an "in" before them; a short code
 *   (DE, EN) only in capitals, as "de" and "en" are ordinary words.
 *
 * Words are found like the filename rules find them (NameWords: joined words and digits
 * split), so "AnleitungSockenwunder1" becomes "Sockenwunder 1". Unlike the title
 * suggestion, numbers, single letters and short words stay: the name is shortened, not
 * rewritten. Underscores become spaces, " - " and hyphens between kept words stay, words
 * in capitals are written normally (abbreviations up to three characters stay). When
 * nothing is left, the name stays as it was.
 */
final class ImportTitle
{
    private const ARTICLE_NUMBER = '/^(?=(?:[^\s_]*\d){2})[\p{Lu}\d]+(?:-[\p{Lu}\d]+)+(?:[\s_]+|$)/u';

    private const COPY_SUFFIX = '/\s*\(\d{1,3}\)\s*$/u';

    private const CONNECTORS = ['und', 'and', '&', '+'];

    /** @var list<list<string>> normalised phrases to leave out */
    private array $phrases = [];

    /** @var list<list<string>> normalised language phrases (an "in" before them goes too) */
    private array $languagePhrases = [];

    /** @var list<string> short language codes, compared case-sensitively */
    private array $codes = [];

    /**
     * @param  array<string, mixed>  $keywords  config('import.keywords')
     * @param  list<string>  $stopwords  config('import.title_stopwords')
     * @param  array<string, list<string>>  $languages  config('import.languages')
     */
    public function __construct(array $keywords, array $stopwords, array $languages)
    {
        array_walk_recursive($keywords, function (string $keyword) {
            $this->phrases[] = $this->phrase($keyword);
        });
        foreach ($stopwords as $stopword) {
            $this->phrases[] = $this->phrase($stopword);
        }
        foreach ($languages as $words) {
            foreach ($words as $word) {
                if (mb_strlen($word) <= 3 && mb_strtoupper($word) === $word) {
                    $this->codes[] = $word;
                } else {
                    $this->languagePhrases[] = $this->phrase($word);
                }
            }
        }
        $this->phrases = array_values(array_filter($this->phrases));
    }

    /**
     * The name a planned pattern node was made from: its folder name, or for a single
     * file directly in a category its file name without the extension.
     *
     * @param  array{path: string, files?: list<array{path: string}>}  $node
     */
    public static function original(array $node): string
    {
        if (isset($node['original'])) {
            return $node['original'];
        }
        $name = basename($node['path']);
        $isFile = array_filter($node['files'] ?? [], fn (array $file) => $file['path'] === $node['path']) !== [];

        return $isFile ? pathinfo($name, PATHINFO_FILENAME) : $name;
    }

    /** The cleaned title of a folder name or a file name without its extension. */
    public function clean(string $name): string
    {
        $text = preg_replace(self::COPY_SUFFIX, '', $name) ?? $name;
        $text = preg_replace(self::ARTICLE_NUMBER, '', $text) ?? $text;

        $tokens = NameWords::withSeparators($text);
        $normalised = array_map(fn (array $token) => $this->normalise($token['word']), $tokens);
        $drop = array_fill(0, count($tokens), false);

        foreach ($this->phrases as $phrase) {
            foreach ($this->positions($normalised, $phrase) as $start) {
                array_splice($drop, $start, count($phrase), array_fill(0, count($phrase), true));
            }
        }
        foreach ($this->languagePhrases as $phrase) {
            foreach ($this->positions($normalised, $phrase) as $start) {
                array_splice($drop, $start, count($phrase), array_fill(0, count($phrase), true));
                if ($start > 0 && $normalised[$start - 1] === 'in') {
                    $drop[$start - 1] = true;
                }
            }
        }
        foreach ($tokens as $index => $token) {
            if (in_array($token['word'], $this->codes, true)) {
                $drop[$index] = true;
                if ($index > 0 && $normalised[$index - 1] === 'in') {
                    $drop[$index - 1] = true;
                }
            }
        }

        $kept = array_keys(array_filter($drop, fn (bool $dropped) => ! $dropped));
        while ($kept !== [] && in_array($normalised[$kept[0]], self::CONNECTORS, true)) {
            array_shift($kept);
        }
        while ($kept !== [] && in_array($normalised[end($kept)], self::CONNECTORS, true)) {
            array_pop($kept);
        }

        $title = '';
        $previous = null;
        foreach ($kept as $index) {
            if ($previous !== null) {
                $title .= $previous === $index - 1 ? $this->separator($tokens[$index]['before']) : ' ';
            }
            $title .= $this->normaliseCase($tokens[$index]['word']);
            $previous = $index;
        }

        return $title === '' ? $name : $title;
    }

    /** " - " stays, a hyphen between two words stays ("Lisa-Marie"), anything else is a space. */
    private function separator(string $between): string
    {
        if (trim($between) === '-') {
            return $between === '-' ? '-' : ' - ';
        }

        return ' ';
    }

    /** "MUSTERWORT" → "Musterwort"; "XL", "A0" and mixed words stay. */
    private function normaliseCase(string $word): string
    {
        if (mb_strlen($word) > 3 && mb_strtoupper($word) === $word && preg_match('/\p{L}/u', $word) === 1) {
            return Str::ucfirst(mb_strtolower($word));
        }

        return $word;
    }

    /**
     * @param  list<string>  $words
     * @param  list<string>  $phrase
     * @return list<int>
     */
    private function positions(array $words, array $phrase): array
    {
        $length = count($phrase);
        $found = [];
        for ($i = 0; $length > 0 && $i + $length <= count($words); $i++) {
            if (array_slice($words, $i, $length) === $phrase) {
                $found[] = $i;
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private function phrase(string $text): array
    {
        return array_map($this->normalise(...), NameWords::split($text));
    }

    private function normalise(string $word): string
    {
        return strtr(mb_strtolower($word), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'ç' => 'c']);
    }
}
