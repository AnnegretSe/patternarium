# 27: Suche über die Lupe im Header, ruhiger Wechsel Kacheln/Liste

**What to build:** Die Suche ist nicht mehr dauerhaft über dem Raster zu sehen. In der Kopfleiste steht neben dem „+“ eine Lupe; ein Klick darauf (oder „/“) öffnet das Suchfeld und setzt den Cursor hinein. Beim Wechsel zwischen Kacheln und Liste bleiben die Bedienelemente an ihrem Platz; nichts springt hin und her.

**Blocked by:** 13 (Suche und Filter), 22 (Bedienkomfort)

**Status:** ready-for-agent

- [x] Lupe in der Kopfleiste neben dem „+“, mit Beschriftung für Screenreader und Tooltip (inkl. Hinweis auf „/“)
- [x] Suchfeld standardmäßig zu; Lupe und „/“ öffnen es und fokussieren das Feld; Esc schließt ein leeres Feld
- [x] Ist eine Suche aktiv (q in der URL), ist das Feld offen bzw. die Suche als Chip sichtbar, damit nichts „versteckt“ filtert
- [x] Lupe auf anderen Seiten (Detailseite, Eingang, Einstellungen …) führt zur Bibliothek mit geöffneter Suche
- [x] Ansicht-Umschalter und Kachelgröße an festem Platz: die Kachelgröße bleibt in der Listenansicht stehen (deaktiviert bzw. ohne Wirkung) statt zu verschwinden; Hilfetext und Leisten ändern ihre Höhe nicht
- [x] Beim Wechsel bleibt die Scrollposition oben am Inhalt, kein Flackern durch nachladende Bilder (Platz für Kachelbilder ist reserviert)
- [x] SPEC (DE + EN) ergänzen: Kopfleiste mit Lupe
- [x] Tests: Lupe vorhanden, Suche per URL offen, Wechsel Kacheln/Liste behält die Bedienelemente

## Open questions

1. ~~Wo öffnet sich die Suche?~~ Entschieden: als Leiste über dem Raster wie bisher, standardmäßig eingeklappt; die Lupe im Header klappt sie auf.
2. ~~Gehen die Filter mit der Suche zusammen auf und zu?~~ Entschieden: Mischung. Die Lupe im Header öffnet die Suche und klappt die Filter automatisch mit auf. Zusätzlich gibt es in der Leiste über dem Raster ein eigenes Filter-Icon, das die Filter unabhängig von der Suche ein- und ausblendet.

## Comments

**2026-12-08:** Wish of the user after testing ticket 22: "Suche ist default nicht angezeigt, wird aber mit einem Klick auf den Such-Button geöffnet, evtl. oben in den Header neben das Plus-Icon eine Lupe." And: "Wenn ich von Kachel auf Liste ändere, springt alles hin und her wegen der Kachel-Einstellung." Cause found in 22: the tile size select is rendered only in grid view (`@if ($libraryView === Grid)` in resources/views/livewire/library.blade.php), so the controls row changes width/position on every switch.

**2026-12-08 (decision):** The search opens as the bar above the grid (as today), collapsed by default; the magnifier in the header expands it and focuses the field. Not a field inside the header.

**2026-12-08:** Filters (question 2) left open on purpose; ask again before implementing. Everything else in this ticket is clear.

**2026-12-08 (decision, question 2):** Mix. Header magnifier opens the search and expands the filters with it. A separate filter icon in the controls row above the grid toggles the filters independently of the search.

**2026-12-08 (implemented):** Magnifier = `<x-search-button>` in the header (link to `/?search=1`; on the library it dispatches `open-search` instead). Open state lives in Livewire properties `searchOpen`, `filtersOpen`, `filtersWithSearch` (changed client-side via `$wire`, so re-renders never collapse anything). Controls row (Filters button left, view + tile size right) is rendered whenever patterns exist or a filter is active; tile size is disabled in the list view with the note "nur bei Kacheln". Tile images already reserve their 3:4 space. The `/` kbd inside the search field was removed; the shortcut is named in the magnifier tooltip.

**2026-12-08 (user feedback after testing):** A second click on the magnifier closes the search again (and the filters, if the search opened them); `/` still only opens. The filters sit below the search field instead of next to it.
