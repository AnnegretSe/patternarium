<?php

namespace App\Livewire;

use App\Http\Controllers\PatternFileController;
use App\Models\PatternFile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

/**
 * Full-page PDF viewer (pdf.js, bundled locally). The PDF comes from the inline route.
 */
class PreviewPatternFile extends Component
{
    public PatternFile $patternFile;

    public function mount(): void
    {
        $disk = Storage::disk(PatternFile::DISK);
        abort_unless(
            $disk->exists($this->patternFile->storage_path) && PatternFileController::isPdf($disk, $this->patternFile),
            404,
        );
    }

    public function render(): View
    {
        return view('livewire.preview-pattern-file', [
            'pattern' => $this->patternFile->pattern,
        ])->title($this->patternFile->original_name);
    }
}
