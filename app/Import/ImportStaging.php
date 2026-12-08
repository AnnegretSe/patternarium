<?php

namespace App\Import;

use App\Files\PdfFacts;
use App\Files\PdfInspector;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The waiting area of a folder import (SPEC: Hochladen): the uploaded files with their
 * relative paths under storage/app/staging/{id}/files/. Only "Übernehmen" copies them
 * into the app's storage; "Abbrechen" deletes the area.
 */
final class ImportStaging
{
    public const DISK = 'staging';

    /** Abandoned imports are removed after this. */
    private const STALE_AFTER_HOURS = 24;

    /** @var array<string, array<string, ?array>> staging id => path => facts, loaded per request */
    private array $pdfFacts = [];

    public function start(): string
    {
        $this->cleanup();

        $id = (string) Str::uuid();
        $this->disk()->put("{$id}/started", (string) now()->getTimestamp());
        $this->disk()->makeDirectory("{$id}/files");

        return $id;
    }

    public function exists(string $id): bool
    {
        return Str::isUuid($id) && $this->disk()->exists("{$id}/started");
    }

    /**
     * Moves an uploaded file into the area under its relative path.
     *
     * @throws ValidationException when the path leaves the area
     */
    public function accept(string $id, string $relativePath, string $sourcePath): void
    {
        if (! $this->exists($id)) {
            throw new NotFoundHttpException;
        }
        $path = self::cleanPath($relativePath);
        $target = $this->disk()->path("{$id}/files/{$path}");

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        rename($sourcePath, $target);
    }

    /**
     * @return list<string> relative paths of all files in the area
     */
    public function files(string $id): array
    {
        $prefix = "{$id}/files/";

        return array_map(fn (string $path) => substr($path, strlen($prefix)), $this->disk()->allFiles("{$id}/files"));
    }

    public function path(string $id, string $relativePath): string
    {
        return $this->disk()->path("{$id}/files/".self::cleanPath($relativePath));
    }

    /**
     * SHA-256 of these files, remembered in the area so re-planning after a switch in the
     * preview does not read large files again.
     *
     * @param  list<string>  $relativePaths
     * @return array<string, string> relative path => checksum
     */
    public function checksums(string $id, array $relativePaths): array
    {
        $cacheFile = "{$id}/checksums.json";
        $known = $this->disk()->exists($cacheFile) ? json_decode((string) $this->disk()->get($cacheFile), true) : [];
        $known = is_array($known) ? $known : [];

        $result = [];
        $changed = false;
        foreach ($relativePaths as $path) {
            if (! isset($known[$path])) {
                $known[$path] = hash_file('sha256', $this->path($id, $path));
                $changed = true;
            }
            $result[$path] = $known[$path];
        }
        if ($changed) {
            $this->disk()->put($cacheFile, json_encode($known));
        }

        return $result;
    }

    /**
     * What the PDF at this path says (PdfInspector), remembered in the area like the
     * checksums, so re-planning does not open the file again.
     */
    public function pdfFacts(string $id, string $relativePath, PdfInspector $inspector): ?PdfFacts
    {
        $cacheFile = "{$id}/pdf-facts.json";
        $this->pdfFacts[$id] ??= $this->disk()->exists($cacheFile) ? (json_decode((string) $this->disk()->get($cacheFile), true) ?: []) : [];

        if (! array_key_exists($relativePath, $this->pdfFacts[$id])) {
            $this->pdfFacts[$id][$relativePath] = $inspector->inspect($this->path($id, $relativePath))?->toArray();
            $this->disk()->put($cacheFile, json_encode($this->pdfFacts[$id]));
        }
        $facts = $this->pdfFacts[$id][$relativePath];

        return is_array($facts) ? PdfFacts::fromArray($facts) : null;
    }

    public function delete(string $id): void
    {
        if (Str::isUuid($id)) {
            $this->disk()->deleteDirectory($id);
        }
    }

    public function cleanup(): void
    {
        $limit = now()->subHours(self::STALE_AFTER_HOURS)->getTimestamp();
        foreach ($this->disk()->directories() as $id) {
            $started = "{$id}/started";
            if (! $this->disk()->exists($started) || $this->disk()->lastModified($started) < $limit) {
                $this->disk()->deleteDirectory($id);
            }
        }
    }

    /** "Root/Damen/x.pdf"; refuses empty, absolute and ".." paths. */
    public static function cleanPath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $segments = explode('/', $path);
        $bad = str_starts_with($path, '/') || $segments === []
            || array_filter($segments, fn (string $s) => $s === '' || $s === '.' || $s === '..' || str_contains($s, "\0")) !== [];
        if ($bad) {
            throw ValidationException::withMessages(['path' => __('import.invalid_path')]);
        }

        return $path;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
