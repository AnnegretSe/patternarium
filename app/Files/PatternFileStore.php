<?php

namespace App\Files;

use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Copies an uploaded file into the pattern's private folder
 * (storage/app/patterns/{pattern_id}/files/) and records it.
 */
final class PatternFileStore
{
    public function store(Pattern $pattern, UploadedFile $upload, FileProperties $properties): PatternFile
    {
        $disk = Storage::disk(PatternFile::DISK);
        $originalName = $upload->getClientOriginalName();
        $directory = "{$pattern->id}/files";
        $filename = SafeFilenames::unique($disk, $directory, $originalName);

        $disk->putFileAs($directory, $upload, $filename);

        return $pattern->files()->create([
            'storage_path' => "{$directory}/{$filename}",
            'original_name' => $originalName,
            'content_type' => $properties->contentType,
            'paper_format' => $properties->paperFormat,
            'has_layers' => $properties->hasLayers,
            'size_bytes' => $upload->getSize(),
            'checksum_sha256' => hash_file('sha256', $upload->getRealPath()),
            'guessed' => $properties->guessed,
            'language' => $properties->language,
        ]);
    }

    public function delete(PatternFile $file): void
    {
        Storage::disk(PatternFile::DISK)->delete($file->storage_path);
        $file->delete();
    }
}
