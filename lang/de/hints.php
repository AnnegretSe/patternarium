<?php

return [
    'title' => 'Nacharbeiten',
    'intro' => 'Muster, die noch aufgeräumt werden sollten. Hinweise blockieren nichts und verschwinden von selbst, sobald die Ursache behoben ist.',
    'empty' => 'Alles aufgeräumt – keine offenen Hinweise.',
    'show_dismissed' => 'Ausgeblendete zeigen',
    'dismiss' => 'Ausblenden',
    'dismiss_hint' => 'Bewusst so lassen; kommt wieder, falls die Ursache neu auftritt',
    'restore' => 'Wieder einblenden',
    'tile' => 'Hat offene Hinweise',
    'rules' => [
        'cryptic_title' => ['title' => 'Nichtssagender Titel', 'help' => 'nur Ziffern oder ein Name wie „scan_001“ oder „download (3)“'],
        'missing_manufacturer' => ['title' => 'Kein Hersteller', 'help' => 'trag ein, von wem das Muster stammt'],
        'missing_cover' => ['title' => 'Kein eigenes Bild', 'help' => 'das automatische Vorschaubild zählt nicht'],
        'guessed_file_properties' => ['title' => 'Datei-Eigenschaften geraten', 'help' => 'prüfe Inhalt, Format und Ebenen der markierten Dateien'],
        'no_category' => ['title' => 'Keine Kategorie', 'help' => 'ordne das Muster mindestens einer Kategorie zu'],
        'no_files' => ['title' => 'Keine Dateien', 'help' => 'das Muster hat noch keine einzige Datei'],
        'possible_duplicate' => ['title' => 'Mögliche Dublette', 'help' => 'gleiche Datei oder sehr ähnlicher Titel beim selben Hersteller'],
    ],
];
