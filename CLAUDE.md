# Schnittmuster-Verwaltung

Self-hosted web app for managing a private collection of sewing, knitting, crochet and plotting patterns (inspired by Jellyfin). Machine embroidery is planned for release 5.
Full specification: docs/SPEC.md (German, authoritative; English translation in docs/SPEC.en.md). Read it before any larger task.
Domain vocabulary: GLOSSARY.md.

## Stack
- PHP 8.4+, Laravel, SQLite
  - Blade + Livewire (Alpine.js only for small UI details), Tailwind (built locally)
- pdf.js bundled locally, Imagick + Ghostscript for thumbnails
- Laravel Queue (database driver), Docker Compose for deployment
- Tests: Pest

## Hard rules
- No external requests at runtime: no CDN, no external fonts, no tracking, no telemetry.
- Never commit real patterns. Test data only via the dummy PDF generator.
- The repo is public: only invented manufacturer, shop and pattern names in code, tests, tickets and docs.
- examples/ holds the user's real, bought patterns (git-ignored, no backup). Never modify or move them; experiments with app code (e.g. import dry runs) only on copies in a scratch folder. `ImportStaging::accept()` moves its input file.
- Code, database, comments and commit messages in English.
- All UI strings via language files (lang/de, lang/en); no hard-coded strings in views. Exception: the user guide docs/user-guide.md + docs/user-guide.de.md, which the help page renders as it is.
- Keep the user guide (both languages), the READMEs and the screenshots (npm run screenshots) up to date together with the SPEC when a feature changes.
- Uploaded files live in storage/app/patterns/{pattern_id}/, never in the public folder; served only through controllers.
- Filename keywords for import live in config/import.php.
- Colours, fonts and spacing only via theme tokens (see docs/SPEC.md, section Gestaltung). Fonts locally via @fontsource. Light and dark mode, WCAG AA.

## Domain
- Every Pattern belongs to exactly one library: craft (sewing | knitting | crochet | plotting). Categories are separate per library. craft is extensible (embroidery in release 5); never restrict storage or upload to PDF.
- A Pattern has any number of PatternFiles; each file has content_type (instructions | pattern_sheet | combined | chart | motif), paper_format (a4 | a0 | us_letter | projector), has_layers and an optional language (release 4).
- Categories are nested (parent_id), n:m to Patterns. Tags n:m and shared across libraries.
- Categories and tags are bilingual (name_de, name_en). Predefined ones have a fixed key and are created by data migrations (not db:seed); custom ones can be added at any time.
- Tile image: cover image > largest photo from the first two pages of the relevant PDF > rendered first page > placeholder (plotting: cover > mockup image > first motif > PDF > placeholder).
- Hints ("Nacharbeiten") are rule classes behind one interface and never block anything.

## Way of working
- Work ticket by ticket (.scratch/<release>/issues/, e.g. .scratch/release-4/issues/); every ticket ends with green tests.
- Each ticket gets its own branch from the release branch (e.g. release4) and its own PR into it; the release branch goes to main once at the end. Commit only when asked; the user pushes (the CLI has no GitHub credentials).
- Parallel agents work in worktrees under .claude/worktrees/ (git-ignored): create their branches without upstream (`git switch --no-track -c …`) and remove the worktrees when done.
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
- php artisan patterns:hints (check every pattern against the "Nacharbeiten" rules again)
- php artisan collection:export [path] / collection:import <zip> / collection:backup (whole collection as ZIP)
- php artisan user:reset-password <name> (optional login)
- npm run screenshots (README/user-guide screenshots from a demo collection in storage/demo; never the real one; run npm run build first)
- To view from the VM host: npm run build, then PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan serve --host=0.0.0.0 --port=8123

## Operation (Docker Compose, deployment only)
- docker compose up -d

## Agent skills

### Issue tracker

Issues live as local markdown files under `.scratch/<feature>/`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default five-role vocabulary (needs-triage, needs-info, ready-for-agent, ready-for-human, wontfix), recorded as a `Status:` line. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: `GLOSSARY.md` at the repo root (`docs/adr/` does not exist yet; create it with the first ADR). See `docs/agents/domain.md`.
