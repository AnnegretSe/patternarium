<?php

namespace App\Uploads;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Puts a file from elsewhere (an assembled chunked upload, an inbox file) into Livewire's
 * temporary upload folder, so forms treat it exactly like a file the browser uploaded.
 */
final class LivewireTemporaryFiles
{
    /**
     * @param  bool  $move  move the source (it is ours to give away); otherwise link or copy it
     * @return string the temporary filename (Livewire style, original name embedded)
     */
    public static function adopt(string $sourcePath, string $originalName, bool $move): string
    {
        $name = Str::random(30).str('-meta'.base64_encode($originalName).'-')->replace('/', '_').'.bin';
        $disk = Storage::disk(FileUploadConfiguration::disk());
        $disk->makeDirectory(FileUploadConfiguration::path());
        $target = $disk->path(FileUploadConfiguration::path($name));

        if ($move) {
            rename($sourcePath, $target);
        } elseif (! @link($sourcePath, $target)) {
            // A hard link costs no space for large files; across file systems, copy.
            copy($sourcePath, $target);
        }

        return $name;
    }

    public static function file(string $name): TemporaryUploadedFile
    {
        return TemporaryUploadedFile::createFromLivewire($name);
    }
}
