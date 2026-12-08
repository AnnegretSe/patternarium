# 02: Umschalter für die Bibliothek und „Alle“

**What to build:** Oben wähle ich Nähen · Stricken · Häkeln · Alle; das Raster zeigt nur passende Muster. Bei „Alle“ trägt jede Kachel das Icon ihrer Bibliothek. Die App merkt sich meine letzte Wahl; beim allerersten Start ist „Alle“ gewählt. Im „+“-Menü ist die gewählte Bibliothek vorbelegt; bei „Alle“ muss ich sie wählen.

**Blocked by:** 01 (Gerüst: Muster anlegen und als Kachel sehen)

**Status:** done

- [x] Umschalter filtert das Raster
- [x] Eigene einfarbige SVG-Icons für Nähen, Stricken, Häkeln; auf Kacheln bei „Alle“ sichtbar
- [x] Letzte Auswahl bleibt über Seitenaufrufe erhalten; Standard „Alle“
- [x] Anlegen-Maske ist mit der gewählten Bibliothek vorbelegt, bei „Alle“ Pflichtauswahl
- [x] Tests für Filterung, Vorbelegung und gemerkte Auswahl

## Comments

**2026-12-07 (implementation):**
- Selection is remembered per browser in an unencrypted `library` cookie (sewing | knitting | crochet | all), like the theme. Unknown or missing value = "Alle".
- Switcher sits in the header (Livewire component `LibrarySwitcher`); choosing a library always navigates to the library grid.
- Library icons are drawn as own monochrome SVGs in `components/craft-icon.blade.php`; shown on tiles only in "Alle" and in the switcher buttons.
