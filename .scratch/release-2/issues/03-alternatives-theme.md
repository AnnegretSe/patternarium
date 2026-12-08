# 03: Alternatives Theme „Atelier“, in den Einstellungen wählbar

**What to build:** Neben dem Standard-Look (Nähzimmerschrank mit Steampunk, siehe 02) gibt es ein zweites Theme, das man in den Einstellungen auswählt. Hell und dunkel gibt es für jedes Theme; die Wahl wird wie der Farbmodus im Browser gemerkt.

**Blocked by:** 02 (Design-Update), damit beide Themes auf demselben Token-Satz aufbauen

**Status:** needs-info

- [ ] Mit dem User klären, wie weit „Atelier“ geht (nur Farben oder auch Schriften und Motive), Akzentfarbe
- [ ] Theme-Wahl in den Einstellungen, getrennt vom Farbmodus (System / hell / dunkel); gemerkt per Cookie wie `theme`
- [ ] Umsetzung nur über Theme-Tokens (eigenes Attribut auf `<html>`, z. B. `data-style`, neben `data-theme` für hell/dunkel); Schriften lokal über @fontsource
- [ ] Beide Themes hell und dunkel mit WCAG AA (Kontrast-Test deckt alle Kombinationen ab)
- [ ] SPEC (DE + EN), Abschnitt „Gestaltung“, und Sprachdateien (DE + EN)

## Proposals (by Claude, 2026-12-08)

1. **Blaupause:** technische Zeichnung, tiefblaues Papier, weiße Linien und Raster, Mono-Schrift für Beschriftungen. Passt zum Konstruieren von Schnitten.
2. **Schneidematte:** dunkelgrüne Schneidematte mit Zentimeter-Raster, gelbe und weiße Linien, Schneiderkreide-Akzente. Kräftig und gut lesbar.
3. **Atelier:** ruhig und modern, viel Weiß bzw. Anthrazit, eine Akzentfarbe (z. B. Petrol), schlichte Sans. Das sachliche Gegenstück zum Steampunk, gut für große Sammlungen.
4. **Garnkorb:** weich und warm, Pastell- und Wollfarben, runde Formen, Strick- und Häkelmotive.

## Comments

**2026-12-08:** Wish of the user: "für Release 2 ein alternatives Theme, welches man in den Optionen auswählen kann, ich nehme gerne Vorschläge an."

Today `data-theme` on `<html>` holds the colour mode (system/light/dark, App\Enums\Theme, cookie `theme`); a second theme needs its own attribute so the two choices combine.

**2026-12-08 (decision):** The user chose **Atelier** for release 2. **Garnkorb** is planned as a further theme for release 3 (.scratch/release-3/issues/02-theme-garnkorb.md).
