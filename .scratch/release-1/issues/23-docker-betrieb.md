# 23: Betrieb mit Docker Compose

**What to build:** Mit `docker compose up -d` läuft die App auf meinem Rechner oder NAS, inklusive Queue-Worker. Datenbank und Dateien liegen in Volumes und überleben ein Update des Containers.

**Blocked by:** 05 (Vorschaubild der ersten PDF-Seite)

**Status:** done

- [x] Image mit PHP, benötigten Erweiterungen, Imagick und Ghostscript; Assets im Build erzeugt
- [x] Dienste: App und Queue-Worker
- [x] Volumes nur für storage/app und die Datenbank
- [x] Keine externen Requests zur Laufzeit
- [x] Smoke-Test: Container startet, Startseite antwortet, Vorschaubild-Job läuft
- [x] Kurze Betriebsanleitung (Start, Update, Backup = storage/app + Datenbank)

## Comments

**2026-12-07:** From ticket 09: the container start must run `php artisan migrate --force`; the predefined categories come with the migrations (since ticket 10 no db:seed).

**2026-12-08 (implementation):**
- Dockerfile (multi-stage): node:22 builds assets (incl. scripts/copy-pdfjs-assets.mjs → public/vendor/pdfjs), composer:2 installs --no-dev, runtime php:8.4-apache-bookworm with intl, imagick, pdo_sqlite, opcache, zip (mlocati/php-extension-installer) and ghostscript. Apache on 8080 as www-data (docker/apache/site.conf), docker/php/uploads.ini included, memory_limit 1024M.
- compose.yaml: services app + worker (same image, `command: ["worker"]`, waits for app healthy via /up). Volumes: `patterns` → storage/app, `database` → /data (database.sqlite + app.key). Port via PATTERNARIUM_PORT (default 8080).
- docker/entrypoint.sh: creates dirs, generates the APP_KEY once into /data/app.key, `php artisan optimize`; app: `migrate --force` + Apache; worker: waits for migrations, then queue:work.
- SQLite for two processes: config/database.php reads DB_JOURNAL_MODE / DB_BUSY_TIMEOUT (image: wal / 5000); unset locally as before.
- .dockerignore keeps examples/, storage/app, *.sqlite, .env, host bootstrap/cache and build output out of the image.
- Smoke test done by hand on the VM (port 8090, project patternarium-smoke): image 685 MB without any PDF; start page and /import 200; no external URLs; pdf.js assets served; a pattern with a Ghostscript-made PDF got its thumbnail from the worker (171 ms); after `down` + `up --force-recreate` pattern, thumbnail and app key were still there. Stack and test volumes removed afterwards.
- README: section "Running with Docker Compose" (start, settings, volumes, update, backup/restore); manual installation kept below. Guard tests in tests/Feature/DockerSetupTest.php.
