<?php

namespace App\Livewire;

use App\Models\InboxFile;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PreviewInboxFile extends Component
{
    public InboxFile $inboxFile;

    public function mount(): void
    {
        abort_unless($this->inboxFile->isPdf(), 404);
    }

    public function render(): View
    {
        return view('livewire.preview-inbox-file')->title($this->inboxFile->original_name);
    }
}
