<?php

return [
    'title' => 'Settings',
    'collection' => [
        'title' => 'Collection',
        'categories_hint' => 'Add your own categories, rename, move and delete empty ones.',
        'merge_hint' => 'Turn duplicates such as “Nadelwerk” and “nadelwerk patterns” into one entry.',
    ],
    'appearance' => [
        'title' => 'Appearance',
        'style' => 'Design',
        'styles' => [
            'steampunk' => 'Steampunk',
            'atelier' => 'Atelier',
        ],
        'style_hint' => 'Steampunk: brass, paper and wood. Atelier: calm and plain. Both come in light and dark.',
        'theme' => 'Colour mode',
        'themes' => [
            'system' => 'Follow system',
            'light' => 'Light',
            'dark' => 'Dark',
        ],
        'hint' => 'Applies to this browser.',
        'language' => 'Language',
        // Each language under its own name, so it can be found in any interface language.
        'languages' => ['de' => 'Deutsch', 'en' => 'English'],
        'texture' => 'Paper texture in the background',
        'texture_hint' => 'A fine linen texture behind the page. Switch it off if it distracts.',
    ],
];
