<?php

namespace App\Files;

use App\Enums\ContentType;
use App\Hints\Rules\CrypticTitle;
use App\Jobs\ReadTitleSuggestions;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The title suggestions of a pattern (release 2, ticket 01): which file they come from,
 * reading them once in the background and storing them with that file, and how a chosen
 * suggestion goes into a title. The reading itself is TitleSuggester.
 */
final class TitleSuggestions
{
    /** Instructions first, else combined; pattern sheets and charts never. */
    private const SOURCE_ORDER = [ContentType::Instructions, ContentType::Combined];

    public function __construct(private readonly TitleSuggester $suggester) {}

    public function sourceFor(Pattern $pattern): ?PatternFile
    {
        $pdfs = $pattern->files()->orderBy('id')->get()->filter(fn (PatternFile $file) => $file->isPdf());
        foreach (self::SOURCE_ORDER as $type) {
            $match = $pdfs->first(fn (PatternFile $file) => $file->content_type === $type);
            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /** Queues the reading of the source file, unless it has been read already. */
    public function queue(Pattern $pattern): void
    {
        $source = $this->sourceFor($pattern);
        if ($source !== null && $source->title_suggestions === null) {
            ReadTitleSuggestions::dispatch($source)->afterCommit();
        }
    }

    /** Forgets what was read from the source file and reads it again. */
    public function refresh(Pattern $pattern): bool
    {
        $source = $this->sourceFor($pattern);
        if ($source === null) {
            return false;
        }
        $source->forceFill(['title_suggestions' => null])->save();
        $this->queue($pattern);

        return true;
    }

    public function read(PatternFile $file): void
    {
        $disk = Storage::disk(PatternFile::DISK);
        $suggestions = $disk->exists($file->storage_path)
            ? $this->suggester->suggest($disk->path($file->storage_path), $file->original_name)
            : [];

        $file->forceFill(['title_suggestions' => $suggestions])->save();
    }

    /**
     * @return list<string>
     */
    public function forPattern(Pattern $pattern): array
    {
        return array_values($this->sourceFor($pattern)?->title_suggestions ?? []);
    }

    /**
     * Suggestions worth showing next to a title: none when the title already is one.
     *
     * @param  list<string>  $suggestions
     * @return list<string>
     */
    public static function offered(array $suggestions, string $title): array
    {
        $key = fn (string $text) => mb_strtolower(Str::ascii(trim($text)));
        foreach ($suggestions as $suggestion) {
            if ($key($suggestion) === $key($title)) {
                return [];
            }
        }

        return $suggestions;
    }

    /**
     * The title after choosing a suggestion: an empty or cryptic title is replaced,
     * otherwise the suggestion is appended, so "type + name" comes about in two clicks.
     */
    public static function apply(string $title, string $suggestion): string
    {
        $title = trim($title);
        if ($title === '' || CrypticTitle::isCryptic($title)) {
            return $suggestion;
        }

        return $title.' '.$suggestion;
    }
}
