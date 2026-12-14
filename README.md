# Patternarium

**English** · [Deutsch](README.de.md)

A self-hosted web app for a private collection of sewing, knitting and crochet patterns and plotter files, in the spirit of Jellyfin: a grid of pattern tiles, a sidebar with categories, a detail page with every file of a pattern, and a PDF viewer in the browser.

Patternarium runs on your own computer or NAS. Your patterns are licensed to you, so their files never leave your machine. The app makes no external requests at runtime: no CDN, no web fonts from elsewhere, no tracking, no telemetry.

> **Status:** releases 1–4 are done (sewing, knitting, crochet, plotting); machine embroidery is planned next. Run it with Docker Compose (recommended) or install it by hand.

## Screenshots

![The library: pattern tiles with categories and tags](docs/screenshots/en/library-grid.png)

| Detail page | Folder import |
| --- | --- |
| ![Detail page of a crochet pattern with fact sheet, status and files](docs/screenshots/en/pattern-detail.png) | ![Preview of a folder import before anything is created](docs/screenshots/en/import-preview.png) |

Three designs, each in light and dark mode:

<table>
<tr><th>Steampunk</th><th>Atelier</th><th>Garnkorb</th></tr>
<tr><td><img src="docs/screenshots/en/theme-steampunk-light.png" alt="Steampunk light"></td><td><img src="docs/screenshots/en/theme-atelier-light.png" alt="Atelier light"></td><td><img src="docs/screenshots/en/theme-garnkorb-light.png" alt="Garnkorb light"></td></tr>
<tr><td><img src="docs/screenshots/en/theme-steampunk-dark.png" alt="Steampunk dark"></td><td><img src="docs/screenshots/en/theme-atelier-dark.png" alt="Atelier dark"></td><td><img src="docs/screenshots/en/theme-garnkorb-dark.png" alt="Garnkorb dark"></td></tr>
</table>

All names in the screenshots are made up.

## Features

### Your collection

- **Four libraries:** Sewing, Knitting, Crochet and Plotting (cutting files for Cricut and similar machines), each with its own category tree. A switch in the header picks one library or shows all of them.
- **Patterns with many files:** instructions, pattern sheets, combined PDFs, knitting and crochet charts and plotter motifs; sewing files in A4, A0, US Letter or projector format, with or without layers; an optional language per file (DE, EN …). Properties are suggested from the file names (German and English keywords) and, where a name says nothing, from the PDF itself (page size, layers named like sizes); they can always be changed.
- **Plotting:** a bundle of motifs is one pattern; SVG and PNG files with the same name form one motif. The detail page shows the motifs as a grid of previews (SVGs are cleaned before rendering, so no script ever runs).
- **Tile images:** your own cover photo, otherwise the product photo found in the instructions PDF, otherwise the rendered first page; in plotting a mockup image or the first motif.
- **Status, difficulty and fact sheet:** “want to make”, “in progress” or “done” (each person has their own), a difficulty from one to three spools, and a fact sheet with sizes, fabric or yarn, amounts, needle size, gauge, notions and usage licence, depending on the library.
- **Categories:** nested, bilingual (German/English), several per pattern. A predefined structure (Women, Men, Kids, Bags & Home; for plotting Occasions and Motifs) is created on first start; add your own, rename, move or delete empty ones in the settings.
- **Tags** for anything else (collar shape, fabric type, plotter material …), shared across libraries, with suggestions while typing. **Manufacturers** with autocomplete, also shared. Duplicates such as “Nadelwerk” and “nadelwerk patterns” can be merged in the settings.
- **Comments** on each pattern, with their author.

### Finding things

- **Library view:** tiles in three sizes or a compact list with status and difficulty; arrow keys move through the grid, Enter opens, Space or Ctrl+click selects. Selected patterns get a category, a tag, a manufacturer, a status or a difficulty in one go.
- **Search and filters:** press `/` to search title, manufacturer, tags and the fact sheet (case-insensitive, umlauts included; in plotting also the motif names). Filter by category, tag, manufacturer, status and difficulty; for sewing by paper format and layers, for plotting by SVG or PNG. Active filters show as removable chips, and every filtered view has its own URL.
- **Detail page:** cover, fact sheet, status switch, tags added and removed right there, files grouped by content with download and PDF viewer (pdf.js, bundled), comments and image gallery.

### Getting patterns in

- **Create** a pattern by hand: drop in files and images; the form suggests file properties and, from the text of the instructions PDF, a few titles to choose from.
- **Folder import:** upload a whole folder (drag & drop or choose). Folders become categories (existing ones are reused, also Damen → Frauen), pattern folders and single PDFs become patterns with suggested file properties, images and cover. Shop downloads are understood: download and wrapper folders (`shop_12345/`) are recognised, shop supplements such as product safety sheets are skipped, titles are cleaned of article numbers and language words, and between knitting and crochet the library is suggested per pattern. A preview shows everything before “Take over” and can be corrected: switch a folder between pattern and category, edit titles, manufacturers (also for many rows at once) and file properties, leave rows out or send them to the inbox. Duplicates and unsupported files are skipped.
- **Inbox** for loose files that belong to no pattern yet, with a warning when the same file already exists. Select files to make a new pattern or add them to an existing one; deleting a pattern or file can put its files back into the inbox.
- **To tidy up** (Nacharbeiten): patterns with a meaningless title, no manufacturer, no own image, guessed file properties, no category, no files or a possible duplicate get a pin on their tile and are listed together. Hints never block anything, disappear once fixed and can be dismissed.

### People, looks and your data

- **Optional login** for a household, off by default. Switched on under **Settings → People**, everyone signs in Jellyfin-style by clicking their name; the collection is shared, status and settings are per person.
- **Three designs** (Steampunk, Atelier, Garnkorb), each in light and dark mode or following the system; keyboard-friendly, WCAG AA contrast (checked by tests), short animations that respect reduced motion, a background texture that can be switched off.
- **User interface languages:** German (default) and English, switchable in the settings.
- **Export and import** of the whole collection as one ZIP file (for moving or as a backup), and an optional **automatic backup**, daily or weekly.

How to use the app is explained in the [user guide](docs/user-guide.md), also inside the app behind the question mark in the header.

The full specification is in [docs/SPEC.en.md](docs/SPEC.en.md) (the German [docs/SPEC.md](docs/SPEC.md) is authoritative).

## Running with Docker Compose

The easiest way, on a PC or a NAS with Docker. One image holds everything (PHP, Imagick, Ghostscript, the built assets); Compose starts the web app, the queue worker that creates the tile images and runs exports and imports, and the scheduler for the automatic backup.

```bash
git clone https://github.com/AnnegretSe/patternarium.git
cd patternarium
docker compose up -d --build
```

Then open `http://<ip-of-the-machine>:8080`. The first start creates the database (with the predefined categories) and an application key. The login is off at first, so anyone who can reach the address can use the app: run it only in a network you trust, or switch the login on under **Settings → People**.

Settings go into a `.env` file next to `compose.yaml` (or the environment):

| Variable | Default | Meaning |
| --- | --- | --- |
| `PATTERNARIUM_PORT` | `8080` | Port on the host |
| `APP_URL` | `http://localhost:8080` | Address you open the app at |
| `APP_LOCALE` | `de` | Default language of the user interface (`de` or `en`); everyone can choose their own in the settings |

**Data** lives in two Docker volumes; nothing else in the containers matters:

| Volume | Inside the container | Content |
| --- | --- | --- |
| `patterns` | `/var/www/html/storage/app` | uploaded files and images, tile images, inbox, imports waiting for “Take over”, exports, automatic backups (`backups/`) |
| `database` | `/data` | `database.sqlite` and `app.key` |

**Automatic backup:** the `scheduler` service runs `php artisan schedule:work` (no cron needed) and takes the backups set up in **Settings → Data** (see “Your data”). They land in `storage/app/backups`, i.e. in the `patterns` volume. To keep them on another disk, uncomment the line `- /mnt/other-disk/patternarium-backups:/var/www/html/storage/app/backups` in the services `app` and `scheduler` in `compose.yaml` and point it at a folder there that the container user (uid 33) may write to.

**Update:** `git pull`, then `docker compose up -d --build`. Migrations run on start; the volumes stay.

**Copying the volumes:** besides the export in the settings, you can stop the app briefly so the database is consistent and copy both volumes, for example:

```bash
docker compose stop
docker run --rm -v patternarium_patterns:/from/patterns -v patternarium_database:/from/database \
    -v "$PWD":/backup debian:bookworm-slim tar czf /backup/patternarium-backup.tar.gz -C /from .
docker compose start
```

(The volume names start with the Compose project name, usually the folder name; `docker volume ls` shows them.) To restore, unpack the archive into the empty volumes the same way before the first start.

**Useful commands:**

- `docker compose logs -f`: logs
- `docker compose exec app php artisan patterns:thumbnails`: rebuild all tile images
- `docker compose exec app php artisan patterns:hints`: check all patterns for hints again
- `docker compose exec app php artisan user:reset-password <name>`: a new password for a person, e.g. when the managing person forgot theirs

## Manual installation

### Requirements

- PHP 8.4 or newer with the extensions `pdo_sqlite`, `mbstring`, `xml`, `intl`, `fileinfo`, `zip` and `imagick`
- [Ghostscript](https://www.ghostscript.com/) (renders PDF pages for tile images)
- [Composer](https://getcomposer.org/)
- Node.js 20.19+ or 22.12+ with npm (only to build the frontend assets)

On Debian 13 or Ubuntu, for example:

```bash
sudo apt install php-cli php-sqlite3 php-mbstring php-xml php-intl php-imagick php-zip php-curl \
    unzip ghostscript composer nodejs npm
```

### Installation

```bash
git clone https://github.com/AnnegretSe/patternarium.git
cd patternarium

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate        # also creates the predefined categories

npm ci
npm run build              # copies pdf.js into public/ and builds CSS and JS
```

### Running

Patternarium needs two processes: the web server, and a queue worker that creates the tile images and runs exports and imports in the background.

```bash
# Web server, with the raised upload limits from docker/php/uploads.ini
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan serve --host=127.0.0.1 --port=8000

# In a second terminal: queue worker
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan queue:work --timeout=300 --memory=1024

# Only for the automatic backup (Settings → Data), in a third terminal: the scheduler
php artisan schedule:work
```

Then open http://127.0.0.1:8000.

- **Access from another machine** (e.g. the app runs in a VM): use `--host=0.0.0.0` and open `http://<ip-of-the-machine>:8000`. Without the login anyone in the network can use the app, so only do this in a network you trust, or switch the login on.
- **After updating the code:** run `php artisan migrate` and `npm run build`, and restart the queue worker (`php artisan queue:restart`).
- **Rebuild all tile images:** `php artisan patterns:thumbnails`.
- **Read the title suggestions of all patterns again:** `php artisan patterns:title-suggestions` (e.g. once after updating from release 1).
- **Check all patterns for hints again:** `php artisan patterns:hints` (e.g. after adding a rule).
- **Forgotten password:** `php artisan user:reset-password <name>`.

`php artisan serve` is fine for a single household; for permanent use, prefer Docker Compose.

## Configuration

Settings live in `.env`:

| Variable | Default | Meaning |
| --- | --- | --- |
| `APP_LOCALE` | `de` | Default language of the user interface (`de` or `en`); everyone can choose their own in the settings |
| `PATTERNS_MAX_FILE_KB` | `262144` (256 MB) | Largest file that can be uploaded |
| `PATTERNS_CHUNK_KB` | `4096` (4 MB) | Size of one upload piece; large files are uploaded in pieces |
| `PATTERNS_MAX_COLLECTION_KB` | `104857600` (100 GB) | Largest collection export that can be imported in the browser; bigger ones via `php artisan collection:import` |
| `GHOSTSCRIPT_BINARY` | `gs` | Path to Ghostscript, if it is not on the `PATH` |

Files are uploaded in 4 MB pieces, so PHP's default upload limits are enough. [docker/php/uploads.ini](docker/php/uploads.ini) (loaded by the commands above via `PHP_INI_SCAN_DIR`) raises them anyway as a safety margin.

The keywords of the file name rules (content, format, layers, language, shop supplements, download folders …) are in [config/import.php](config/import.php).

## Your data

Everything Patternarium knows lives in two places:

- `database/database.sqlite`: patterns, categories, tags, manufacturers, file properties, comments, hints, people and their settings
- `storage/app/`: the files
  - `patterns/`: the uploaded files and images, one folder per pattern
  - `inbox/`: loose files in the inbox
  - `staging/`: folder imports waiting for “Take over” (removed after a day if abandoned)
  - `private/exports/`: the newest export from the settings (kept for 24 hours)
  - `backups/`: automatic backups, if switched on (see below)

Back up both together (with Docker: the two volumes, see above). Uploaded files are copies; your original folders stay untouched. Files are never stored in the public web folder and are only served through the app.

### Moving to another installation (export and import)

The easiest way to move your collection, e.g. from a test system into the real Docker installation, or to take a backup by hand:

1. Old installation: **Settings → Data → Export collection**. The export runs in the background (a queue worker must be running); then download the ZIP. It holds the database, all files and images, the inbox and an info file. The download stays available for 24 hours.
2. New installation (must be empty: no patterns, no inbox files, no own categories, tags or manufacturers): **Settings → Data → Import**, upload the ZIP and confirm. An export of an older version is migrated automatically.
3. Afterwards the people and passwords of the export apply; with the login on, everyone signs in again.

With the login on, only the managing person sees the Data section. For very large collections or straight into Docker volumes, use the command line:

```bash
php artisan collection:export [path]            # ZIP file or folder; default storage/app/private/exports/
php artisan collection:import path/to/export.zip # asks first; --force skips the question
# Docker: docker compose exec app php artisan collection:export /var/www/html/storage/app/private/exports
```

### Automatic backup

**Settings → Data → Automatic backup** (managing person only): off (default), daily or weekly, keeping the last N backups (default 2). A backup is an ordinary export ZIP (it can be imported like one) in `storage/app/backups/`, named after its time, e.g. `patternarium-backup-2026-12-14-030000.zip`; the Data page lists them for download. The oldest ones beyond N are deleted only after a new backup has succeeded; a failed backup leaves the existing ones alone.

The backups need the scheduler: `php artisan schedule:work` (with Docker the `scheduler` service does this). It checks every hour whether the newest backup is a day or a week old, so a computer that is off at night catches up as soon as it runs again. A backup waits while an export or import is running, and the other way round. `php artisan collection:backup` takes one right away.

A backup on the same disk does not protect against a disk failure: copy `storage/app/backups/` somewhere else as well (with Docker you can put it on its own volume, see above). Each backup is as large as the whole collection.

### Manual copy

The manual way still works as an alternative: stop the app and copy `database/database.sqlite` (with Docker: `/data/database.sqlite`) together with `storage/app/patterns/` and `storage/app/inbox/`.

## Development

```bash
composer run dev     # web server, queue worker and Vite with hot reload
php artisan test     # test suite (Pest)
./vendor/bin/pint    # code style
```

- Never commit real patterns, not even as test data. Tests generate dummy PDFs (`tests/Support/DummyPdf.php`).
- All user interface texts live in `lang/de` and `lang/en`.
- Colours, fonts and spacing come from theme tokens (see the design section of the specification). Fonts are bundled via @fontsource.
- Domain vocabulary: [GLOSSARY.md](GLOSSARY.md). Work is planned as tickets in `.scratch/<release>/issues/`.
- Changes reach `main` only through a pull request. GitHub Actions (`.github/workflows/tests.yml`) runs Pint, the tests and the frontend build on every pull request; it must be green before merging.

### Screenshots

`npm run screenshots` builds a demo collection with made-up patterns in `storage/demo` (its own database and storage folder; the real collection is never touched), starts the app on port 8124 and photographs it with Playwright into `docs/screenshots/en` and `docs/screenshots/de`.

- Before the first run: `npx playwright install chromium`. Before every run: `npm run build`. `pngquant`, if installed, makes the images smaller.
- `npm run screenshots -- --keep` leaves the demo app running to look around.
- The demo data come from `database/seeders/DemoSeeder.php`.

## Built with

Laravel, Livewire, Alpine.js, Tailwind CSS, SQLite, pdf.js, Imagick, Ghostscript and smalot/pdfparser; Pest and Playwright for tests and screenshots.

## License

[MIT](LICENSE). Patternarium is a hobby project, provided as is, without warranty. It comes without any patterns: bring your own.
