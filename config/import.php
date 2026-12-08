<?php

/*
 * Filename rules (docs/SPEC.md, section "Dateinamen-Regeln").
 *
 * Keywords match whole words of a filename: words are split at anything that is
 * not a letter or digit (spaces, _ - . and so on). Case does not matter, and
 * umlauts are normalised on both sides (ä → ae, ö → oe, ü → ue, ß → ss).
 * A keyword of several words ("copy shop") matches when these words follow each
 * other in the name ("Wilma_Copy-Shop.pdf"), never when they are apart.
 *
 * "schnittmuster" and "pattern" are deliberately missing: they name the whole
 * pattern, and shops use them for combined files too (schnittmuster-1234.pdf).
 */
return [

    'keywords' => [

        'content_type' => [
            'instructions' => ['anleitung', 'nähanleitung', 'nähbeschreibung', 'instructions', 'tutorial', 'guide', 'manual', 'booklet'],
            'pattern_sheet' => ['schnitt', 'schnittbogen', 'schnittteile', 'pieces', 'sheets'],
        ],

        // Additional content keywords per library (craft value).
        'craft_content_type' => [
            'knitting' => [
                'instructions' => ['strickanleitung', 'häkelanleitung'],
                'chart' => ['strickschrift', 'häkelschrift', 'chart', 'diagramm'],
            ],
            'crochet' => [
                'instructions' => ['strickanleitung', 'häkelanleitung'],
                'chart' => ['strickschrift', 'häkelschrift', 'chart', 'diagramm'],
            ],
        ],

        // Only used for libraries with paper formats (sewing). The first format that
        // matches wins, so the specific ones come before the generic "print"/"druck":
        // "A0 print.pdf" is A0.
        'paper_format' => [
            'projector' => ['beamer', 'projektor', 'projector', 'projection'],
            'a0' => ['a0', 'copyshop', 'copy shop', 'plotter', 'large format', 'wide format'],
            'us_letter' => ['letter'],
            'a4' => ['a4', 'druck', 'print'],
        ],

        'layers' => ['ebenen', 'layer', 'layers'],

        // An image whose name contains one of these words is preferred as cover;
        // otherwise the first image becomes the cover.
        'cover' => ['cover', 'titel', 'title'],

    ],

    // Words the title suggestion leaves out besides all keywords above, numbers and
    // single letters: generic words, the crafts and shop labels.
    'title_stopwords' => [
        'schnittmuster', 'pattern',
        'nähen', 'stricken', 'häkeln', 'sewing', 'knitting', 'crochet',
        'ebook', 'freebook',
    ],

    // Reading the PDF itself where the filename says nothing about format or layers
    // (sewing only). The name always wins; the result stays changeable.
    'pdf' => [
        // Larger files are not opened (the parser reads the whole file into memory).
        'max_mb' => 60,
        // "Has layers" when at least this many layers are named like sizes.
        'min_size_layers' => 2,
        // Layer names that are sizes besides plain numbers (34, 104, 98/104, 34-36).
        'letter_sizes' => ['xxs', 'xs', 's', 'm', 'l', 'xl', 'xxl', 'xxxl', '3xl', '4xl', '5xl', '6xl'],
        // Words in front of a size that are ignored: "Gr. 38", "Größe 38", "Size 10".
        'size_prefixes' => ['gr', 'größe', 'groesse', 'size', 'taille', 't'],
    ],

    // Files with these extensions are images of a pattern, not pattern files.
    'image_extensions' => ['jpg', 'jpeg', 'png', 'webp'],

    // Folder import: pattern files with these extensions are taken over; anything else
    // (zip, svg, dxf …) is listed as skipped. Extend when the app can show more formats.
    'supported_extensions' => ['pdf'],

    // Folder import: these files are left out silently (lower case).
    'ignored_files' => ['.ds_store', 'thumbs.db', 'desktop.ini'],

    // Folder import: a folder with the key's name reuses the category named like the
    // value, in German or English (both lower case; compared with umlauts and case
    // folded and apostrophes removed, so "Women's" is "womens").
    'category_synonyms' => [
        'damen' => 'frauen',
        'ladies' => 'frauen',
        'womens' => 'frauen',
        'woman' => 'frauen',
        'herren' => 'männer',
        'mens' => 'männer',
        'man' => 'männer',
        'children' => 'kinder',
        'childrens' => 'kinder',
        'child' => 'kinder',
        'babies' => 'baby',
        'pants' => 'hosen',
        'jackets' => 'jacken & mäntel',
        'coats' => 'jacken & mäntel',
        'jacken' => 'jacken & mäntel',
        'mäntel' => 'jacken & mäntel',
    ],

];
