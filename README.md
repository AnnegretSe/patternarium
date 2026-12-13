# Patternarium

**English** · [Deutsch](README.de.md)

A self-hosted web app for a private collection of sewing, knitting and crochet patterns, in the spirit of Jellyfin: a grid of pattern tiles, a sidebar with categories, a detail page with every file of a pattern, and a PDF viewer in the browser.

Patternarium runs on your own computer or NAS. Your patterns are licensed to you, so their files never leave your machine. The app makes no external requests at runtime: no CDN, no web fonts from elsewhere, no tracking, no telemetry.

> **Status:** work in progress (release 1). Run it with Docker Compose (recommended) or install it by hand.

## Features

- **Three libraries:** Sewing, Knitting and Crochet, each with its own category tree. A switch in the header picks one library or shows all of them.
- **Patterns with many files:** instructions, pattern sheets, combined PDFs and charts, in A4, A0, US Letter or projector format, with or without layers. Properties are suggested from the file names (German and English keywords) and, where a name says nothing, from the PDF itself (page size, layers named like sizes); they can always be changed.
- **Tile images:** your own cover photo, otherwise the product photo found in the instructions PDF, otherwise the rendered first page.
- **Library view:** tiles in three sizes or a compact list; arrow keys move through the grid, Enter opens, Space or Ctrl+click selects. Selected patterns get a category, a tag or a manufacturer in one go.
- **Detail page:** files grouped by content, download, PDF viewer (pdf.js, bundled), image gallery; tags are added and removed right there.
- **Manufacturers** with autocomplete, shared across libraries.
- **Categories:** nested, bilingual (German/English), several per pattern. A predefined structure (Women, Men, Kids, Bags & Home) is created on first start; add your own, rename, move or delete empty ones in the settings.
- **Tags** for anything else (collar shape, fabric type …), shared across libraries, with suggestions while typing; the grid can be filtered by tag and category.
- **Search and filters:** press `/` to search title, manufacturer and tags (case-insensitive, umlauts included); filter by manufacturer and, for sewing, by paper format and layers. Active filters show as removable chips, and every filtered view has its own URL.
- **Comments** on each pattern.
- **Folder import**: upload a whole folder (drag & drop or choose); folders become categories (existing ones are reused, also Damen → Frauen), pattern folders and single PDFs become patterns with suggested file properties, images and cover. A preview shows everything before “Take over” and can be corrected: switch a folder between pattern and category, edit titles, manufacturers (also for many rows at once) and file properties, leave rows out or send them to the inbox. Hints mark rows; duplicates and unsupported files are skipped.
- **Inbox** for loose files that belong to no pattern yet, with a warning when the same file already exists (uploads in the pattern form warn too). Select files to make a new pattern (title and file properties suggested from the names) or add them to an existing one; deleting a pattern or file can put its files back into the inbox.
- **To tidy up** (Nacharbeiten): patterns with a meaningless title, no manufacturer, no own image, guessed file properties, no category, no files or a possible duplicate (same file, or a very similar title by the same manufacturer) get a pin on their tile and are listed together. Hints never block anything, disappear once fixed and can be dismissed.
- **Light and dark mode**, keyboard-friendly, WCAG AA contrast (checked by tests), short animations that respect reduced motion, a subtle paper texture that can be switched off.
- **User interface languages:** German (default) and English, switchable in the settings.

The full specification is in [docs/SPEC.en.md](docs/SPEC.en.md) (the German [docs/SPEC.md](docs/SPEC.md) is authoritative).

## Running with Docker Compose

The easiest way, on a PC or a NAS with Docker. One image holds everything (PHP, Imagick, Ghostscript, the built assets); Compose starts the web app, the queue worker that creates the tile images, and the scheduler for the automatic backup.

```bash
git clone https://github.com/AnnegretSe/patternarium.git
cd patternarium
docker compose up -d --build
```

Then open `http://<ip-of-the-machine>:8080`. The first start creates the database (with the predefined categories) and an application key. There is no login yet, so only run it in a network you trust.

Settings go into a `.env` file next to `compose.yaml` (or the environment):

| Variable | Default | Meaning |
| --- | --- | --- |
| `PATTERNARIUM_PORT` | `8080` | Port on the host |
| `APP_URL` | `http://localhost:8080` | Address you open the app at |
| `APP_LOCALE` | `de` | Default language of the user interface (`de` or `en`); each browser can choose its own in the settings |

**Data** lives in two Docker volumes, nothing else in the containers matters:

| Volume | Inside the container | Content |
| --- | --- | --- |
| `patterns` | `/var/www/html/storage/app` | uploaded files and images, tile images, inbox, imports waiting for “Take over”, automatic backups (`backups/`) |
| `database` | `/data` | `database.sqlite` and `app.key` |

**Automatic backup:** the `scheduler` service runs `php artisan schedule:work` (no cron needed) and takes the backups set up in **Settings → Data** (see “Your data”). They land in `storage/app/backups`, i.e. in the `patterns` volume. To keep them on another disk, uncomment the line `- /mnt/other-disk/patternarium-backups:/var/www/html/storage/app/backups` in the services `app` and `scheduler` in `compose.yaml` and point it at a folder there that the container user (uid 33) may write to.

**Update:** `git pull`, then `docker compose up -d --build`. Migrations run on start; the volumes stay.

**Backup:** stop the app briefly so the database is consistent, then copy both volumes, for example:

```bash
docker compose stop
docker run --rm -v patternarium_patterns:/from/patterns -v patternarium_database:/from/database \
    -v "$PWD":/backup debian:bookworm-slim tar czf /backup/patternarium-backup.tar.gz -C /from .
docker compose start
```

(The volume names start with the Compose project name, usually the folder name; `docker volume ls` shows them.) To restore, unpack the archive into the empty volumes the same way before the first start.

**Useful commands:** `docker compose logs -f` (logs), `docker compose exec app php artisan patterns:thumbnails` (rebuild all tile images), `docker compose exec app php artisan patterns:hints` (check all patterns for hints again).

## Manual installation

### Requirements

- PHP 8.4 or newer with the extensions `pdo_sqlite`, `mbstring`, `xml`, `intl`, `fileinfo` and `imagick`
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

Patternarium needs two processes: the web server and a queue worker that creates the tile images in the background.

```bash
# Web server, with the raised upload limits from docker/php/uploads.ini
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan serve --host=127.0.0.1 --port=8000

# In a second terminal: queue worker for tile images
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan queue:work --timeout=300 --memory=1024

# Only for the automatic backup (Settings → Data), in a third terminal: the scheduler
php artisan schedule:work
```

Then open http://127.0.0.1:8000.

- **Access from another machine** (e.g. the app runs in a VM): use `--host=0.0.0.0` and open `http://<ip-of-the-machine>:8000`. There is no login yet, so only do this in a network you trust.
- **After updating the code:** run `php artisan migrate` and `npm run build`, and restart the queue worker (`php artisan queue:restart`).
- **Rebuild all tile images:** `php artisan patterns:thumbnails`.
- **Read the title suggestions of all patterns again:** `php artisan patterns:title-suggestions` (e.g. once after updating to release 2).
- **Check all patterns for hints again:** `php artisan patterns:hints` (e.g. after adding a rule).

`php artisan serve` is fine for a single user at home; for permanent use, prefer Docker Compose.

## Configuration

Settings live in `.env`:

| Variable | Default | Meaning |
| --- | --- | --- |
| `APP_LOCALE` | `de` | Default language of the user interface (`de` or `en`); each browser can choose its own in the settings |
| `PATTERNS_MAX_FILE_KB` | `262144` (256 MB) | Largest file that can be uploaded |
| `PATTERNS_CHUNK_KB` | `4096` (4 MB) | Size of one upload piece; large files are uploaded in pieces |
| `GHOSTSCRIPT_BINARY` | `gs` | Path to Ghostscript, if it is not on the `PATH` |

Files are uploaded in 4 MB pieces, so PHP's default upload limits are enough. [docker/php/uploads.ini](docker/php/uploads.ini) (loaded by the commands above via `PHP_INI_SCAN_DIR`) raises them anyway as a safety margin.

The keywords that the file name rules look for are in [config/import.php](config/import.php).

## Your data

Everything Patternarium knows lives in two places:

- `database/database.sqlite`: patterns, categories, manufacturers and file properties
- `storage/app/patterns/`: the uploaded files and images, one folder per pattern
- `storage/app/inbox/`: loose files in the inbox
- `storage/app/staging/`: folder imports waiting for “Take over” (removed after a day if abandoned)
- `storage/app/backups/`: automatic backups, if switched on (see below)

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
- Domain vocabulary: [GLOSSARY.md](GLOSSARY.md). Work is planned as tickets in `.scratch/release-1/issues/`.
- Changes reach `main` only through a pull request. GitHub Actions (`.github/workflows/tests.yml`) runs Pint, the tests and the frontend build on every pull request; it must be green before merging.

## Built with

Laravel, Livewire, Alpine.js, Tailwind CSS, SQLite, pdf.js, Imagick, Ghostscript and smalot/pdfparser.

## License

[MIT](LICENSE). Patternarium is a hobby project, provided as is, without warranty. It comes without any patterns: bring your own.
