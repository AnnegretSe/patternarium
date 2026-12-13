# 01: Screenshots in der README

**What to build:** Die README (`README.md` englisch, `README.de.md` deutsch) zeigt Screenshots der App. Sie werden per Skript aus einer eigenen Demo-Datenbank mit erfundenen Mustern aufgenommen und lassen sich bei jedem Release neu erzeugen. Zwischenrelease 4.1.0 nach Release 4.

**Blocked by:** release-4 (die Screenshots zeigen den Stand nach Release 4)

**Status:** needs-triage

- [ ] Playwright als Dev-Abhängigkeit (`@playwright/test`), Chromium einmalig für die Entwicklung herunterladen; zur Laufzeit der App ändert sich nichts (keine externen Anfragen)
- [ ] Demo-Datenbank getrennt von der echten Sammlung (eigene SQLite-Datei und eigener Storage-Ordner), gefüllt per Seeder/Kommando: nur erfundene Titel, Hersteller und Tags (keine echten Marken- oder Musternamen), PDFs vom Dummy-Generator, selbst erzeugte Cover-Bilder (z. B. Stoffmuster, Farbflächen); alle Bibliotheken inkl. Plotten, Status, Schwierigkeit, Steckbrief, Kommentare
- [ ] Skript `npm run screenshots`: App mit Demo-Daten starten, Seiten aufnehmen, App beenden
- [ ] Motive: Bibliothek (Raster und Liste), Detailseite, Anlegen/Bearbeiten, Import-Vorschau, Eingang, Nacharbeiten, Einstellungen; hell und dunkel; Themes Steampunk, Atelier, Garnkorb (Auswahl mit dem User klären, damit die README nicht überladen wird)
- [ ] Oberflächensprache passend: englische Screenshots für `README.md`, deutsche für `README.de.md` (mit dem User klären, ob beides nötig ist)
- [ ] Bilder in `docs/screenshots/`, Größe/Kompression im Blick (Repo-Größe)
- [ ] README.md und README.de.md: Screenshots einbinden; Abschnitt für Entwickler, wie man sie neu erzeugt
- [ ] Optional: CI prüft nicht, nur lokales Skript

## Comments

**2026-12-13:** Wish of the user: "kannst du rein theoretisch auch sowas wie Screenshots machen und die in die README hauen?" — planned as interim release 4.1.0 after release 4. No headless browser is installed in the VM yet.
