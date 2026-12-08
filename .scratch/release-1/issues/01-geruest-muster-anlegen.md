# 01: Gerüst: Muster anlegen und als Kachel sehen

**What to build:** Die App startet lokal und zeigt eine leere Bibliothek im Theme (Leinen/Messing, hell und dunkel). Über den „+“-Knopf in der Kopfleiste → „Muster“ lege ich ein Muster mit Bibliothek (Nähen/Stricken/Häkeln) und Titel an; es erscheint als Kachel mit neutralem Platzhalter im Raster.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Laravel-Projekt mit SQLite, Livewire, Tailwind (lokal gebaut via Vite) und Pest; `php artisan test` und Pint laufen grün
- [x] Theme-Tokens aus docs/SPEC.md (Farben hell/dunkel) als CSS-Variablen, in Tailwind eingebunden; Modus folgt dem System, in den Einstellungen festlegbar
- [x] Schriften lokal über @fontsource (Serif für Überschriften, Sans für Text, Mono für Maße); keine externen Requests (Test prüft gerendertes HTML auf externe URLs)
- [x] Alle UI-Texte über lang/de (lang/en angelegt)
- [x] „+“-Menü in der Kopfleiste; vorerst nur der Eintrag „Muster“ aktiv
- [x] Muster hat Bibliothek (craft: sewing | knitting | crochet, erweiterbares Enum) und Titel (Pflicht); Validierung mit Fehlermeldung
- [x] Raster zeigt Kacheln mit Platzhalter und Titel; leerer Zustand bei 0 Mustern
- [x] Feature-Tests für Anlegen, Validierung und Anzeige

## Comments

**2026-12-07 (implementation):**
- Stack: Laravel 13, Livewire 4 (class-based components), Pest 5, Tailwind 4 via Vite; Bunny fonts removed from the skeleton.
- Contrast: dark-mode `ink` on `brass` failed WCAG AA (1.84:1). Decision: new token `on-brass` (light #2B2420, dark #2A211B) and dark `oxblood` lightened to #E3827A. SPEC.md / SPEC.en.md updated.
- Theme mode is stored per browser in an unencrypted `theme` cookie (system | light | dark), rendered server-side as `data-theme` on `<html>` to avoid a flash.
- "+" menu: only "Muster" active; the other four entries are shown disabled ("Folgt später").
- No library preselection yet (library switcher is ticket 02), so the library is a required choice in the form.
