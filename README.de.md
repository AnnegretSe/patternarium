# Patternarium

[English](README.md) · **Deutsch**

Eine selbst gehostete Web-App für eine private Sammlung von Näh-, Strick- und Häkelmustern, im Stil von Jellyfin: ein Raster aus Musterkacheln, eine Seitenleiste mit Kategorien, eine Detailseite mit allen Dateien eines Musters und ein PDF-Viewer im Browser.

Patternarium läuft auf deinem eigenen Rechner oder NAS. Deine Muster sind für dich lizenziert, deshalb verlassen ihre Dateien nie dein Gerät. Die App stellt zur Laufzeit keine externen Anfragen: kein CDN, keine fremden Webfonts, kein Tracking, keine Telemetrie.

> **Stand:** in Arbeit (Release 1). Betrieb mit Docker Compose (empfohlen) oder manuelle Installation.

## Funktionen

- **Drei Bibliotheken:** Nähen, Stricken und Häkeln, jede mit eigenem Kategorienbaum. Ein Umschalter in der Kopfleiste wählt eine Bibliothek oder zeigt alle.
- **Muster mit vielen Dateien:** Anleitungen, Schnittbögen, Kombi-PDFs und Strick-/Häkelschriften, in A4, A0, US-Letter oder für den Beamer, mit oder ohne Ebenen. Die Eigenschaften werden aus den Dateinamen vorgeschlagen (deutsche und englische Schlüsselwörter) und, wo der Name nichts sagt, aus der PDF selbst (Seitengröße, Ebenen mit Größennamen); sie bleiben immer änderbar.
- **Kachelbilder:** dein eigenes Cover-Foto, sonst das Produktfoto aus der Anleitungs-PDF, sonst die gerenderte erste Seite.
- **Bibliotheksansicht:** Kacheln in drei Größen oder eine kompakte Liste; Pfeiltasten wandern durchs Raster, Enter öffnet, Leertaste oder Strg+Klick wählt aus. Ausgewählte Muster bekommen in einem Rutsch eine Kategorie, einen Tag oder einen Hersteller.
- **Detailseite:** Dateien nach Inhalt gruppiert, Download, PDF-Viewer (pdf.js, mitgeliefert), Bildergalerie; Tags werden direkt dort hinzugefügt und entfernt.
- **Hersteller** mit Autovervollständigung, gemeinsam für alle Bibliotheken.
- **Kategorien:** verschachtelt, zweisprachig (Deutsch/Englisch), mehrere pro Muster. Eine vordefinierte Struktur (Frauen, Männer, Kinder, Taschen & Wohnen) entsteht beim ersten Start; eigene Kategorien lassen sich in den Einstellungen anlegen, umbenennen, verschieben oder (wenn leer) löschen.
- **Tags** für alles andere (Kragenform, Stoffart …), gemeinsam für alle Bibliotheken, mit Vorschlägen beim Tippen; das Raster lässt sich nach Tag und Kategorie filtern.
- **Suche und Filter:** Mit `/` in die Suche springen, sie durchsucht Titel, Hersteller und Tags (ohne Rücksicht auf Groß-/Kleinschreibung, mit Umlauten); Filter nach Hersteller und beim Nähen nach Papierformat und Ebenen. Aktive Filter erscheinen als entfernbare Chips, und jede gefilterte Ansicht hat ihre eigene URL.
- **Kommentare** zu jedem Muster.
- **Ordner-Import:** einen ganzen Ordner hochladen (Drag & Drop oder Auswahl); Ordner werden zu Kategorien (vorhandene werden wiederverwendet, auch Damen → Frauen), Muster-Ordner und einzelne PDFs werden zu Mustern mit vorgeschlagenen Datei-Eigenschaften, Bildern und Cover. Eine Vorschau zeigt vor dem „Übernehmen“ alles und lässt sich korrigieren: einen Ordner zwischen Muster und Kategorie umschalten, Titel, Hersteller (auch für viele Zeilen auf einmal) und Datei-Eigenschaften ändern, Zeilen auslassen oder in den Eingang schicken. Hinweise markieren Zeilen; Dubletten und nicht unterstützte Dateien werden übersprungen.
- **Eingang** für lose Dateien, die noch zu keinem Muster gehören, mit Warnung, wenn es dieselbe Datei schon gibt (auch beim Hochladen im Musterformular). Dateien auswählen und daraus ein neues Muster machen (Titel und Datei-Eigenschaften aus den Namen vorgeschlagen) oder sie einem bestehenden hinzufügen; beim Löschen eines Musters oder einer Datei können die Dateien zurück in den Eingang.
- **Nacharbeiten:** Muster mit nichtssagendem Titel, ohne Hersteller, ohne eigenes Bild, mit geratenen Datei-Eigenschaften, ohne Kategorie, ohne Dateien oder mit möglicher Dublette (gleiche Datei oder sehr ähnlicher Titel beim selben Hersteller) bekommen eine Stecknadel auf der Kachel und stehen gesammelt in einer Liste. Hinweise blockieren nie etwas, verschwinden von selbst, sobald die Ursache behoben ist, und lassen sich ausblenden.
- **Hell- und Dunkelmodus**, mit der Tastatur bedienbar, Kontraste nach WCAG AA (per Tests geprüft), kurze Animationen, die reduzierte Bewegung respektieren, eine dezente Papierstruktur, die sich abschalten lässt.
- **Sprachen der Oberfläche:** Deutsch (Standard) und Englisch, umschaltbar in den Einstellungen.

Die vollständige Spezifikation steht in [docs/SPEC.md](docs/SPEC.md) (maßgeblich) und auf Englisch in [docs/SPEC.en.md](docs/SPEC.en.md).

## Betrieb mit Docker Compose

Der einfachste Weg, auf einem PC oder NAS mit Docker. Ein Image enthält alles (PHP, Imagick, Ghostscript, die gebauten Assets); Compose startet die Web-App, den Queue-Worker, der die Kachelbilder erzeugt, und den Zeitplaner für die automatische Sicherung.

```bash
git clone https://github.com/AnnegretSe/patternarium.git
cd patternarium
docker compose up -d --build
```

Dann `http://<ip-des-rechners>:8080` öffnen. Der erste Start legt die Datenbank (mit den vordefinierten Kategorien) und einen Anwendungsschlüssel an. Es gibt noch keinen Login, betreibe die App also nur in einem Netz, dem du vertraust.

Einstellungen kommen in eine `.env`-Datei neben `compose.yaml` (oder in die Umgebung):

| Variable | Standard | Bedeutung |
| --- | --- | --- |
| `PATTERNARIUM_PORT` | `8080` | Port auf dem Host |
| `APP_URL` | `http://localhost:8080` | Adresse, unter der du die App öffnest |
| `APP_LOCALE` | `de` | Standardsprache der Oberfläche (`de` oder `en`); jeder Browser kann in den Einstellungen seine eigene wählen |

**Die Daten** liegen in zwei Docker-Volumes, sonst zählt nichts in den Containern:

| Volume | Im Container | Inhalt |
| --- | --- | --- |
| `patterns` | `/var/www/html/storage/app` | hochgeladene Dateien und Bilder, Kachelbilder, Eingang, Importe, die auf „Übernehmen“ warten, automatische Sicherungen (`backups/`) |
| `database` | `/data` | `database.sqlite` und `app.key` |

**Automatische Sicherung:** Der Dienst `scheduler` führt `php artisan schedule:work` aus (kein Cron nötig) und legt die Sicherungen an, die unter **Einstellungen → Daten** eingestellt sind (siehe „Deine Daten“). Sie landen in `storage/app/backups`, also im Volume `patterns`. Sollen sie auf einer anderen Platte liegen, in `compose.yaml` bei den Diensten `app` und `scheduler` die Zeile `- /mnt/other-disk/patternarium-backups:/var/www/html/storage/app/backups` einkommentieren und auf einen Ordner dort zeigen lassen, in den der Container-Benutzer (uid 33) schreiben darf.

**Update:** `git pull`, dann `docker compose up -d --build`. Die Migrationen laufen beim Start; die Volumes bleiben erhalten.

**Backup:** die App kurz anhalten, damit die Datenbank konsistent ist, dann beide Volumes sichern, zum Beispiel:

```bash
docker compose stop
docker run --rm -v patternarium_patterns:/from/patterns -v patternarium_database:/from/database \
    -v "$PWD":/backup debian:bookworm-slim tar czf /backup/patternarium-backup.tar.gz -C /from .
docker compose start
```

(Die Volume-Namen beginnen mit dem Compose-Projektnamen, meist dem Ordnernamen; `docker volume ls` zeigt sie an.) Zum Wiederherstellen das Archiv vor dem ersten Start auf demselben Weg in die leeren Volumes entpacken.

**Nützliche Befehle:** `docker compose logs -f` (Logs), `docker compose exec app php artisan patterns:thumbnails` (alle Kachelbilder neu erzeugen), `docker compose exec app php artisan patterns:hints` (alle Muster erneut auf Hinweise prüfen).

## Manuelle Installation

### Voraussetzungen

- PHP 8.4 oder neuer mit den Erweiterungen `pdo_sqlite`, `mbstring`, `xml`, `intl`, `fileinfo` und `imagick`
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

Patternarium braucht zwei Prozesse: den Webserver und einen Queue-Worker, der die Kachelbilder im Hintergrund erzeugt.

```bash
# Webserver, mit den erhöhten Upload-Grenzen aus docker/php/uploads.ini
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan serve --host=127.0.0.1 --port=8000

# In einem zweiten Terminal: Queue-Worker für die Kachelbilder
PHP_INI_SCAN_DIR=":$PWD/docker/php" php artisan queue:work --timeout=300 --memory=1024

# Nur für die automatische Sicherung (Einstellungen → Daten), in einem dritten Terminal: der Zeitplaner
php artisan schedule:work
```

Dann http://127.0.0.1:8000 öffnen.

- **Zugriff von einem anderen Rechner** (z. B. wenn die App in einer VM läuft): `--host=0.0.0.0` verwenden und `http://<ip-des-rechners>:8000` öffnen. Es gibt noch keinen Login, mach das also nur in einem Netz, dem du vertraust.
- **Nach einem Code-Update:** `php artisan migrate` und `npm run build` ausführen und den Queue-Worker neu starten (`php artisan queue:restart`).
- **Alle Kachelbilder neu erzeugen:** `php artisan patterns:thumbnails`.
- **Titelvorschläge aller Muster neu auslesen:** `php artisan patterns:title-suggestions` (z. B. einmal nach dem Update auf Release 2).
- **Alle Muster erneut auf Hinweise prüfen:** `php artisan patterns:hints` (z. B. nach einer neuen Regel).

`php artisan serve` reicht für eine Person zu Hause; für den Dauerbetrieb ist Docker Compose die bessere Wahl.

## Konfiguration

Die Einstellungen stehen in `.env`:

| Variable | Standard | Bedeutung |
| --- | --- | --- |
| `APP_LOCALE` | `de` | Standardsprache der Oberfläche (`de` oder `en`); jeder Browser kann in den Einstellungen seine eigene wählen |
| `PATTERNS_MAX_FILE_KB` | `262144` (256 MB) | größte Datei, die hochgeladen werden kann |
| `PATTERNS_CHUNK_KB` | `4096` (4 MB) | Größe eines Upload-Stücks; große Dateien werden in Stücken hochgeladen |
| `GHOSTSCRIPT_BINARY` | `gs` | Pfad zu Ghostscript, falls es nicht im `PATH` liegt |

Dateien werden in Stücken von 4 MB hochgeladen, daher reichen die Standard-Upload-Grenzen von PHP. [docker/php/uploads.ini](docker/php/uploads.ini) (von den Befehlen oben über `PHP_INI_SCAN_DIR` geladen) erhöht sie trotzdem als Sicherheitsreserve.

Die Schlüsselwörter der Dateinamen-Regeln stehen in [config/import.php](config/import.php).

## Deine Daten

Alles, was Patternarium weiß, liegt an zwei Orten:

- `database/database.sqlite`: Muster, Kategorien, Hersteller und Datei-Eigenschaften
- `storage/app/patterns/`: die hochgeladenen Dateien und Bilder, ein Ordner pro Muster
- `storage/app/inbox/`: lose Dateien im Eingang
- `storage/app/staging/`: Ordner-Importe, die auf „Übernehmen“ warten (nach einem Tag entfernt, wenn sie liegen bleiben)
- `storage/app/backups/`: automatische Sicherungen, falls eingeschaltet (siehe unten)

Sichere beides zusammen (mit Docker: die beiden Volumes, siehe oben). Hochgeladene Dateien sind Kopien; deine Originalordner bleiben unberührt. Dateien liegen nie im öffentlichen Web-Ordner und werden nur über die App ausgeliefert.

### Automatische Sicherung

**Einstellungen → Daten → Automatisch sichern** (nur die verwaltende Person): aus (Standard), täglich oder wöchentlich, aufgehoben werden die letzten N Sicherungen (Standard 2). Eine Sicherung ist ein gewöhnlicher Export als ZIP (lässt sich genauso importieren) in `storage/app/backups/`, benannt nach ihrer Uhrzeit, z. B. `patternarium-backup-2026-12-14-030000.zip`; die Seite „Daten“ listet sie zum Herunterladen auf. Die ältesten über N werden erst gelöscht, wenn eine neue Sicherung geklappt hat; eine fehlgeschlagene Sicherung lässt die vorhandenen in Ruhe.

Dafür muss der Zeitplaner laufen: `php artisan schedule:work` (mit Docker erledigt das der Dienst `scheduler`). Er prüft jede Stunde, ob die neueste Sicherung einen Tag bzw. eine Woche alt ist; ein Rechner, der nachts aus ist, holt die Sicherung also nach, sobald er wieder läuft. Eine Sicherung wartet, solange ein Export oder Import läuft, und umgekehrt. `php artisan collection:backup` legt sofort eine an.

Eine Sicherung auf derselben Platte schützt nicht vor einem Plattendefekt: Kopiere `storage/app/backups/` zusätzlich woanders hin (mit Docker kann der Ordner ein eigenes Volume bekommen, siehe oben). Jede Sicherung ist so groß wie die ganze Sammlung.

## Entwicklung

```bash
composer run dev     # Webserver, Queue-Worker und Vite mit Hot Reload
php artisan test     # Testsuite (Pest)
./vendor/bin/pint    # Code-Stil
```

- Niemals echte Muster committen, auch nicht als Testdaten. Die Tests erzeugen Dummy-PDFs (`tests/Support/DummyPdf.php`).
- Alle Texte der Oberfläche stehen in `lang/de` und `lang/en`.
- Farben, Schriften und Abstände kommen aus Theme-Tokens (siehe Abschnitt Gestaltung der Spezifikation). Schriften werden über @fontsource mitgeliefert.
- Fachbegriffe: [GLOSSARY.md](GLOSSARY.md). Die Arbeit ist als Tickets in `.scratch/release-1/issues/` geplant.
- Änderungen kommen nur über einen Pull Request nach `main`. GitHub Actions (`.github/workflows/tests.yml`) prüft bei jedem Pull Request Pint, die Tests und den Frontend-Build; erst wenn alles grün ist, wird gemergt.

## Gebaut mit

Laravel, Livewire, Alpine.js, Tailwind CSS, SQLite, pdf.js, Imagick, Ghostscript und smalot/pdfparser.

## Lizenz

[MIT](LICENSE). Patternarium ist ein Hobbyprojekt und wird ohne Gewähr bereitgestellt, so wie es ist. Es enthält keine Muster: die bringst du selbst mit.
