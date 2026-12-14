# Patternarium

[English](README.md) · **Deutsch**

Eine selbst gehostete Web-App für eine private Sammlung von Näh-, Strick- und Häkelmustern und Plotterdateien, im Stil von Jellyfin: ein Raster aus Musterkacheln, eine Seitenleiste mit Kategorien, eine Detailseite mit allen Dateien eines Musters und ein PDF-Viewer im Browser.

Patternarium läuft auf deinem eigenen Rechner oder NAS. Deine Muster sind für dich lizenziert, deshalb verlassen ihre Dateien nie dein Gerät. Die App stellt zur Laufzeit keine externen Anfragen: kein CDN, keine fremden Webfonts, kein Tracking, keine Telemetrie.

> **Stand:** Release 1–4 sind fertig (Nähen, Stricken, Häkeln, Plotten); als Nächstes ist Maschinensticken geplant. Betrieb mit Docker Compose (empfohlen) oder manuelle Installation.

## Screenshots

![Die Bibliothek: Musterkacheln mit Kategorien und Tags](docs/screenshots/de/library-grid.png)

| Detailseite | Ordner-Import |
| --- | --- |
| ![Detailseite eines Häkelmusters mit Steckbrief, Status und Dateien](docs/screenshots/de/pattern-detail.png) | ![Vorschau eines Ordner-Imports, bevor etwas angelegt wird](docs/screenshots/de/import-preview.png) |

Drei Designs, jeweils hell und dunkel:

<table>
<tr><th>Steampunk</th><th>Atelier</th><th>Garnkorb</th></tr>
<tr><td><img src="docs/screenshots/de/theme-steampunk-light.png" alt="Steampunk hell"></td><td><img src="docs/screenshots/de/theme-atelier-light.png" alt="Atelier hell"></td><td><img src="docs/screenshots/de/theme-garnkorb-light.png" alt="Garnkorb hell"></td></tr>
<tr><td><img src="docs/screenshots/de/theme-steampunk-dark.png" alt="Steampunk dunkel"></td><td><img src="docs/screenshots/de/theme-atelier-dark.png" alt="Atelier dunkel"></td><td><img src="docs/screenshots/de/theme-garnkorb-dark.png" alt="Garnkorb dunkel"></td></tr>
</table>

Alle Namen in den Screenshots sind erfunden.

## Funktionen

### Deine Sammlung

- **Vier Bibliotheken:** Nähen, Stricken, Häkeln und Plotten (Schneidedateien für Cricut und ähnliche Geräte), jede mit eigenem Kategorienbaum. Ein Umschalter in der Kopfleiste wählt eine Bibliothek oder zeigt alle.
- **Muster mit vielen Dateien:** Anleitungen, Schnittbögen, Kombi-PDFs, Strick- und Häkelschriften und Plottermotive; Nähdateien in A4, A0, US-Letter oder für den Beamer, mit oder ohne Ebenen; optional eine Sprache pro Datei (DE, EN …). Die Eigenschaften werden aus den Dateinamen vorgeschlagen (deutsche und englische Schlüsselwörter) und, wo der Name nichts sagt, aus der PDF selbst (Seitengröße, Ebenen mit Größennamen); sie bleiben immer änderbar.
- **Plotten:** Ein Paket mit Motiven ist ein Muster; SVG- und PNG-Dateien mit gleichem Namen bilden ein Motiv. Die Detailseite zeigt die Motive als Raster aus Vorschaubildern (SVGs werden vor dem Rendern bereinigt, es läuft nie ein Skript).
- **Kachelbilder:** dein eigenes Cover-Foto, sonst das Produktfoto aus der Anleitungs-PDF, sonst die gerenderte erste Seite; beim Plotten ein Mockup-Bild oder das erste Motiv.
- **Status, Schwierigkeit und Steckbrief:** „will ich machen“, „in Arbeit“ oder „fertig“ (jede Person hat ihren eigenen), eine Schwierigkeit von ein bis drei Garnrollen und ein Steckbrief mit Größen, Stoff oder Garn, Mengen, Nadelstärke, Maschenprobe, Zubehör und Nutzungslizenz, je nach Bibliothek.
- **Kategorien:** verschachtelt, zweisprachig (Deutsch/Englisch), mehrere pro Muster. Eine vordefinierte Struktur (Frauen, Männer, Kinder, Taschen & Wohnen; beim Plotten Anlässe und Motive) entsteht beim ersten Start; eigene Kategorien lassen sich in den Einstellungen anlegen, umbenennen, verschieben oder (wenn leer) löschen.
- **Tags** für alles andere (Kragenform, Stoffart, Plottermaterial …), gemeinsam für alle Bibliotheken, mit Vorschlägen beim Tippen. **Hersteller** mit Autovervollständigung, ebenfalls gemeinsam. Doppelte Einträge wie „Nadelwerk“ und „nadelwerk Schnittmuster“ lassen sich in den Einstellungen zusammenführen.
- **Kommentare** zu jedem Muster, mit Autorin oder Autor.

### Finden

- **Bibliotheksansicht:** Kacheln in drei Größen oder eine kompakte Liste mit Status und Schwierigkeit; Pfeiltasten wandern durchs Raster, Enter öffnet, Leertaste oder Strg+Klick wählt aus. Ausgewählte Muster bekommen in einem Rutsch eine Kategorie, einen Tag, einen Hersteller, einen Status oder eine Schwierigkeit.
- **Suche und Filter:** Mit `/` in die Suche springen; sie durchsucht Titel, Hersteller, Tags und den Steckbrief (ohne Rücksicht auf Groß-/Kleinschreibung, mit Umlauten; beim Plotten auch die Motivnamen). Filter nach Kategorie, Tag, Hersteller, Status und Schwierigkeit; beim Nähen nach Papierformat und Ebenen, beim Plotten nach SVG oder PNG. Aktive Filter erscheinen als entfernbare Chips, und jede gefilterte Ansicht hat ihre eigene URL.
- **Detailseite:** Cover, Steckbrief, Status zum Umschalten, Tags direkt dort hinzufügen und entfernen, Dateien nach Inhalt gruppiert mit Download und PDF-Viewer (pdf.js, mitgeliefert), Kommentare und Bildergalerie.

### Muster in die Sammlung bringen

- **Anlegen** von Hand: Dateien und Bilder hineinziehen; das Formular schlägt die Datei-Eigenschaften vor und aus dem Text der Anleitungs-PDF ein paar Titel zur Auswahl.
- **Ordner-Import:** einen ganzen Ordner hochladen (Drag & Drop oder Auswahl). Ordner werden zu Kategorien (vorhandene werden wiederverwendet, auch Damen → Frauen), Muster-Ordner und einzelne PDFs werden zu Mustern mit vorgeschlagenen Datei-Eigenschaften, Bildern und Cover. Shop-Downloads werden verstanden: Download- und Hüllordner (`shop_12345/`) werden erkannt, Shop-Beiblätter wie Produktsicherheitsblätter übersprungen, Titel von Artikelnummern und Sprachwörtern befreit, und zwischen Stricken und Häkeln wird die Bibliothek pro Muster vorgeschlagen. Eine Vorschau zeigt vor dem „Übernehmen“ alles und lässt sich korrigieren: einen Ordner zwischen Muster und Kategorie umschalten, Titel, Hersteller (auch für viele Zeilen auf einmal) und Datei-Eigenschaften ändern, Zeilen auslassen oder in den Eingang schicken. Dubletten und nicht unterstützte Dateien werden übersprungen.
- **Eingang** für lose Dateien, die noch zu keinem Muster gehören, mit Warnung, wenn es dieselbe Datei schon gibt. Dateien auswählen und daraus ein neues Muster machen oder sie einem bestehenden hinzufügen; beim Löschen eines Musters oder einer Datei können die Dateien zurück in den Eingang.
- **Nacharbeiten:** Muster mit nichtssagendem Titel, ohne Hersteller, ohne eigenes Bild, mit geratenen Datei-Eigenschaften, ohne Kategorie, ohne Dateien oder mit möglicher Dublette bekommen eine Stecknadel auf der Kachel und stehen gesammelt in einer Liste. Hinweise blockieren nie etwas, verschwinden von selbst, sobald die Ursache behoben ist, und lassen sich ausblenden.

### Personen, Aussehen und deine Daten

- **Optionaler Login** für einen Haushalt, standardmäßig aus. Eingeschaltet unter **Einstellungen → Personen** meldet sich jede Person wie bei Jellyfin mit einem Klick auf ihren Namen an; die Sammlung ist gemeinsam, Status und Einstellungen gehören jeder Person selbst.
- **Drei Designs** (Steampunk, Atelier, Garnkorb), jeweils hell, dunkel oder nach Systemeinstellung; mit der Tastatur bedienbar, Kontraste nach WCAG AA (per Tests geprüft), kurze Animationen, die reduzierte Bewegung respektieren, eine Hintergrundstruktur, die sich abschalten lässt.
- **Sprachen der Oberfläche:** Deutsch (Standard) und Englisch, umschaltbar in den Einstellungen.
- **Export und Import** der ganzen Sammlung als eine ZIP-Datei (zum Umziehen oder als Sicherung) und eine optionale **automatische Sicherung**, täglich oder wöchentlich.

Wie du die App benutzt, erklärt die [Anleitung](docs/user-guide.de.md), auch in der App hinter dem Fragezeichen in der Kopfleiste.

Die vollständige Spezifikation steht in [docs/SPEC.md](docs/SPEC.md) (maßgeblich) und auf Englisch in [docs/SPEC.en.md](docs/SPEC.en.md).

## Betrieb mit Docker Compose

Der einfachste Weg, auf einem PC oder NAS mit Docker. Ein Image enthält alles (PHP, Imagick, Ghostscript, die gebauten Assets); Compose startet die Web-App, den Queue-Worker, der die Kachelbilder erzeugt und Exporte und Importe ausführt, und den Zeitplaner für die automatische Sicherung.

```bash
git clone https://github.com/AnnegretSe/patternarium.git
cd patternarium
docker compose up -d --build
```

Dann `http://<ip-des-rechners>:8080` öffnen. Der erste Start legt die Datenbank (mit den vordefinierten Kategorien) und einen Anwendungsschlüssel an. Der Login ist anfangs aus, also kann jede Person, die die Adresse erreicht, die App benutzen: Betreibe sie nur in einem Netz, dem du vertraust, oder schalte den Login unter **Einstellungen → Personen** ein.

Einstellungen kommen in eine `.env`-Datei neben `compose.yaml` (oder in die Umgebung):

| Variable | Standard | Bedeutung |
| --- | --- | --- |
| `PATTERNARIUM_PORT` | `8080` | Port auf dem Host |
| `APP_URL` | `http://localhost:8080` | Adresse, unter der du die App öffnest |
| `APP_LOCALE` | `de` | Standardsprache der Oberfläche (`de` oder `en`); jede Person kann in den Einstellungen ihre eigene wählen |

**Die Daten** liegen in zwei Docker-Volumes; sonst zählt nichts in den Containern:

| Volume | Im Container | Inhalt |
| --- | --- | --- |
| `patterns` | `/var/www/html/storage/app` | hochgeladene Dateien und Bilder, Kachelbilder, Eingang, Importe, die auf „Übernehmen“ warten, Exporte, automatische Sicherungen (`backups/`) |
| `database` | `/data` | `database.sqlite` und `app.key` |

**Automatische Sicherung:** Der Dienst `scheduler` führt `php artisan schedule:work` aus (kein Cron nötig) und legt die Sicherungen an, die unter **Einstellungen → Daten** eingestellt sind (siehe „Deine Daten“). Sie landen in `storage/app/backups`, also im Volume `patterns`. Sollen sie auf einer anderen Platte liegen, in `compose.yaml` bei den Diensten `app` und `scheduler` die Zeile `- /mnt/other-disk/patternarium-backups:/var/www/html/storage/app/backups` einkommentieren und auf einen Ordner dort zeigen lassen, in den der Container-Benutzer (uid 33) schreiben darf.

**Update:** `git pull`, dann `docker compose up -d --build`. Die Migrationen laufen beim Start; die Volumes bleiben erhalten.

**Volumes kopieren:** Neben dem Export in den Einstellungen kannst du die App kurz anhalten, damit die Datenbank konsistent ist, und beide Volumes sichern, zum Beispiel:

```bash
docker compose stop
docker run --rm -v patternarium_patterns:/from/patterns -v patternarium_database:/from/database \
    -v "$PWD":/backup debian:bookworm-slim tar czf /backup/patternarium-backup.tar.gz -C /from .
docker compose start
```

(Die Volume-Namen beginnen mit dem Compose-Projektnamen, meist dem Ordnernamen; `docker volume ls` zeigt sie an.) Zum Wiederherstellen das Archiv vor dem ersten Start auf demselben Weg in die leeren Volumes entpacken.

**Nützliche Befehle:**

- `docker compose logs -f`: Logs
- `docker compose exec app php artisan patterns:thumbnails`: alle Kachelbilder neu erzeugen
- `docker compose exec app php artisan patterns:hints`: alle Muster erneut auf Hinweise prüfen
- `docker compose exec app php artisan user:reset-password <name>`: ein neues Passwort für eine Person, z. B. wenn die verwaltende Person ihres vergessen hat

## Manuelle Installation

### Voraussetzungen

- PHP 8.4 oder neuer mit den Erweiterungen `pdo_sqlite`, `mbstring`, `xml`, `intl`, `fileinfo`, `zip` und `imagick`
- [Ghostscript](https://www.ghostscript.com/) (rendert PDF-Seiten für die Kachelbilder)
- [Composer](https://getcomposer.org/)
- Node.js 20.19+ oder 22.12+ mit npm (nur zum Bauen der Frontend-Assets)

Unter Debian 13 oder Ubuntu zum Beispiel:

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
php artisan migrate        # legt auch die vordefinierten Kategorien an

npm ci
npm run build              # kopiert pdf.js nach public/ und baut CSS und JS
```

### Starten

Patternarium braucht zwei Prozesse: den Webserver und einen Queue-Worker, der die Kachelbilder erzeugt und Exporte und Importe im Hintergrund ausführt.

```bash
# Webserver, mit den erhöhten Upload-Grenzen aus docker/php/uploads.ini
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan serve --host=127.0.0.1 --port=8000

# In einem zweiten Terminal: Queue-Worker
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan queue:work --timeout=300 --memory=1024

# Nur für die automatische Sicherung (Einstellungen → Daten), in einem dritten Terminal: der Zeitplaner
php artisan schedule:work
```

Dann http://127.0.0.1:8000 öffnen.

- **Zugriff von einem anderen Rechner** (z. B. wenn die App in einer VM läuft): `--host=0.0.0.0` verwenden und `http://<ip-des-rechners>:8000` öffnen. Ohne Login kann jede Person im Netz die App benutzen; mach das also nur in einem Netz, dem du vertraust, oder schalte den Login ein.
- **Nach einem Code-Update:** `php artisan migrate` und `npm run build` ausführen und den Queue-Worker neu starten (`php artisan queue:restart`).
- **Alle Kachelbilder neu erzeugen:** `php artisan patterns:thumbnails`.
- **Titelvorschläge aller Muster neu auslesen:** `php artisan patterns:title-suggestions` (z. B. einmal nach dem Update von Release 1).
- **Alle Muster erneut auf Hinweise prüfen:** `php artisan patterns:hints` (z. B. nach einer neuen Regel).
- **Passwort vergessen:** `php artisan user:reset-password <name>`.

`php artisan serve` reicht für einen Haushalt; für den Dauerbetrieb ist Docker Compose die bessere Wahl.

## Konfiguration

Die Einstellungen stehen in `.env`:

| Variable | Standard | Bedeutung |
| --- | --- | --- |
| `APP_LOCALE` | `de` | Standardsprache der Oberfläche (`de` oder `en`); jede Person kann in den Einstellungen ihre eigene wählen |
| `PATTERNS_MAX_FILE_KB` | `262144` (256 MB) | größte Datei, die hochgeladen werden kann |
| `PATTERNS_CHUNK_KB` | `4096` (4 MB) | Größe eines Upload-Stücks; große Dateien werden in Stücken hochgeladen |
| `PATTERNS_MAX_COLLECTION_KB` | `104857600` (100 GB) | größter Sammlungs-Export, der sich im Browser importieren lässt; größere über `php artisan collection:import` |
| `GHOSTSCRIPT_BINARY` | `gs` | Pfad zu Ghostscript, falls es nicht im `PATH` liegt |

Dateien werden in Stücken von 4 MB hochgeladen, daher reichen die Standard-Upload-Grenzen von PHP. [docker/php/uploads.ini](docker/php/uploads.ini) (von den Befehlen oben über `PHP_INI_SCAN_DIR` geladen) erhöht sie trotzdem als Sicherheitsreserve.

Die Schlüsselwörter der Dateinamen-Regeln (Inhalt, Format, Ebenen, Sprache, Shop-Beiblätter, Download-Ordner …) stehen in [config/import.php](config/import.php).

## Deine Daten

Alles, was Patternarium weiß, liegt an zwei Orten:

- `database/database.sqlite`: Muster, Kategorien, Tags, Hersteller, Datei-Eigenschaften, Kommentare, Hinweise, Personen und ihre Einstellungen
- `storage/app/`: die Dateien
  - `patterns/`: die hochgeladenen Dateien und Bilder, ein Ordner pro Muster
  - `inbox/`: lose Dateien im Eingang
  - `staging/`: Ordner-Importe, die auf „Übernehmen“ warten (nach einem Tag entfernt, wenn sie liegen bleiben)
  - `private/exports/`: der neueste Export aus den Einstellungen (24 Stunden aufbewahrt)
  - `backups/`: automatische Sicherungen, falls eingeschaltet (siehe unten)

Sichere beides zusammen (mit Docker: die beiden Volumes, siehe oben). Hochgeladene Dateien sind Kopien; deine Originalordner bleiben unberührt. Dateien liegen nie im öffentlichen Web-Ordner und werden nur über die App ausgeliefert.

### Umzug auf eine andere Installation (Export und Import)

Der einfachste Weg, deine Sammlung umzuziehen, z. B. von einem Testsystem in die richtige Docker-Installation, oder sie von Hand zu sichern:

1. Alte Installation: **Einstellungen → Daten → Sammlung exportieren**. Der Export läuft im Hintergrund (ein Queue-Worker muss laufen); danach die ZIP-Datei herunterladen. Sie enthält die Datenbank, alle Dateien und Bilder, den Eingang und eine Info-Datei. Der Download bleibt 24 Stunden verfügbar.
2. Neue Installation (muss leer sein: keine Muster, keine Dateien im Eingang, keine eigenen Kategorien, Tags oder Hersteller): **Einstellungen → Daten → Importieren**, die ZIP-Datei hochladen und bestätigen. Ein Export einer älteren Version wird automatisch migriert.
3. Danach gelten die Personen und Passwörter aus dem Export; mit eingeschaltetem Login melden sich alle neu an.

Mit eingeschaltetem Login sieht nur die verwaltende Person den Bereich „Daten“. Für sehr große Sammlungen oder direkt in Docker-Volumes gibt es die Kommandozeile:

```bash
php artisan collection:export [pfad]             # ZIP-Datei oder Ordner; Standard storage/app/private/exports/
php artisan collection:import pfad/zum/export.zip # fragt vorher nach; --force überspringt die Frage
# Docker: docker compose exec app php artisan collection:export /var/www/html/storage/app/private/exports
```

### Automatische Sicherung

**Einstellungen → Daten → Automatisch sichern** (nur die verwaltende Person): aus (Standard), täglich oder wöchentlich, aufgehoben werden die letzten N Sicherungen (Standard 2). Eine Sicherung ist ein gewöhnlicher Export als ZIP (lässt sich genauso importieren) in `storage/app/backups/`, benannt nach ihrer Uhrzeit, z. B. `patternarium-backup-2026-12-14-030000.zip`; die Seite „Daten“ listet sie zum Herunterladen auf. Die ältesten über N werden erst gelöscht, wenn eine neue Sicherung geklappt hat; eine fehlgeschlagene Sicherung lässt die vorhandenen in Ruhe.

Dafür muss der Zeitplaner laufen: `php artisan schedule:work` (mit Docker erledigt das der Dienst `scheduler`). Er prüft jede Stunde, ob die neueste Sicherung einen Tag bzw. eine Woche alt ist; ein Rechner, der nachts aus ist, holt die Sicherung also nach, sobald er wieder läuft. Eine Sicherung wartet, solange ein Export oder Import läuft, und umgekehrt. `php artisan collection:backup` legt sofort eine an.

Eine Sicherung auf derselben Platte schützt nicht vor einem Plattendefekt: Kopiere `storage/app/backups/` zusätzlich woanders hin (mit Docker kann der Ordner ein eigenes Volume bekommen, siehe oben). Jede Sicherung ist so groß wie die ganze Sammlung.

### Manuelle Kopie

Der Weg von Hand funktioniert weiterhin: die App anhalten und `database/database.sqlite` (mit Docker: `/data/database.sqlite`) zusammen mit `storage/app/patterns/` und `storage/app/inbox/` kopieren.

## Entwicklung

```bash
composer run dev     # Webserver, Queue-Worker und Vite mit Hot Reload
php artisan test     # Testsuite (Pest)
./vendor/bin/pint    # Code-Stil
```

- Niemals echte Muster committen, auch nicht als Testdaten. Die Tests erzeugen Dummy-PDFs (`tests/Support/DummyPdf.php`).
- Alle Texte der Oberfläche stehen in `lang/de` und `lang/en`.
- Farben, Schriften und Abstände kommen aus Theme-Tokens (siehe Abschnitt Gestaltung der Spezifikation). Schriften werden über @fontsource mitgeliefert.
- Fachbegriffe: [GLOSSARY.md](GLOSSARY.md). Die Arbeit ist als Tickets in `.scratch/<release>/issues/` geplant.
- Änderungen kommen nur über einen Pull Request nach `main`. GitHub Actions (`.github/workflows/tests.yml`) prüft bei jedem Pull Request Pint, die Tests und den Frontend-Build; erst wenn alles grün ist, wird gemergt.

### Screenshots

`npm run screenshots` baut in `storage/demo` eine Demo-Sammlung mit erfundenen Mustern (eigene Datenbank und eigener Storage-Ordner; die echte Sammlung bleibt unberührt), startet die App auf Port 8124 und fotografiert sie mit Playwright nach `docs/screenshots/en` und `docs/screenshots/de`.

- Vor dem ersten Lauf: `npx playwright install chromium`. Vor jedem Lauf: `npm run build`. `pngquant` macht die Bilder kleiner, falls installiert.
- `npm run screenshots -- --keep` lässt die Demo-App zum Umschauen laufen.
- Die Demo-Daten kommen aus `database/seeders/DemoSeeder.php`.

## Gebaut mit

Laravel, Livewire, Alpine.js, Tailwind CSS, SQLite, pdf.js, Imagick, Ghostscript und smalot/pdfparser; Pest und Playwright für Tests und Screenshots.

## Lizenz

[MIT](LICENSE). Patternarium ist ein Hobbyprojekt, bereitgestellt wie besehen, ohne Gewährleistung. Es enthält keine Muster: Bring deine eigenen mit.
