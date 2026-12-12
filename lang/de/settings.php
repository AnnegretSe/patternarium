<?php

return [
    'title' => 'Einstellungen',
    'collection' => [
        'title' => 'Sammlung',
        'categories_hint' => 'Eigene Kategorien anlegen, umbenennen, verschieben und leere löschen.',
        'merge_hint' => 'Doppelte Einträge wie „Nadelwerk“ und „nadelwerk Schnittmuster“ zu einem machen.',
    ],
    'appearance' => [
        'title' => 'Darstellung',
        'style' => 'Design',
        'styles' => [
            'steampunk' => 'Steampunk',
            'atelier' => 'Atelier',
        ],
        'style_hint' => 'Steampunk: Messing, Papier und Holz. Atelier: ruhig und schlicht. Beide gibt es hell und dunkel.',
        'theme' => 'Farbmodus',
        'themes' => [
            'system' => 'Wie das System',
            'light' => 'Hell',
            'dark' => 'Dunkel',
        ],
        'hint' => 'Gilt für diesen Browser.',
        'language' => 'Sprache',
        // Each language under its own name, so it can be found in any interface language.
        'languages' => ['de' => 'Deutsch', 'en' => 'English'],
        'texture' => 'Papierstruktur im Hintergrund',
        'texture_hint' => 'Eine feine Leinenstruktur hinter der Seite. Ausschalten, wenn sie stört.',
    ],
];
