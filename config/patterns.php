<?php

return [

    /*
     * Largest single file accepted when adding files to a pattern, in kilobytes.
     * PHP's upload_max_filesize / post_max_size must allow at least this much
     * (see docker/php/uploads.ini). Chunked uploads for bigger files: ticket 15.
     */
    'max_file_kb' => (int) env('PATTERNS_MAX_FILE_KB', 256 * 1024),

    /* Ghostscript binary, used to render the first page of a PDF as tile image. */
    // Size of one upload piece. Stays below PHP's default post_max_size (8 MB).
    'chunk_kb' => (int) env('PATTERNS_CHUNK_KB', 4 * 1024),

    // Largest collection export (ZIP) accepted for an import through the browser. Bigger
    // collections go through `php artisan collection:import`.
    'max_collection_kb' => (int) env('PATTERNS_MAX_COLLECTION_KB', 100 * 1024 * 1024),

    'ghostscript' => env('GHOSTSCRIPT_BINARY', 'gs'),

];
