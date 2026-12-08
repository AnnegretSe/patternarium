<?php

namespace App\Uploads;

use App\Import\ImportStaging;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Uploads large files in small pieces (SPEC: große Dateien in Chunks): each piece stays
 * below PHP's default post_max_size, a failed piece is simply sent again, and the
 * assembled file becomes a normal Livewire temporary upload. So every form keeps its
 * validation, suggestions and storing unchanged.
 *
 * Pieces collect in storage/app/private/chunked-uploads/{uuid}/ (data + meta.json).
 */
final class ChunkedUploads
{
    public const DIRECTORY = 'chunked-uploads';

    /** Abandoned uploads (tab closed, network gone) are removed after this. */
    private const STALE_AFTER_HOURS = 24;

    public function chunkSize(): int
    {
        return (int) config('patterns.chunk_kb') * 1024;
    }

    /** Opens an upload and returns its id. */
    public function start(string $name, int $size): string
    {
        $this->cleanup();

        $id = (string) Str::uuid();
        $this->disk()->put($this->meta($id), json_encode(['name' => $name, 'size' => $size], JSON_THROW_ON_ERROR));
        $this->disk()->put($this->data($id), '');

        return $id;
    }

    /**
     * Appends one piece at $offset and returns the bytes received so far.
     *
     * @param  resource  $body
     *
     * @throws ConflictHttpException when $offset is not where the upload stands (carries "received")
     */
    public function append(string $id, int $offset, $body): int
    {
        $meta = $this->readMeta($id);
        $path = $this->disk()->path($this->data($id));

        $handle = fopen($path, 'ab');
        try {
            flock($handle, LOCK_EX);
            clearstatcache(true, $path);
            $received = filesize($path);
            if ($offset !== $received) {
                throw new ConflictHttpException((string) $received);
            }

            // Read at most one byte more than allowed to notice an oversized piece.
            $piece = stream_get_contents($body, $this->chunkSize() + 1);
            $length = strlen((string) $piece);
            if ($length === 0 || $length > $this->chunkSize() || $received + $length > $meta['size']) {
                throw ValidationException::withMessages(['chunk' => __('uploads.invalid_chunk')]);
            }

            fwrite($handle, $piece);
            fflush($handle);

            return $received + $length;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Checks that every byte arrived, computes the checksum of the assembled file and
     * moves it into Livewire's temporary upload folder.
     *
     * @return array{path: string, sha256: string} path signed for Livewire's _finishUpload
     */
    public function complete(string $id): array
    {
        $meta = $this->readMeta($id);
        $data = $this->disk()->path($this->data($id));
        clearstatcache(true, $data);
        if (filesize($data) !== $meta['size']) {
            throw ValidationException::withMessages(['upload' => __('uploads.incomplete')]);
        }
        $sha256 = hash_file('sha256', $data);

        $name = LivewireTemporaryFiles::adopt($data, $meta['name'], move: true);
        $this->abort($id);

        return ['path' => TemporaryUploadedFile::signPath($name), 'sha256' => $sha256];
    }

    /**
     * Like complete(), but the file goes into a folder import's staging area under its
     * relative path instead of to Livewire.
     *
     * @return array{sha256: string}
     */
    public function completeIntoStaging(string $id, ImportStaging $staging, string $stagingId, string $relativePath): array
    {
        $meta = $this->readMeta($id);
        if (! $staging->exists($stagingId)) {
            throw new NotFoundHttpException;
        }
        $relativePath = ImportStaging::cleanPath($relativePath);
        $data = $this->disk()->path($this->data($id));
        clearstatcache(true, $data);
        if (filesize($data) !== $meta['size']) {
            throw ValidationException::withMessages(['upload' => __('uploads.incomplete')]);
        }
        $sha256 = hash_file('sha256', $data);

        $staging->accept($stagingId, $relativePath, $data);
        $this->abort($id);

        return ['sha256' => $sha256];
    }

    public function abort(string $id): void
    {
        $this->disk()->deleteDirectory(self::DIRECTORY.'/'.$id);
    }

    /** Removes uploads nobody has touched for a day. */
    public function cleanup(): void
    {
        $limit = now()->subHours(self::STALE_AFTER_HOURS)->getTimestamp();

        foreach ($this->disk()->directories(self::DIRECTORY) as $directory) {
            $meta = $directory.'/meta.json';
            $data = $directory.'/data';
            $touched = max(
                $this->disk()->exists($meta) ? $this->disk()->lastModified($meta) : 0,
                $this->disk()->exists($data) ? $this->disk()->lastModified($data) : 0,
            );
            if ($touched < $limit) {
                $this->disk()->deleteDirectory($directory);
            }
        }
    }

    /**
     * @return array{name: string, size: int}
     */
    private function readMeta(string $id): array
    {
        if (! Str::isUuid($id) || ! $this->disk()->exists($this->meta($id))) {
            throw new NotFoundHttpException;
        }

        return json_decode($this->disk()->get($this->meta($id)), true, flags: JSON_THROW_ON_ERROR);
    }

    private function meta(string $id): string
    {
        return self::DIRECTORY."/{$id}/meta.json";
    }

    private function data(string $id): string
    {
        return self::DIRECTORY."/{$id}/data";
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
