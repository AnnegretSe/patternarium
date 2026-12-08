# 28: Redesign der Detailseite

**What to build:** Die Detailseite eines Musters bekommt ein neues Layout. Wie genau, wird zu Beginn der Umsetzung mit dem User geklärt (Aufbau, Reihenfolge der Bereiche, Gewichtung von Cover, Dateien, Galerie, Kommentaren, Tags und Hinweisen).

**Blocked by:** 25 (Tags auf der Detailseite)

**Status:** ready-for-agent

- [x] Vor der Umsetzung: Ziel und Aufbau mit dem User klären (eine Frage nach der anderen)
- [x] Neues Layout umgesetzt, alle bisherigen Funktionen der Detailseite bleiben erreichbar
- [x] Hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests der Detailseite angepasst und grün

## Comments

**2026-12-08:** Wish of the user after ticket 25: "Redesign Detailseite, wie genau wird dann bei der Umsetzung geklärt." Nothing decided yet; do not guess the layout.

**2026-12-08 (decisions, interview):**
- Header order: title, manufacturer, then the "Bearbeiten" button.
- Tags a bit larger and higher up, above the hints.
- Hints ("Nacharbeiten") collapsible, collapsed by default, the summary shows how many open points there are.
- "Löschen" moves to the very bottom of the page, inconspicuous, with the same confirmation as today.
- Library and categories together as a slim line above the title ("Nähen · Oberteile → Blusen"); every category stays a link into the library; several categories side by side in that line.
- Cover stays on the left, somewhat larger (about a third of the width); a click enlarges it like the gallery images.
- Sections below the header: files → comments → images, then the inconspicuous delete at the very bottom.

**2026-12-08 (implemented):** Layout as decided above; hints open state in Livewire property `hintsOpen` (survives re-renders, e.g. "Ausblenden"). New tests in tests/Feature/PatternDetailLayoutTest.php. SPEC (DE + EN) table row "Detailseite" updated.
