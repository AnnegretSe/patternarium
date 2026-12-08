<?php

namespace App\Files;

use App\Models\InboxFile;
use App\Models\PatternFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Puts loose files into the inbox and takes them out again. */
final class InboxStore
{
    public function store(UploadedFile $upload): InboxFile
    {
        $disk = Storage::disk(InboxFile::DISK);
        $originalName = $upload->getClientOriginalName();
        $filename = SafeFilenames::unique($disk, '', $originalName);

        $disk->putFileAs('', $upload, $filename);

        return InboxFile::create([
            'storage_path' => $filename,
            'original_name' => $originalName,
            'size_bytes' => $upload->getSize(),
            'checksum_sha256' => hash_file('sha256', $upload->getRealPath()),
        ]);
    }

    /**
     * Moves a file of a pattern into the inbox (delete with "Dateien in den Eingang legen").
     * Removes the pattern file record; the caller deletes the rest of the pattern.
     */
    public function takeFromPattern(PatternFile $file): InboxFile
    {
        $patterns = Storage::disk(PatternFile::DISK);
        $inbox = Storage::disk(InboxFile::DISK);
        $filename = SafeFilenames::unique($inbox, '', $file->original_name);

        $inbox->writeStream($filename, $patterns->readStream($file->storage_path));
        $inboxFile = InboxFile::create([
            'storage_path' => $filename,
            'original_name' => $file->original_name,
            'size_bytes' => $file->size_bytes,
            'checksum_sha256' => $file->checksum_sha256,
        ]);
        $patterns->delete($file->storage_path);
        $file->delete();

        return $inboxFile;
    }

    public function delete(InboxFile $file): void
    {
        Storage::disk(InboxFile::DISK)->delete($file->storage_path);
        $file->delete();
    }
}
