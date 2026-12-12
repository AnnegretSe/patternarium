<?php

namespace App\Files;

use App\Hints\Rules\CrypticTitle;
use Illuminate\Support\Str;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Document;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Title suggestions from an instructions PDF (release 2, ticket 01; SPEC: Nacharbeiten,
 * "Phase 2 – Titelvorschlag"). Real files showed that the metadata title is mostly a
 * path or a program name, while the pattern name is usually among the largest text on
 * the title page. So it offers a few candidates to choose from, never a single answer:
 *
 * 1. the largest text pieces of page 1 (page 2 if page 1 has no text), by font size;
 *    rotated text (badges), sentences and pieces with numbers do not count;
 * 2. the metadata title, unless it is a path, a program name or just the filename;
 * 3. the filename, cleaned by the filename rules ("LindgardFullGuide.pdf" → "Lindgard").
 *
 * Every candidate is cleaned the same way: filler words out, article numbers stuck to a
 * word out ("Faltenrock480213"), words in capitals written normally (abbreviations up to
 * three characters stay). Cryptic ones (CrypticTitle) are dropped. A file that cannot be
 * read (encrypted, broken, not a PDF, too large) still gets the filename suggestion.
 * No text recognition: scanned instructions only get the filename.
 */
final class TitleSuggester
{
    public const MAX = 4;

    /** A suggestion longer than this is a sentence, not a name. */
    private const MAX_WORDS = 4;

    private const MAX_LENGTH = 40;

    /**
     * @param  list<string>  $fillerWords  config('import.title_filler_words')
     * @param  list<string>  $metadataRejects  config('import.title_metadata_rejects')
     * @param  int|float  $maxMb  config('import.pdf.max_mb')
     */
    public function __construct(
        private readonly FilePropertySuggester $filenames,
        private readonly array $fillerWords,
        private readonly array $metadataRejects,
        private readonly int|float $maxMb,
    ) {}

    /**
     * @return list<string>
     */
    public function suggest(string $path, string $filename): array
    {
        $document = $this->parse($path);

        $page = $document ? $this->pageCandidates($document) : [];
        $extras = array_values(array_filter([
            $document ? $this->metadataCandidate($document, $filename) : null,
            $this->filenameCandidate($filename),
        ]));

        // Metadata and filename keep their place; the page fills the rest.
        $seen = array_map($this->key(...), $page);
        $extras = array_values(array_filter($extras, fn (string $extra) => ! in_array($this->key($extra), $seen, true)));
        $result = [];
        foreach ([...array_slice($page, 0, self::MAX - count($extras)), ...$extras] as $candidate) {
            $result[$this->key($candidate)] ??= $candidate;
        }

        return array_slice(array_values($result), 0, self::MAX);
    }

    private function parse(string $path): ?Document
    {
        if (! is_file($path) || filesize($path) > $this->maxMb * 1024 * 1024) {
            return null;
        }
        $handle = fopen($path, 'rb');
        $head = $handle ? (string) fread($handle, 1024) : '';
        if ($handle) {
            fclose($handle);
        }
        if (! str_contains($head, '%PDF')) {
            return null;
        }

        try {
            $config = new Config;
            $config->setRetainImageContent(false);
            $config->setDataTmFontInfoHasToBeIncluded(true);

            return (new Parser([], $config))->parseFile($path);
        } catch (Throwable) {
            return null; // e.g. encrypted files, which the parser cannot read
        }
    }

    /**
     * Cleaned text pieces of the first page with text, largest first.
     *
     * @return list<string>
     */
    private function pageCandidates(Document $document): array
    {
        try {
            $pages = array_slice($document->getPages(), 0, 2);
            foreach ($pages as $page) {
                $pieces = $this->pieces($page->getDataTm());
                if ($pieces !== []) {
                    break;
                }
            }
        } catch (Throwable) {
            return [];
        }
        if (($pieces ?? []) === []) {
            return [];
        }

        // Largest first; equal sizes keep the reading order.
        $order = array_keys($pieces);
        usort($order, fn (int $a, int $b) => [$pieces[$b]['size'], $a] <=> [$pieces[$a]['size'], $b]);

        $candidates = [];
        foreach ($order as $index) {
            $clean = $this->clean($pieces[$index]['text']);
            if ($clean !== null) {
                $candidates[$this->key($clean)] ??= $clean;
            }
        }

        return array_values($candidates);
    }

    /**
     * Text pieces with their size: consecutive pieces of the same size on the same or the
     * next line are joined, as titles are often set in two lines ("Bluse" / "Lindgard" →
     * "Bluse Lindgard"); rotated text is skipped.
     *
     * @param  array<int, array<int, mixed>>  $data  Page::getDataTm() with font info
     * @return list<array{text: string, size: float}>
     */
    private function pieces(array $data): array
    {
        $pieces = [];
        $last = null;
        foreach ($data as $item) {
            $matrix = array_map('floatval', (array) ($item[0] ?? []));
            $text = trim(str_replace(["-\n", "\n", "\r"], ['-', ' ', ' '], (string) ($item[1] ?? '')));
            if ($text === '' || count($matrix) < 6 || abs($matrix[1]) > 0.01 || abs($matrix[2]) > 0.01) {
                continue;
            }
            $size = round((float) ($item[3] ?? 1) * abs($matrix[3]), 1);
            if ($size <= 0) {
                continue;
            }
            $y = $matrix[5];

            if ($last !== null && $pieces[$last]['size'] === $size && abs($pieces[$last]['y'] - $y) <= $size * 1.5) {
                $pieces[$last]['text'] .= ' '.$text;

                continue;
            }
            $pieces[] = ['text' => $text, 'size' => $size, 'y' => $y];
            $last = array_key_last($pieces);
        }

        return array_map(fn (array $piece) => ['text' => $piece['text'], 'size' => $piece['size']], $pieces);
    }

    private function metadataCandidate(Document $document, string $filename): ?string
    {
        $title = trim((string) ($document->getDetails()['Title'] ?? ''));
        if ($title === '' || preg_match('~[\\\\/]|\.\w{2,4}$~u', $title) === 1) {
            return null;
        }

        $words = $this->words($title);
        foreach ($this->metadataRejects as $reject) {
            if (str_contains(mb_strtolower($title), $reject)) {
                return null;
            }
        }
        if ($this->key(implode(' ', $words)) === $this->key(implode(' ', $this->words(pathinfo($filename, PATHINFO_FILENAME))))) {
            return null;
        }

        return $this->clean($title);
    }

    private function filenameCandidate(string $filename): ?string
    {
        // "LindgardFullGuide" → "Lindgard Full Guide", so the filename rules see the words.
        $name = preg_replace('/(?<=\p{Ll})(?=\p{Lu})/u', ' ', pathinfo($filename, PATHINFO_FILENAME)) ?? '';
        $title = $this->filenames->suggestTitle([$name.'.'.pathinfo($filename, PATHINFO_EXTENSION)]);

        return $title === '' ? null : $this->clean($title);
    }

    /** The cleaned candidate, or null when nothing usable is left. */
    private function clean(string $text): ?string
    {
        // Sentences and lists are not names.
        if (preg_match('/[:;!?,.·•|\/\\\\()"„“”…]/u', $text) === 1) {
            return null;
        }

        $words = [];
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $word = trim($word, " -–—_'’");
            // An article number stuck to a word: "Faltenrock480213" → "Faltenrock".
            $word = preg_replace('/^(\p{L}{2,})\d{3,}$/u', '$1', $word) ?? $word;
            if ($word === '' || $this->isFiller($word)) {
                continue;
            }
            $words[] = $word;
        }

        // Connectors left at the edges ("und Kleid") go too.
        $connectors = ['und', 'and', '&', '+', '-'];
        while ($words !== [] && in_array(mb_strtolower($words[0]), $connectors, true)) {
            array_shift($words);
        }
        while ($words !== [] && in_array(mb_strtolower(end($words)), $connectors, true)) {
            array_pop($words);
        }

        $title = Str::ucfirst(implode(' ', array_map($this->normaliseCase(...), $words)));
        if (mb_strlen($title) < 3
            || count($words) > self::MAX_WORDS
            || mb_strlen($title) > self::MAX_LENGTH
            || preg_match('/\d/u', $title) === 1
            || preg_match('/\p{Lu}/u', implode('', $words)) !== 1
            || CrypticTitle::isCryptic($title)) {
            return null;
        }

        return $title;
    }

    private function isFiller(string $word): bool
    {
        $parts = preg_split('/-/u', mb_strtolower($word), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return in_array(mb_strtolower($word), $this->fillerWords, true)
            || ($parts !== [] && array_diff($parts, $this->fillerWords) === []);
    }

    /** "FALTENROCK" → "Faltenrock"; "XL", "A0" and mixed words stay. */
    private function normaliseCase(string $word): string
    {
        if (mb_strlen($word) > 3 && mb_strtoupper($word) === $word && preg_match('/\p{L}/u', $word) === 1) {
            return Str::ucfirst(mb_strtolower($word));
        }

        return $word;
    }

    /**
     * @return list<string>
     */
    private function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** Duplicates differ only in case and accents ("Lindgård", "LINDGARD"). */
    private function key(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }
}
