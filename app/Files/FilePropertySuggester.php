<?php

namespace App\Files;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use Closure;

/**
 * Suggests content type, paper format and layers for the files of one pattern
 * from their names (docs/SPEC.md, "Dateinamen-Regeln"). The files are judged
 * together: whether there is a single file or a recognised instructions file
 * changes the suggestion for the others.
 *
 * Where a name says nothing about format or layers, the PDF itself may (PdfInspector,
 * passed in as $inspect): its page size gives the format, layers named like sizes give
 * "has layers". The name always wins. A large format read from the PDF (A0, projector)
 * makes an unnamed file a pattern sheet, like the same word in its name.
 *
 * Plotting (release 3) knows motifs and instructions only: a file with a motif extension
 * (SVG, PNG) is a motif, sure by its extension; other files go by the keywords and are
 * otherwise guessed to be instructions.
 */
final class FilePropertySuggester
{
    /**
     * @param  array<string, mixed>  $keywords  config('import.keywords')
     * @param  list<string>  $titleStopwords  config('import.title_stopwords')
     * @param  list<string>  $motifExtensions  config('import.motif_extensions')
     */
    public function __construct(
        private readonly array $keywords,
        private readonly array $titleStopwords = [],
        private readonly array $motifExtensions = ['svg', 'png'],
        private readonly ?LanguageSuggester $languages = null,
    ) {}

    /** Whether the file is a motif by its extension; only plotting has motifs. */
    public function isMotif(string $filename, Craft $craft): bool
    {
        return $craft->hasMotifs()
            && in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), $this->motifExtensions, true);
    }

    /**
     * @param  list<string>  $filenames  original names, in upload order
     * @param  list<ContentType>  $existing  content of files the pattern already has
     * @param  ?Closure(int): ?PdfFacts  $inspect  what the PDF at this index says; only asked
     *                                             when its name lacks a format or layers keyword
     * @return list<FileProperties> one entry per filename, same order
     */
    public function suggest(array $filenames, Craft $craft, array $existing = [], ?Closure $inspect = null): array
    {
        $matches = array_map(fn (string $name) => $this->isMotif($name, $craft)
            ? ['content' => ContentType::Motif, 'format' => null, 'layers' => false]
            : $this->match($name, $craft), $filenames);
        if ($inspect !== null && $craft->hasPaperFormats()) {
            foreach ($matches as $index => $match) {
                if ($match['format'] !== null && $match['layers']) {
                    continue;
                }
                $facts = $inspect($index);
                $matches[$index]['pdf_format'] = $facts?->paperFormat;
                $matches[$index]['layers'] = $match['layers'] || ($facts?->hasSizeLayers ?? false);
            }
        }

        $hasInstructions = in_array(
            ContentType::Instructions,
            [...array_column($matches, 'content'), ...$existing],
            true,
        );
        $isOnlyFile = count($filenames) + count($existing) === 1;

        return array_map(function (array $match, string $filename) use ($craft, $hasInstructions, $isOnlyFile) {
            $pdfFormat = $match['pdf_format'] ?? null;
            $format = $match['format'] ?? $pdfFormat ?? PaperFormat::A4;
            // Only a large format from the PDF decides the content: small pages are
            // just as likely instructions.
            $formatForContent = $match['format'] ?? ($pdfFormat?->isLargeFormat() ? $pdfFormat : null);
            $content = $match['content'] ?? $this->fallbackContent($craft, $formatForContent, $hasInstructions, $isOnlyFile);
            $guessed = $match['content'] === null
                && ! ($match['format'] !== null && $hasInstructions);

            return new FileProperties($content, $format, $match['layers'], $guessed, $this->languages?->suggest($filename));
        }, $matches, $filenames);
    }

    /**
     * Whether the name contains any keyword (content, format or layers) for this library.
     * In plotting a motif file counts as well: a folder of motifs is a bundle.
     */
    public function hasKeyword(string $filename, Craft $craft): bool
    {
        if ($this->isMotif($filename, $craft)) {
            return true;
        }
        $match = $this->match($filename, $craft);

        return $match['content'] !== null || $match['format'] !== null || $match['layers'];
    }

    /**
     * @return array{content: ?ContentType, format: ?PaperFormat, layers: bool}
     */
    private function match(string $filename, Craft $craft): array
    {
        $words = $this->words($filename);

        $contentHits = [];
        foreach ($this->contentKeywords($craft) as $type => $keywords) {
            if ($this->hits($words, $keywords)) {
                $contentHits[] = ContentType::from($type);
            }
        }

        $format = null;
        $layers = false;
        if ($craft->hasPaperFormats()) {
            foreach ($this->keywords['paper_format'] as $value => $keywords) {
                if ($this->hits($words, $keywords)) {
                    $format = PaperFormat::from($value);
                    break;
                }
            }
            $layers = $this->hits($words, $this->keywords['layers']);
        }

        return ['content' => $this->resolveContent($contentHits), 'format' => $format, 'layers' => $layers];
    }

    /**
     * @param  list<ContentType>  $hits
     */
    private function resolveContent(array $hits): ?ContentType
    {
        if ($hits === []) {
            return null;
        }
        if (in_array(ContentType::Instructions, $hits, true) && in_array(ContentType::PatternSheet, $hits, true)) {
            return ContentType::Combined;
        }
        // Instructions win over a chart or motif mentioned in the same name.
        if (in_array(ContentType::Instructions, $hits, true)) {
            return ContentType::Instructions;
        }

        return $hits[0];
    }

    private function fallbackContent(Craft $craft, ?PaperFormat $format, bool $hasInstructions, bool $isOnlyFile): ContentType
    {
        if (! $craft->hasPaperFormats()) {
            return ContentType::Instructions;
        }
        if ($format !== null && ($format->isLargeFormat() || $hasInstructions)) {
            return ContentType::PatternSheet;
        }

        return $isOnlyFile ? ContentType::Combined : ContentType::PatternSheet;
    }

    /**
     * @return array<string, list<string>>
     */
    private function contentKeywords(Craft $craft): array
    {
        $keywords = $this->keywords['content_type'];
        foreach ($this->keywords['craft_content_type'][$craft->value] ?? [] as $type => $extra) {
            $keywords[$type] = [...$keywords[$type] ?? [], ...$extra];
        }
        // Only what the library offers: no pattern sheets in plotting.
        $available = array_map(fn (ContentType $type) => $type->value, ContentType::availableFor($craft));

        return array_intersect_key($keywords, array_flip($available));
    }

    /**
     * A title from the filenames: the words every file shares (a package like
     * "A0-Wilma Oberstoff.pdf", "Wilma Naehanleitung.pdf" gives "Wilma"); without a
     * shared word, the words of the instructions file or the first file. Keywords (also
     * those of several words), the title stopwords, numbers and single letters are left
     * out. Empty when nothing is left.
     *
     * @param  list<string>  $filenames
     */
    public function suggestTitle(array $filenames): string
    {
        if ($filenames === []) {
            return '';
        }

        $stopwords = array_map($this->normalise(...), $this->titleStopwords);
        $phrases = [];
        $keywords = $this->keywords; // array_walk_recursive takes a reference
        array_walk_recursive($keywords, function (string $keyword) use (&$stopwords, &$phrases) {
            $words = $this->keywordWords($keyword);
            if (count($words) > 1) {
                $phrases[] = $words;
            } else {
                $stopwords[] = $words[0] ?? '';
            }
        });

        $titleWords = function (string $filename) use ($stopwords, $phrases): array {
            $words = preg_split('/[^\p{L}\p{N}]+/u', pathinfo($filename, PATHINFO_FILENAME), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $normalised = array_map($this->normalise(...), $words);
            foreach ($phrases as $phrase) {
                foreach ($this->phrasePositions($normalised, $phrase) as $start) {
                    array_splice($normalised, $start, count($phrase), array_fill(0, count($phrase), ''));
                }
            }

            return array_values(array_filter($words, fn (string $word, int $i) => $normalised[$i] !== ''
                && mb_strlen($word) > 1
                && ! ctype_digit($word)
                && ! in_array($normalised[$i], $stopwords, true), ARRAY_FILTER_USE_BOTH));
        };
        $lists = array_map($titleWords, $filenames);

        $words = [];
        if (count($lists) > 1) {
            $others = array_map(fn (array $list) => array_map($this->normalise(...), $list), array_slice($lists, 1));
            $words = array_filter($lists[0], function (string $word) use ($others) {
                foreach ($others as $other) {
                    if (! in_array($this->normalise($word), $other, true)) {
                        return false;
                    }
                }

                return true;
            });
        }
        if ($words === []) {
            $instructions = array_map($this->normalise(...), $this->keywords['content_type']['instructions'] ?? []);
            $preferred = 0;
            foreach ($filenames as $index => $filename) {
                if ($this->hits($this->words($filename), $instructions)) {
                    $preferred = $index;
                    break;
                }
            }
            $words = $lists[$preferred];
        }

        $title = implode(' ', array_unique($words));

        return mb_strtoupper(mb_substr($title, 0, 1)).mb_substr($title, 1);
    }

    /**
     * Whether any keyword occurs in the words; a keyword of several words only as these
     * words one after the other.
     *
     * @param  list<string>  $words  normalised
     * @param  list<string>  $keywords
     */
    private function hits(array $words, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if ($this->phrasePositions($words, $this->keywordWords($keyword)) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Where the phrase starts in the words.
     *
     * @param  list<string>  $words  normalised
     * @param  list<string>  $phrase  normalised, not empty
     * @return list<int>
     */
    private function phrasePositions(array $words, array $phrase): array
    {
        $length = count($phrase);
        $positions = [];
        for ($i = 0; $length > 0 && $i + $length <= count($words); $i++) {
            if (array_slice($words, $i, $length) === $phrase) {
                $positions[] = $i;
            }
        }

        return $positions;
    }

    /**
     * @return list<string> the normalised words of a keyword ("copy shop" → copy, shop)
     */
    private function keywordWords(string $keyword): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', $this->normalise($keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * @return list<string>
     */
    private function words(string $filename): array
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);

        return preg_split('/[^\p{L}\p{N}]+/u', $this->normalise($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function normalise(string $text): string
    {
        return strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    }
}
