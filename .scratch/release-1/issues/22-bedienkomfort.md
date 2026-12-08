# 22: Bedienkomfort

**What to build:** Ich stelle die Kachelgröße ein, wechsle in eine kompakte Listenansicht, navigiere und wähle mit der Tastatur im Raster. Leere Zustände zeigen eine kleine Illustration. Animationen sind kurz, respektieren reduzierte Bewegung, und die Papierstruktur im Hintergrund lässt sich abschalten.

**Blocked by:** 02 (Umschalter für die Bibliothek und „Alle“)

**Status:** done

- [x] Kachelgröße und Ansicht (Raster/Liste) gemerkt
- [x] Pfeiltasten-Navigation, Enter öffnet, Mehrfachauswahl per Tastatur
- [x] Illustrationen für leere Zustände (Garnrolle, Nadelkissen)
- [x] prefers-reduced-motion beachtet; Hintergrundstruktur abschaltbar
- [x] WCAG-AA-Kontraste in hell und dunkel geprüft

## Comments

**2026-12-08 (decision):** Multi-select in the library leads to a bulk bar: add category (only when all selected patterns are of one library), add tag, set manufacturer (empty removes it). Deliberately no bulk delete (no recycle bin). Agreed with the user.

**2026-12-08 (implementation):**
- Tile size (small/medium/large) and view (grid/list) in Library, remembered in unencrypted cookies `tile_size` and `library_view` (App\Enums\TileSize, LibraryView). Paper texture: cookie `texture` (App\Support\PaperTexture), switch in the settings, `data-texture` on <html>, linen made of CSS gradients in the ink colour.
- Keyboard: resources/js/pattern-grid.js (Alpine `patternGrid`): arrows (columns read from the layout), Home/End, Enter opens, Space toggles, Ctrl/Cmd+click selects instead of opening, Esc clears. Selection lives in Livewire (`selected`), pruned to visible patterns on every render; selected tiles get a dashed copper outline (stitch line).
- Empty states: <x-empty-state icon="spool|pincushion">, new pincushion icon; library, filtered library, inbox, "Nacharbeiten".
- Reduced motion: transitions/animations off, endless animations get one iteration (the gear no longer flickers).
- WCAG AA: measured all token combinations. Fixed in light mode: text-ink/60 → /75, control borders border-ink/20 → /55 (3:1), button hover on copper → copper ring, link hover copper → patina, "geraten" as an amber badge. Guarded by tests (token contrasts read from app.css; forbidden classes in views).
