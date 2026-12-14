# 01: Screenshots in der README

**What to build:** Die README (`README.md` englisch, `README.de.md` deutsch) zeigt Screenshots der App. Sie werden per Skript aus einer eigenen Demo-Datenbank mit erfundenen Mustern aufgenommen und lassen sich bei jedem Release neu erzeugen. Zwischenrelease 4.1.0 nach Release 4.

**Blocked by:** release-4 (die Screenshots zeigen den Stand nach Release 4)

**Status:** ready-for-agent

- [x] Playwright als Dev-Abhängigkeit (`@playwright/test`), Chromium einmalig für die Entwicklung herunterladen; zur Laufzeit der App ändert sich nichts (keine externen Anfragen)
- [x] Demo-Datenbank getrennt von der echten Sammlung (eigene SQLite-Datei und eigener Storage-Ordner), gefüllt per Seeder/Kommando: nur erfundene Titel, Hersteller und Tags (keine echten Marken- oder Musternamen), PDFs vom Dummy-Generator, selbst erzeugte Cover-Bilder (z. B. Stoffmuster, Farbflächen); alle Bibliotheken inkl. Plotten, Status, Schwierigkeit, Steckbrief, Kommentare
- [x] Skript `npm run screenshots`: App mit Demo-Daten starten, Seiten aufnehmen, App beenden
- [x] Motive: Bibliothek (Raster und Liste), Detailseite, Anlegen/Bearbeiten, Import-Vorschau, Eingang, Nacharbeiten, Einstellungen; entschieden: alle Motive in Steampunk hell; dazu Theme-Galerie nur Bibliothek (Raster) je Theme hell und dunkel (6 Bilder)
- [x] Oberflächensprache passend: englische Screenshots für `README.md`, deutsche für `README.de.md` (entschieden: beides)
- [x] Bilder in `docs/screenshots/`, Größe/Kompression im Blick (Repo-Größe)
- [x] README.md und README.de.md: Screenshots einbinden; Abschnitt für Entwickler, wie man sie neu erzeugt
- [x] Optional: CI prüft nicht, nur lokales Skript

## Comments

**2026-12-13:** Wish of the user: "kannst du rein theoretisch auch sowas wie Screenshots machen und die in die README hauen?" — planned as interim release 4.1.0 after release 4. No headless browser is installed in the VM yet.

**2026-12-14:** Decision of the user: screenshots in both languages, English for README.md and German for README.de.md (also reused by the user guide, ticket 02).

**2026-12-14:** Decision of the user: all motifs in the default theme Steampunk, light mode; plus a theme gallery of the library grid in Steampunk, Atelier and Garnkorb, each light and dark (6 images, e.g. a 3×2 table). About 13 images per language; the script can take more motifs later for ticket 02.

**2026-12-14:** Decision of the user: "von allem etwas" — the motifs are spread over all four libraries (e.g. grid sewing, list knitting, detail crochet, import preview plotting); in the theme gallery each theme shows a different library. The demo data fill every library.

**2026-12-14:** Decision of the user: the script captures all motifs (library grid and list, detail page, create/edit, import preview, inbox, hints, settings) into docs/screenshots/ for the user guide (ticket 02). The READMEs show a slim selection: library grid, detail page, import preview, theme gallery. No list view in the README. Triage done.

**2026-12-14:** Implemented on feature/r4.1-01-screenshots. Demo data: database/seeders/DemoSeeder.php (funny invented titles, user wish) with pictures from database/seeders/Demo/DemoImages.php; script scripts/screenshots.mjs (npm run screenshots, 14 motifs × 2 languages into docs/screenshots/{en,de}, 1.7 MB, pngquant). The demo app runs on php -S with variables_order=EGPCS (artisan serve drops env vars) and checks before the first screenshot that it serves files from storage/demo. CI does not run it.
