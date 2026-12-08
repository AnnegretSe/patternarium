# 27: Suche über die Lupe im Header, ruhiger Wechsel Kacheln/Liste

**What to build:** Die Suche ist nicht mehr dauerhaft über dem Raster zu sehen. In der Kopfleiste steht neben dem „+“ eine Lupe; ein Klick darauf (oder „/“) öffnet das Suchfeld und setzt den Cursor hinein. Beim Wechsel zwischen Kacheln und Liste bleiben die Bedienelemente an ihrem Platz; nichts springt hin und her.

**Blocked by:** 13 (Suche und Filter), 22 (Bedienkomfort)

**Status:** needs-info

- [ ] Lupe in der Kopfleiste neben dem „+“, mit Beschriftung für Screenreader und Tooltip (inkl. Hinweis auf „/“)
- [ ] Suchfeld standardmäßig zu; Lupe und „/“ öffnen es und fokussieren das Feld; Esc schließt ein leeres Feld
- [ ] Ist eine Suche aktiv (q in der URL), ist das Feld offen bzw. die Suche als Chip sichtbar, damit nichts „versteckt“ filtert
- [ ] Lupe auf anderen Seiten (Detailseite, Eingang, Einstellungen …) führt zur Bibliothek mit geöffneter Suche
- [ ] Ansicht-Umschalter und Kachelgröße an festem Platz: die Kachelgröße bleibt in der Listenansicht stehen (deaktiviert bzw. ohne Wirkung) statt zu verschwinden; Hilfetext und Leisten ändern ihre Höhe nicht
- [ ] Beim Wechsel bleibt die Scrollposition oben am Inhalt, kein Flackern durch nachladende Bilder (Platz für Kachelbilder ist reserviert)
- [ ] SPEC (DE + EN) ergänzen: Kopfleiste mit Lupe
- [ ] Tests: Lupe vorhanden, Suche per URL offen, Wechsel Kacheln/Liste behält die Bedienelemente

## Open questions

1. ~~Wo öffnet sich die Suche?~~ Entschieden: als Leiste über dem Raster wie bisher, standardmäßig eingeklappt; die Lupe im Header klappt sie auf.
2. Gehen die Filter (Hersteller, Format, Ebenen, nur mit Hinweisen) mit der Suche zusammen auf und zu, oder bleiben sie sichtbar? **Noch zu klären**. Vorschlag von Claude: mit der Suche zusammen auf- und zuklappen; aktive Filter bleiben als Chips immer sichtbar. Vor der Umsetzung nochmal fragen.

## Comments

**2026-12-08:** Wish of the user after testing ticket 22: "Suche ist default nicht angezeigt, wird aber mit einem Klick auf den Such-Button geöffnet, evtl. oben in den Header neben das Plus-Icon eine Lupe." And: "Wenn ich von Kachel auf Liste ändere, springt alles hin und her wegen der Kachel-Einstellung." Cause found in 22: the tile size select is rendered only in grid view (`@if ($libraryView === Grid)` in resources/views/livewire/library.blade.php), so the controls row changes width/position on every switch.

**2026-12-08 (decision):** The search opens as the bar above the grid (as today), collapsed by default; the magnifier in the header expands it and focuses the field. Not a field inside the header.

**2026-12-08:** Filters (question 2) left open on purpose; ask again before implementing. Everything else in this ticket is clear.
