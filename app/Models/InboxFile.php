<?php

namespace App\Models;

use App\Files\PdfCheck;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A loose file waiting in the inbox (storage/app/inbox/) until it is assigned to a pattern.
 */
#[Fillable(['storage_path', 'original_name', 'size_bytes', 'checksum_sha256'])]
class InboxFile extends Model
{
    public const DISK = 'inbox';

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function isPdf(): bool
    {
        return PdfCheck::isPdf(Storage::disk(self::DISK), $this->storage_path, $this->original_name);
    }
}
