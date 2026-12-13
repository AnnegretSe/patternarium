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
            // Release 3. A file with a motif extension (see "motif_extensions") is a motif
            // anyway; these words decide for the others, e.g. a PDF to print and cut.
            'plotting' => [
                'instructions' => ['plotteranleitung', 'plotanleitung', 'bastelanleitung', 'anwendung', 'howto', 'how to'],
                'motif' => ['motiv', 'motive', 'motif', 'motifs', 'plotterdatei', 'plotterdateien', 'plotdatei', 'schneidedatei', 'cut file', 'cutfile', 'print then cut', 'print and cut'],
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

        // Release 3, plotting: a PNG is a motif unless its name contains one of these
        // words; then it is an image (cover candidate), e.g. "stern_mockup.png". JPG and
        // WebP are always images. The choice can be switched in the preview and the form.
        'image' => ['mockup', 'mock up', 'preview', 'vorschau', 'cover', 'titel', 'title', 'beispiel', 'example', 'foto', 'photo', 'produktbild'],

    ],

    // Words the title suggestion leaves out besides all keywords above, numbers and
    // single letters: generic words, the crafts and shop labels. The import title
    // (release 4, App\Import\ImportTitle) leaves out the same words and the language
    // words (languages, below), but keeps numbers and single letters.
    'title_stopwords' => [
        'schnittmuster', 'pattern',
        'nähen', 'stricken', 'häkeln', 'plotten', 'sewing', 'knitting', 'crochet', 'plotting',
        'svg', 'png', 'dxf',
        'ebook', 'freebook',
        // Release 4: version and compression labels of shop downloads ("-min", "last-version").
        'min', 'final', 'last version', 'v2',
    ],

    // Title suggestions read from the instructions PDF (release 2, ticket 01). Filler
    // words are left out of every suggestion; a suggestion made only of them is dropped.
    // A word joined by hyphens counts as filler when all its parts are ("Video-Anleitung").
    'title_filler_words' => [
        'schnittmuster', 'nähanleitung', 'anleitung', 'nähbeschreibung', 'ebook', 'e-book', 'freebook', 'pdf',
        'pattern', 'sewing', 'knitting', 'crochet', 'instructions', 'tutorial', 'guide', 'booklet', 'full',
        'mit', 'with', 'video', 'inklusive', 'including', 'variante', 'varianten', 'variants', 'nählevel', 'level',
        'größe', 'größen', 'size', 'sizes', 'anfänger', 'fortgeschritten', 'profi', 'beginner', 'intermediate', 'advanced',
        'damen', 'herren', 'kinder', 'baby', 'women', 'womens', 'men', 'mens', 'kids', 'neu', 'new', 'alle', 'all',
    ],

    // A metadata title containing one of these is the name of a program or template,
    // not of the pattern (e.g. "PowerPoint-Präsentation", "Microsoft Word - Dokument1").
    'title_metadata_rejects' => [
        'powerpoint', 'präsentation', 'presentation', 'microsoft', 'word', 'excel', 'indesign', 'illustrator',
        'acrobat', 'adobe', 'canva', 'corel', 'unbenannt', 'untitled', 'dokument', 'document', 'seiten', 'layout',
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

    // Folder import: pattern files with these extensions are taken over, per library;
    // anything else (zip, dxf …) is listed as skipped. Extend when the app can show more
    // formats. Upload and inbox take any file anyway. A PNG outside plotting is an image.
    'supported_extensions' => [
        'sewing' => ['pdf'],
        'knitting' => ['pdf'],
        'crochet' => ['pdf'],
        'plotting' => ['pdf', 'svg', 'png'],
    ],

    // Release 3, plotting: files with these extensions are motifs (content type "motif").
    // Files of one name with several of them ("stern.svg", "stern.png") are one motif.
    'motif_extensions' => ['svg', 'png'],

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

    // Release 4: sheets shops add to a download (EU product safety "GPSR", terms,
    // cancellation policy). The folder import skips a file with one of these words in its
    // name (whole word; several words must follow each other), switchable per file in the
    // preview. Invoices are deliberately not listed: some keep them as proof of purchase.
    'shop_supplements' => [
        'gpsr',
        'produktsicherheit',
        'product safety',
        'produktinformation',
        'product information',
        'widerrufsbelehrung',
        'agb',
        'terms and conditions',
    ],

    // Release 4: a folder named like a shop download (a word, an underscore and an order
    // number of at least four digits, e.g. "wollshop_12345"). In knitting and crochet such
    // a folder is one pattern; in every library it is merged into its only subfolder (a
    // wrapper folder) and never gives the title when a better name exists.
    'download_folder_pattern' => '/^\p{L}[\p{L}\p{N}.\-]*_\d{4,}$/u',

    // Release 4: language of a file (language code => words in the filename). Words match
    // like the keywords above (whole words, case and umlauts folded); a short code written
    // in upper case here (DE, EN) matches only in upper case in the name, because "de" and
    // "en" are ordinary words in many languages. A name with words of two languages gets
    // no suggestion. Extend freely; the codes are what the form offers.
    'languages' => [
        'de' => ['deutsch', 'german', 'DE'],
        'en' => ['english', 'englisch', 'EN'],
        'fi' => ['suomeksi', 'suomi', 'finnish', 'finnisch', 'FI'],
        'fr' => ['français', 'francais', 'french', 'französisch', 'FR'],
        'nl' => ['nederlands', 'dutch', 'niederländisch', 'NL'],
    ],

    // Release 4: between knitting and crochet the folder import suggests the library per
    // pattern from parts of words in the pattern's folder and file names (umlauts folded,
    // so "häkel" also finds "Haekel"). Without a match, or with matches for both, the
    // library chosen before the import applies. Sewing and plotting are never detected.
    'craft_keywords' => [
        'knitting' => ['strick', 'knit', 'socke', 'sock'],
        'crochet' => ['häkel', 'haekel', 'crochet', 'amigurumi'],
    ],

];
