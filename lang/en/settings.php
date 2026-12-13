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
            'garnkorb' => 'Garnkorb',
        ],
        'style_hint' => 'Steampunk: brass, paper and wood. Atelier: calm and plain. Garnkorb: soft and cosy, lavender and mint. All come in light and dark.',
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
        // The background texture switch is named after the texture of the chosen design.
        'textures' => [
            'steampunk' => [
                'label' => 'Paper texture in the background',
                'hint' => 'A fine linen texture behind the page. Switch it off if it distracts.',
            ],
            'garnkorb' => [
                'label' => 'Knit texture in the background',
                'hint' => 'Fine stitches behind the page. Switch them off if they distract.',
            ],
        ],
    ],
];
