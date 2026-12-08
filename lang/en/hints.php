<?php

return [
    'title' => 'To tidy up',
    'intro' => 'Patterns that should still be tidied up. Hints never block anything and go away by themselves once the cause is fixed.',
    'empty' => 'All tidy – no open hints.',
    'show_dismissed' => 'Show dismissed',
    'dismiss' => 'Dismiss',
    'dismiss_hint' => 'Leave it like this; comes back if the cause appears again',
    'restore' => 'Show again',
    'tile' => 'Has open hints',
    'rules' => [
        'cryptic_title' => ['title' => 'Meaningless title', 'help' => 'digits only or a name like “scan_001” or “download (3)”'],
        'missing_manufacturer' => ['title' => 'No manufacturer', 'help' => 'add who published the pattern'],
        'missing_cover' => ['title' => 'No own image', 'help' => 'the generated thumbnail does not count'],
        'guessed_file_properties' => ['title' => 'File properties guessed', 'help' => 'check content, format and layers of the marked files'],
        'no_category' => ['title' => 'No category', 'help' => 'put the pattern into at least one category'],
        'no_files' => ['title' => 'No files', 'help' => 'the pattern has no file yet'],
        'possible_duplicate' => ['title' => 'Possible duplicate', 'help' => 'same file or a very similar title by the same manufacturer'],
    ],
];
