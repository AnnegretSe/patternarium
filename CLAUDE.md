# Schnittmuster-Verwaltung

Self-hosted web app for managing a private collection of sewing, knitting and crochet patterns (inspired by Jellyfin).
Full specification: docs/SPEC.md (German, authoritative; English translation in docs/SPEC.en.md). Read it before any larger task.
Domain vocabulary: GLOSSARY.md.

## Stack
- PHP 8.4+, Laravel, SQLite
  - Blade + Livewire (Alpine.js only for small UI details), T ailwind (built locally)
- pdf.js bundled locally, Imagick + Ghostscript for thumbnails
- Laravel Queue (database driver), Docker Compose for deployment
- Tests: Pest

## Hard rules
- No external requests at runtime: no CDN, no external fonts, no tracking, no telemetry.
- Never commit real patterns. Test data only via the dummy PDF generator.
- Code, database, comments and commit messages in English.
- All UI strings via language files (lang/de, lang/en); no hard-coded strings in views.
- Uploaded files live in storage/app/patterns/{pattern_id}/, never in the public folder; served only through controllers.
- Filename keywords for import live in config/import.php.
- Colours, fonts and spacing only via theme tokens (see docs/SPEC.md, section Gestaltung). Fonts locally via @fontsource. Light and dark mode, WCAG AA.

## Domain
- Every Pattern belongs to exactly one library: craft (sewing | knitting | crochet). Categories are separate per library. craft is extensible (later plotting, embroidery); never restrict storage or upload to PDF.
- A Pattern has any number of PatternFiles; each file has content_type (instructions | pattern_sheet | combined | chart), paper_format (a4 | a0 | us_letter | projector) and has_layers.
- Categories are nested (parent_id), n:m to Patterns. Tags n:m and shared across libraries.
- Categories and tags are bilingual (name_de, name_en). Predefined ones have a fixed key and come from a seeder; custom ones can be added at any time.
- Tile image: cover image > thumbnail of the first PDF page > placeholder.
- Hints ("Nacharbeiten") are rule classes behind one interface and never block anything.

## Way of working
- Work ticket by ticket (.scratch/release-1/issues/); every ticket ends with green tests.
- Before finishing a task: run the tests and Pint.
- If the specification is unclear, ask instead of guessing.

## Commands (development, local)
- php artisan test
- ./vendor/bin/pint
- npm run dev
- composer run dev (raises PHP upload limits via docker/php/uploads.ini)
- php artisan queue:work (thumbnails; restart it after code changes)
- php artisan schedule:work (scheduler for the automatic backup; Docker runs it as the "scheduler" service)
- php artisan patterns:thumbnails (queue all tile images again)
- php artisan patterns:title-suggestions (read the title suggestions of all patterns again)
- To view from the VM host: npm run build, then PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan serve --host=0.0.0.0 --port=8123

## Operation (Docker Compose, deployment only)
- docker compose up -d

## Agent skills

### Issue tracker

Issues live as local markdown files under `.scratch/<feature>/`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default five-role vocabulary (needs-triage, needs-info, ready-for-agent, ready-for-human, wontfix), recorded as a `Status:` line. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: `GLOSSARY.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.
