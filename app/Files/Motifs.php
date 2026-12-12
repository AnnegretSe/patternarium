<?php

namespace App\Files;

use App\Enums\ContentType;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Thumbnails\MotifRenderer;
use Illuminate\Support\Collection;

/**
 * Release 3: files of one name with different extensions ("stern.svg", "stern.png") are
 * one motif in several formats (GLOSSARY: Motif). Used by the motif grid, the motif
 * previews and the tile image (its first motif).
 */
final class Motifs
{
    /**
     * The pattern's motifs in display order: by name (natural, case-insensitive), formats
     * by extension.
     *
     * @return list<array{name: string, files: list<PatternFile>, preview: ?PatternFile}>
     */
    public static function of(Pattern $pattern): array
    {
        if (! $pattern->craft->hasMotifs()) {
            return [];
        }

        return self::group(
            $pattern->files()->get()
                ->filter(fn (PatternFile $file) => $file->content_type === ContentType::Motif)
                ->sortBy('original_name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
        );
    }

    /**
     * @param  Collection<int, PatternFile>  $files  motif files, sorted by name
     * @return list<array{name: string, files: list<PatternFile>, preview: ?PatternFile}>
     */
    public static function group(Collection $files): array
    {
        $motifs = [];
        foreach ($files as $file) {
            $name = pathinfo($file->original_name, PATHINFO_FILENAME);
            $motifs[mb_strtolower($name)] ??= ['name' => $name, 'files' => []];
            $motifs[mb_strtolower($name)]['files'][] = $file;
        }

        return array_values(array_map(function (array $motif) {
            usort($motif['files'], fn (PatternFile $a, PatternFile $b) => strcmp($a->formatLabel(), $b->formatLabel()));

            return $motif + ['preview' => self::previewSource($motif['files'])];
        }, $motifs));
    }

    /**
     * The format a motif's preview is made from: PNG first (the designer's own rendering,
     * no vector parsing needed), else SVG; null for other formats.
     *
     * @param  list<PatternFile>  $files
     */
    public static function previewSource(array $files): ?PatternFile
    {
        $byFormat = collect($files)
            ->filter(fn (PatternFile $file) => MotifRenderer::supports($file->original_name))
            ->keyBy(fn (PatternFile $file) => $file->formatLabel());

        return $byFormat['PNG'] ?? $byFormat['SVG'] ?? null;
    }
}
