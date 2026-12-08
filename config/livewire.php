<?php

/*
 * Only the keys we change. Livewire merges top-level keys only, so a changed
 * key repeats all of its defaults.
 */
return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // Pattern files can be large (A0, projector). Any type is allowed.
        'rules' => ['required', 'file', 'max:'.(int) env('PATTERNS_MAX_FILE_KB', 256 * 1024)],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 30,
        'cleanup' => true,
    ],

    'navigate' => [
        'show_progress_bar' => true,
        // Theme token instead of Livewire's default blue.
        'progress_bar_color' => 'var(--theme-copper)',
    ],

];
