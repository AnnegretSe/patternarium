<?php

namespace Database\Seeders;

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\Difficulty;
use App\Enums\PaperFormat;
use App\Enums\PatternStatus;
use App\Enums\ThumbnailStatus;
use App\Files\FileProperties;
use App\Files\InboxStore;
use App\Files\PatternFileStore;
use App\Files\PatternImageStore;
use App\Hints\HintChecker;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use App\Support\Login;
use App\Thumbnails\ThumbnailGenerator;
use Database\Seeders\Demo\DemoImages;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\Support\DummyPdf;

/**
 * The demo collection for the README screenshots (release 4.1, ticket 01). Every title,
 * manufacturer and tag is invented, PDFs come from the dummy generator and pictures from
 * DemoImages. Also writes a folder for the import preview to storage/demo-import and the
 * pattern ids by title to storage/demo-patterns.json.
 *
 * Runs only against a separate storage folder (LARAVEL_STORAGE_PATH), never against the
 * real collection: scripts/screenshots.mjs sets that up.
 */
class DemoSeeder extends Seeder
{
    /** Fabrics and colours per cover: [shape, fabric, palette, background]. */
    private const BACKGROUNDS = ['#e6dccb', '#ece3d3', '#dfd3bf', '#e9e1d0', '#e2d6c2', '#efe7d8'];

    public function __construct(
        private readonly PatternFileStore $files,
        private readonly PatternImageStore $images,
        private readonly InboxStore $inbox,
        private readonly ThumbnailGenerator $thumbnails,
        private readonly HintChecker $hints,
    ) {}

    public function run(): void
    {
        $this->guard();

        $patterns = [];
        foreach (array_reverse($this->patterns()) as $index => $spec) {
            $patterns[] = $this->create($spec, $index);
        }
        foreach ($patterns as $pattern) {
            $this->hints->refresh($pattern, withRelated: false);
        }

        $this->fillInbox();
        $this->writeImportFolder(storage_path('demo-import'));
        // Pattern ids by title, so the screenshot script can open detail pages.
        File::put(storage_path('demo-patterns.json'), (string) json_encode(Pattern::query()->pluck('id', 'title'), JSON_UNESCAPED_UNICODE));
    }

    /** Refuses to touch the real collection. */
    private function guard(): void
    {
        $storage = realpath(storage_path()) ?: storage_path();
        $real = realpath(base_path('storage')) ?: base_path('storage');
        $database = (string) config('database.connections.sqlite.database');

        if ($storage === $real || realpath($database) === realpath(database_path('database.sqlite'))) {
            throw new RuntimeException('The demo seeder only runs with LARAVEL_STORAGE_PATH and DB_DATABASE pointing to a demo folder (npm run screenshots).');
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function create(array $spec, int $age): Pattern
    {
        $craft = $spec['craft'];
        $pattern = Pattern::create([
            'craft' => $craft,
            'title' => $spec['title'],
            'manufacturer_id' => isset($spec['manufacturer']) ? Manufacturer::findOrCreateByName($spec['manufacturer'])?->id : null,
            'difficulty' => $spec['difficulty'] ?? null,
            'thumbnail_status' => ThumbnailStatus::Pending,
        ]);
        // Newest first in the library: the first entry of patterns() is the newest.
        $pattern->forceFill(['created_at' => now()->subDays(count($this->patterns()) - $age), 'updated_at' => now()])->save();

        if (isset($spec['facts'])) {
            $pattern->fillFactSheet($spec['facts']);
            $pattern->save();
        }

        foreach ($spec['files'] ?? [] as $file) {
            $this->files->store($pattern, $file['upload'], new FileProperties(
                $file['type'],
                $file['format'] ?? PaperFormat::A4,
                $file['layers'] ?? false,
                $file['guessed'] ?? false,
                $file['language'] ?? null,
            ));
        }

        if (isset($spec['cover'])) {
            $this->images->store($pattern, UploadedFile::fake()->createWithContent('cover.jpg', DemoImages::cover(...$spec['cover'])));
        }
        foreach ($spec['photos'] ?? [] as $name => [$fabric, $palette]) {
            $this->images->store($pattern, UploadedFile::fake()->createWithContent($name, DemoImages::swatch($fabric, $palette)));
        }
        $this->images->assignCoverIfMissing($pattern);

        $pattern->categories()->sync(
            Category::query()->where('craft', $craft)->whereIn('key', $spec['categories'] ?? [])->pluck('id')
        );
        $pattern->tags()->sync(array_map(fn (array $names) => $this->tag(...$names)->id, $spec['tags'] ?? []));

        if (isset($spec['status'])) {
            $pattern->setStatus($spec['status'], Login::manager());
        }
        foreach ($spec['comments'] ?? [] as $body) {
            $pattern->comments()->create(['body' => $body]);
        }

        $this->thumbnails->generate($pattern->fresh());

        return $pattern;
    }

    private function tag(string $de, string $en): Tag
    {
        return Tag::query()->where('name_de', $de)->first() ?? Tag::create(['name_de' => $de, 'name_en' => $en]);
    }

    private function fillInbox(): void
    {
        $this->inbox->store($this->pdf('Weste_Wackeldackel_Anleitung.pdf', 'Weste Wackeldackel', 6));
        $this->inbox->store($this->pdf('Schnittbogen_A0_Mantel.pdf', 'Schnittbogen', 1, DummyPdf::A0_ROLL));
        $this->inbox->store(UploadedFile::fake()->createWithContent('IMG_2048.jpg', DemoImages::swatch('flowers', ['#5b6e4f', '#f0c987', '#e8e2d0'])));
    }

    /**
     * A small knitting collection for the import preview, sorted like a real one into
     * Frauen/Oberteile/…: pattern folders with instructions, chart and cover, and a
     * shop download wrapped in its download folder.
     */
    private function writeImportFolder(string $root): void
    {
        File::deleteDirectory($root);
        $base = "{$root}/Strickmuster";
        $put = function (string $path, string $contents) use ($base) {
            File::ensureDirectoryExists(dirname("{$base}/{$path}"));
            File::put("{$base}/{$path}", $contents);
        };

        $put('Frauen/Oberteile/Pullover Winterschlaf/Winterschlaf_Anleitung_DE.pdf', DummyPdf::make('Pullover Winterschlaf - Anleitung', 8));
        $put('Frauen/Oberteile/Pullover Winterschlaf/Winterschlaf_Instructions_EN.pdf', DummyPdf::make('Hibernation Sweater - Instructions', 8));
        $put('Frauen/Oberteile/Pullover Winterschlaf/Winterschlaf_Chart.pdf', DummyPdf::make('Winterschlaf - Chart', 2));
        $put('Frauen/Oberteile/Pullover Winterschlaf/cover.jpg', DemoImages::cover('sweater', 'knit', ['#3d5a80', '#e0fbfc'], '#e6dccb'));
        $put('Frauen/Accessoires/Mütze Frostbeule/Frostbeule_Strickanleitung.pdf', DummyPdf::make('Mütze Frostbeule', 4));
        $put('Frauen/Accessoires/Mütze Frostbeule/Frostbeule_cover.jpg', DemoImages::cover('beanie', 'knit', ['#6a994e', '#f2e8cf'], '#efe7d8'));
        $put('Frauen/Accessoires/maschenmond_48213/Tuch Kuschelalarm/Tuch_Kuschelalarm_Anleitung.pdf', DummyPdf::make('Tuch Kuschelalarm', 5));
        $put('Frauen/Accessoires/maschenmond_48213/Tuch Kuschelalarm/Kuschelalarm_cover.jpg', DemoImages::cover('shawl', 'knit', ['#8fb9a8', '#8fb9a8'], '#ece3d3'));
    }

    /**
     * @param  array{0: float, 1: float}  $size
     * @param  list<string>  $layers
     */
    private function pdf(string $name, string $title, int $pages = 4, array $size = DummyPdf::A4, array $layers = []): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, DummyPdf::make($title, $pages, $size, layers: $layers));
    }

    /**
     * Instructions plus pattern sheets in A4, A0 and for the projector, as most
     * sewing patterns come.
     *
     * @return list<array<string, mixed>>
     */
    private function sewingFiles(string $title, string $stem): array
    {
        $sizes = ['34', '36', '38', '40', '42', '44'];

        return [
            ['upload' => $this->pdf("{$stem}_Anleitung.pdf", "{$title} - Anleitung", 12), 'type' => ContentType::Instructions, 'language' => 'de'],
            ['upload' => $this->pdf("{$stem}_A4.pdf", "{$title} - Schnittmuster A4", 18, DummyPdf::A4, $sizes), 'type' => ContentType::PatternSheet, 'layers' => true],
            ['upload' => $this->pdf("{$stem}_A0.pdf", "{$title} - Schnittmuster A0", 1, DummyPdf::A0_ROLL, $sizes), 'type' => ContentType::PatternSheet, 'format' => PaperFormat::A0, 'layers' => true],
            ['upload' => $this->pdf("{$stem}_Beamer.pdf", "{$title} - Beamer", 1, DummyPdf::PROJECTOR, $sizes), 'type' => ContentType::PatternSheet, 'format' => PaperFormat::Projector, 'layers' => true],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function yarnFiles(string $title, string $stem, bool $english = true, bool $chart = true): array
    {
        $files = [['upload' => $this->pdf("{$stem}_Anleitung_DE.pdf", "{$title} - Anleitung", 9), 'type' => ContentType::Instructions, 'language' => 'de']];
        if ($english) {
            $files[] = ['upload' => $this->pdf("{$stem}_Instructions_EN.pdf", "{$title} - Instructions", 9), 'type' => ContentType::Instructions, 'language' => 'en'];
        }
        if ($chart) {
            $files[] = ['upload' => $this->pdf("{$stem}_Chart.pdf", "{$title} - Chart", 2), 'type' => ContentType::Chart];
        }

        return $files;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string}>  $motifs  [name, kind, colour]
     * @return list<array<string, mixed>>
     */
    private function motifFiles(string $title, array $motifs): array
    {
        $files = array_map(fn (array $motif) => [
            'upload' => UploadedFile::fake()->createWithContent($motif[0], DemoImages::motif($motif[1], $motif[2])),
            'type' => ContentType::Motif,
        ], $motifs);
        $files[] = ['upload' => $this->pdf('Anleitung.pdf', "{$title} - Anleitung", 3), 'type' => ContentType::Instructions, 'language' => 'de'];

        return $files;
    }

    /**
     * The collection, newest first.
     *
     * @return list<array<string, mixed>>
     */
    private function patterns(): array
    {
        static $patterns = null;
        if ($patterns !== null) {
            return $patterns;
        }
        [$bg1, $bg2, $bg3, $bg4, $bg5, $bg6] = self::BACKGROUNDS;

        $sewing = [
            [
                'title' => 'Bluse Kaffeeklatsch', 'manufacturer' => 'Kupferspule Schnitte',
                'cover' => ['blouse', 'flowers', ['#efe6f0', '#9a5b8f', '#c99bbf'], $bg2],
                'categories' => ['women.tops'], 'tags' => [['Webware', 'Woven'], ['Kragen', 'Collar']],
                'status' => PatternStatus::InProgress, 'difficulty' => Difficulty::Intermediate,
                'facts' => ['sizes' => '34–48', 'fabric_recommendation' => 'Viskose, Baumwollbatist, Musselin', 'fabric_requirement' => '1,60 m bei 140 cm Breite', 'notions' => '7 Knöpfe (12 mm), Einlage'],
                'files' => $this->sewingFiles('Bluse Kaffeeklatsch', 'Kaffeeklatsch'),
            ],
            [
                'title' => 'Kleid Picknickdecke', 'manufacturer' => 'Kupferspule Schnitte',
                'cover' => ['dress', 'flowers', ['#2f4858', '#e8a87c', '#f2d0a9'], $bg2],
                'categories' => ['women.dresses'], 'tags' => [['Webware', 'Woven'], ['Taschen', 'Pockets']],
                'status' => PatternStatus::Done, 'difficulty' => Difficulty::Intermediate,
                'files' => $this->sewingFiles('Kleid Picknickdecke', 'Picknickdecke'),
            ],
            [
                'title' => 'Shirt Montagmorgen', 'manufacturer' => 'Nadel & Nebel',
                'cover' => ['tshirt', 'stripes', ['#f3ede0', '#2f5d62'], $bg1],
                'categories' => ['women.tops', 'men.tops'], 'tags' => [['Jersey', 'Jersey'], ['Anfängerfreundlich', 'Beginner-friendly']],
                'status' => PatternStatus::Done, 'difficulty' => Difficulty::Beginner,
                'files' => $this->sewingFiles('Shirt Montagmorgen', 'Montagmorgen'),
            ],
            [
                'title' => 'Hose Hosentaschenwunder', 'manufacturer' => 'Nadel & Nebel',
                'cover' => ['trousers', 'plain', ['#7a6a55'], $bg3],
                'categories' => ['women.trousers'], 'tags' => [['Webware', 'Woven'], ['Taschen', 'Pockets']],
                'status' => PatternStatus::WantToMake, 'difficulty' => Difficulty::Advanced,
                'files' => $this->sewingFiles('Hose Hosentaschenwunder', 'Hosentaschenwunder'),
            ],
            [
                'title' => 'Jacke wie Hose', 'manufacturer' => 'Zwirnwerk Atelier',
                'cover' => ['coat', 'gingham', ['#3c4f3a', '#a3b18a'], $bg4],
                'categories' => ['women.jackets_coats'], 'tags' => [['Kragen', 'Collar'], ['Futter', 'Lining']],
                'status' => PatternStatus::WantToMake, 'difficulty' => Difficulty::Advanced,
                'files' => $this->sewingFiles('Jacke wie Hose', 'Jacke_wie_Hose'),
            ],
            [
                'title' => "Rock 'n' Rollmops", 'manufacturer' => 'Zwirnwerk Atelier',
                'cover' => ['skirt', 'dots', ['#6d5a8c', '#f2ecf7'], $bg6],
                'categories' => ['women.skirts'], 'tags' => [['Webware', 'Woven']],
                'difficulty' => Difficulty::Beginner,
                'files' => $this->sewingFiles("Rock 'n' Rollmops", 'Rollmops'),
            ],
            [
                'title' => 'Tote Bag of Holding', 'manufacturer' => 'Thimble & Thread Co.',
                'cover' => ['bag', 'gingham', ['#f4efe6', '#7a3e48'], $bg3],
                'categories' => ['bags_home.bags'], 'tags' => [['Geschenkidee', 'Gift idea'], ['Anfängerfreundlich', 'Beginner-friendly']],
                'status' => PatternStatus::Done, 'difficulty' => Difficulty::Beginner,
                'files' => [['upload' => $this->pdf('Bag_of_Holding_Letter.pdf', 'Tote Bag of Holding', 10, DummyPdf::LETTER), 'type' => ContentType::Combined, 'format' => PaperFormat::UsLetter, 'language' => 'en']],
            ],
            [
                'title' => 'Kinderkleid Matschpfütze', 'manufacturer' => 'Fadenlicht',
                'cover' => ['kidsdress', 'dots', ['#f6d6ad', '#c8553d'], $bg1],
                'categories' => ['kids.dresses'], 'tags' => [['Jersey', 'Jersey']],
                'status' => PatternStatus::WantToMake, 'difficulty' => Difficulty::Beginner,
                'files' => $this->sewingFiles('Kinderkleid Matschpfütze', 'Matschpfuetze'),
            ],
            [
                'title' => 'Kissen Nickerchen', 'manufacturer' => 'Fadenlicht',
                'cover' => ['cushion', 'chevron', ['#e9d8a6', '#94531c'], $bg5],
                'categories' => ['bags_home.home_textiles'], 'tags' => [['Geschenkidee', 'Gift idea']],
                'difficulty' => Difficulty::Beginner,
                'files' => [['upload' => $this->pdf('Nickerchen_Kissen.pdf', 'Kissen Nickerchen', 6), 'type' => ContentType::Combined]],
            ],
            [
                // Shows the "to tidy up" hints: cryptic title, no manufacturer, no category, guessed file.
                'title' => 'Scan_0815',
                'files' => [['upload' => $this->pdf('Scan_0815.pdf', 'Mantel', 14), 'type' => ContentType::Combined, 'guessed' => true]],
            ],
        ];

        $knitting = [
            [
                'title' => 'Pullover Sofakartoffel', 'manufacturer' => 'Maschenmond',
                'cover' => ['sweater', 'knit', ['#7b4b6a', '#e9d6c5'], $bg1],
                'categories' => ['women.tops'], 'tags' => [['Raglan', 'Raglan'], ['Nahtlos', 'Seamless']],
                'status' => PatternStatus::InProgress, 'difficulty' => Difficulty::Intermediate,
                'facts' => ['sizes' => 'XS–3XL', 'yarn' => 'Merino Sport, 4-fädig', 'yarn_amount' => '450–900 g', 'needle_size' => '3,5 mm und 4 mm', 'gauge' => '22 M × 30 R = 10 cm'],
                'files' => $this->yarnFiles('Pullover Sofakartoffel', 'Sofakartoffel'),
            ],
            [
                'title' => 'Mütze Ohrenwärmer 3000', 'manufacturer' => 'Maschenmond',
                'cover' => ['beanie', 'knit', ['#b5473a', '#f1e6d0'], $bg5],
                'categories' => ['women.accessories', 'men.accessories'], 'tags' => [['Zopfmuster', 'Cables'], ['Geschenkidee', 'Gift idea']],
                'status' => PatternStatus::Done, 'difficulty' => Difficulty::Beginner,
                'files' => $this->yarnFiles('Mütze Ohrenwärmer 3000', 'Ohrenwaermer', chart: false),
            ],
            [
                'title' => 'Tuch Drama-Queen', 'manufacturer' => 'Wollwerft',
                'cover' => ['shawl', 'knit', ['#5f8575', '#5f8575'], $bg2],
                'categories' => ['women.accessories'], 'tags' => [['Lace', 'Lace']],
                'difficulty' => Difficulty::Intermediate,
                'files' => $this->yarnFiles('Tuch Drama-Queen', 'Drama_Queen'),
            ],
            [
                'title' => 'Socke Einzelgänger', 'manufacturer' => 'Wollwerft',
                'cover' => ['sock', 'knit', ['#8c5a3c', '#d9b38c'], $bg3],
                'categories' => ['women.accessories'], 'tags' => [['Nahtlos', 'Seamless']],
                'status' => PatternStatus::WantToMake, 'difficulty' => Difficulty::Intermediate,
                'files' => $this->yarnFiles('Socke Einzelgänger', 'Einzelgaenger', english: false),
            ],
            [
                'title' => 'Procrasti-Knit Cardigan', 'manufacturer' => 'Northfold Knits',
                'cover' => ['sweater', 'knit', ['#c98b3c', '#c98b3c'], $bg6],
                'categories' => ['women.jackets_coats'], 'tags' => [['Raglan', 'Raglan']],
                'difficulty' => Difficulty::Advanced,
                'files' => $this->yarnFiles('Procrasti-Knit Cardigan', 'Procrastiknit'),
            ],
            [
                'title' => 'Schal Endlosschleife', 'manufacturer' => 'Northfold Knits',
                'cover' => ['scarf', 'knit', ['#2e4a62', '#dfe7ec'], $bg4],
                'categories' => ['men.accessories'], 'tags' => [['Zopfmuster', 'Cables']],
                'status' => PatternStatus::WantToMake, 'difficulty' => Difficulty::Beginner,
                'files' => $this->yarnFiles('Schal Endlosschleife', 'Endlosschleife', english: false, chart: false),
            ],
        ];

        $crochet = [
            [
                'title' => 'Igel Stachelbert', 'manufacturer' => 'Häkelhafen',
                'cover' => ['creature', 'loops', ['#8a6a4f'], $bg4],
                'photos' => ['Stachelbert_fertig.jpg' => ['loops', ['#8a6a4f']], 'Stachelbert_Garn.jpg' => ['stripes', ['#d9c3a5', '#8a6a4f']]],
                'categories' => ['bags_home.toys'], 'tags' => [['Amigurumi', 'Amigurumi'], ['Geschenkidee', 'Gift idea']],
                'status' => PatternStatus::InProgress, 'difficulty' => Difficulty::Intermediate,
                'facts' => ['sizes' => 'ca. 14 cm lang', 'yarn' => 'Baumwolle, Lauflänge 125 m / 50 g', 'yarn_amount' => '50 g Braun, Rest Beige', 'needle_size' => '2,5 mm', 'notions' => "Sicherheitsaugen 8 mm\nFüllwatte\nMaschenmarkierer"],
                'files' => $this->yarnFiles('Igel Stachelbert', 'Stachelbert'),
                'comments' => [
                    'Kopf ist fertig, beim Körper Runde 12 doppelt gehäkelt – nächstes Mal markieren.',
                    'Mit 3 mm Nadel und dickerer Baumwolle wird er etwa 17 cm lang.',
                ],
            ],
            [
                'title' => 'Decke Omas Liebling', 'manufacturer' => 'Häkelhafen',
                'cover' => ['square', 'granny', ['#e9c46a', '#2a9d8f', '#e76f51'], $bg6],
                'categories' => ['bags_home.home_textiles'], 'tags' => [['Granny Squares', 'Granny squares']],
                'status' => PatternStatus::WantToMake, 'difficulty' => Difficulty::Beginner,
                'files' => $this->yarnFiles('Decke Omas Liebling', 'Omas_Liebling'),
            ],
            [
                'title' => 'Netz Gemüsekumpel', 'manufacturer' => 'Garnlaterne',
                'cover' => ['bag', 'loops', ['#d8c99b'], $bg1],
                'categories' => ['bags_home.bags'], 'tags' => [['Geschenkidee', 'Gift idea']],
                'status' => PatternStatus::Done, 'difficulty' => Difficulty::Beginner,
                'files' => $this->yarnFiles('Netz Gemüsekumpel', 'Gemuesekumpel', chart: false),
            ],
            [
                'title' => 'Topflappen Heiße Kartoffel', 'manufacturer' => 'Garnlaterne',
                'cover' => ['hexagon', 'loops', ['#e07a5f'], $bg5],
                'categories' => ['bags_home.home_textiles'], 'tags' => [['Anfängerfreundlich', 'Beginner-friendly']],
                'difficulty' => Difficulty::Beginner,
                'files' => $this->yarnFiles('Topflappen Heiße Kartoffel', 'Heisse_Kartoffel', english: false, chart: false),
            ],
            [
                'title' => 'Beanie Matschbirne', 'manufacturer' => 'Garnlaterne',
                'categories' => ['women.accessories'], 'tags' => [['Geschenkidee', 'Gift idea']],
                'difficulty' => Difficulty::Intermediate,
                // No own picture: the tile shows the rendered first page.
                'files' => $this->yarnFiles('Beanie Matschbirne', 'Matschbirne', chart: false),
            ],
        ];

        $plotting = [
            [
                'title' => 'Laubbläser-Set', 'manufacturer' => 'Schnittpunkt Plott',
                'categories' => ['motifs.plants_flowers'], 'tags' => [['Flex & Flock', 'HTV']],
                'facts' => ['sizes' => '4–12 cm', 'usage_license' => 'Privat und Kleingewerbe bis 50 Stück'],
                'files' => $this->motifFiles('Laubbläser-Set', [['Blatt_Ahorn.svg', 'leaf', '#c0602b'], ['Blatt_Eiche.svg', 'leaf', '#8a5a2b'], ['Blatt_Birke.svg', 'leaf', '#d9a43b']]),
            ],
            [
                'title' => 'Schraube locker', 'manufacturer' => 'Schnittpunkt Plott',
                'categories' => ['motifs.patterns_ornaments'], 'tags' => [['Vinyl & Aufkleber', 'Vinyl & Stickers']],
                'files' => $this->motifFiles('Schraube locker', [['Zahnrad_gross.svg', 'gear', '#7a5230'], ['Zahnrad_klein.svg', 'gear', '#3b5d50']]),
            ],
            [
                'title' => 'Karte „Schon wieder älter“', 'manufacturer' => 'Papierfalter',
                'categories' => ['occasions.birthday'], 'tags' => [['Papier & Karten', 'Paper & Cards']],
                'files' => $this->motifFiles('Karte „Schon wieder älter“', [['Ballon.svg', 'balloon', '#c8553d'], ['Herz.svg', 'heart', '#9a3b5b']]),
            ],
            [
                'title' => 'Sternschnuppe Deluxe', 'manufacturer' => 'Papierfalter',
                'categories' => ['occasions.christmas'], 'tags' => [['Papier & Karten', 'Paper & Cards'], ['Holz', 'Wood']],
                'files' => $this->motifFiles('Sternschnuppe Deluxe', [['Stern.svg', 'star', '#b8892d'], ['Schneeflocke.svg', 'snowflake', '#3d6a8a']]),
            ],
            [
                'title' => 'Sonnenschein auf Rezept', 'manufacturer' => 'Schnittpunkt Plott',
                'categories' => ['motifs.kids'], 'tags' => [['Flex & Flock', 'HTV']],
                'files' => $this->motifFiles('Sonnenschein auf Rezept', [['Sonne.svg', 'sun', '#e0a526']]),
            ],
        ];

        $tag = fn (Craft $craft) => fn (array $spec) => ['craft' => $craft, ...$spec];
        $all = [
            ...array_map($tag(Craft::Sewing), $sewing),
            ...array_map($tag(Craft::Knitting), $knitting),
            ...array_map($tag(Craft::Crochet), $crochet),
            ...array_map($tag(Craft::Plotting), $plotting),
        ];

        // Interleave the libraries so "all libraries" looks mixed, like a real collection.
        usort($all, fn (array $a, array $b) => crc32($a['title']) <=> crc32($b['title']));
        // The untidy scan is the oldest, so it does not lead the library screenshot.
        usort($all, fn (array $a, array $b) => ($a['title'] === 'Scan_0815') <=> ($b['title'] === 'Scan_0815'));

        return $patterns = $all;
    }
}
