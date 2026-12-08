# 13: Suche und Filter

**What to build:** Mit „/“ springe ich in die Suche und finde Muster über Titel, Hersteller und Tags. Zusätzlich filtere ich nach Hersteller und – beim Nähen – nach Format (z. B. „hat Beamer-Datei“) und Ebenen. Filter lassen sich kombinieren und als Chips entfernen.

**Blocked by:** 03 (Dateien zu einem Muster hinzufügen), 07 (Hersteller), 11 (Tags)

**Status:** done

- [x] Volltextsuche über Titel, Hersteller, Tags (Groß-/Kleinschreibung egal, Umlaute korrekt)
- [x] Filter Hersteller; Format und Ebenen nur bei Nähen sichtbar
- [x] Kombination mit Bibliothek, Kategorie und Tag
- [x] Aktive Filter als Chips (patina), einzeln entfernbar
- [x] Tests für Suche und Filterkombinationen

## Comments

**2026-12-07 (implementation, in parallel with ticket 12):**
- Search: SQL function fold() registered on every SQLite connection (App\Support\SearchText, on ConnectionEstablished): Unicode case folding, so "ÄRMEL" finds "Ärmel" and "strasse" finds "Straße". Every word must match title, manufacturer or a tag name (either language); % and _ are literal.
- All filters are #[Url] properties of Library (category, tag, q, manufacturer, format, layers=1): bookmarkable, invalid values ignored. Format and layers only apply and show when the library is sewing (with "all" they are ignored, as the spec says).
- Filter bar above the grid: search (live, debounced; "/" focuses it unless typing elsewhere), manufacturer (only those of the shown library), format ("Hat Datei im Format"), "mit Ebenen". Active filters as patina chips, each removable, plus "Alle Filter entfernen" from two chips on.
- Sidebar category links and tag chips keep the other filters (Library::urlWith()).
- The search box lives on the library page, not in the header; "/" works there.
