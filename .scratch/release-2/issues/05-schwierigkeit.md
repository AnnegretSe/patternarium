# 05: Schwierigkeit eines Musters (Garnrollen)

**What to build:** Ich trage bei jedem Muster die Schwierigkeit ein: *Anfänger*, *Fortgeschritten* oder *Profi*. Ob ich sie aus der Anleitung übernehme oder selbst einschätze, bleibt mir überlassen. Angezeigt wird sie als 1–3 Garnrollen mit der Bezeichnung (SPEC: Datenmodell, „Release 2: Metadaten“).

**Blocked by:** –

**Status:** done

- [x] Migration: `patterns.difficulty` (nullable), PHP-Enum `beginner`, `intermediate`, `advanced`
- [x] Formular „Bearbeiten“ (und „Anlegen“): Schwierigkeit auswählbar, leer erlaubt
- [x] Garnrollen-Darstellung als wiederverwendbare Blade-Komponente (eigenes einfarbiges SVG; 1–3 gefüllte Rollen, Rest angedeutet; Bezeichnung als Text, nicht nur Symbol)
- [x] Detailseite: Schwierigkeit im Kopfbereich unter dem Hersteller (neben dem Status aus 04)
- [x] Listenansicht: Spalte „Schwierigkeit“ (Garnrollen); nicht auf der Kachel
- [x] Bezeichnungen in lang/de und lang/en
- [x] Hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests (Enum, Speichern, Anzeige Detailseite und Liste, keine Anzeige auf der Kachel)

## Comments

**2026-12-12:** Decided in the metadata interview: three levels (mix of "three words" and "spools" — the user wants the words plus the spool display).

**2026-12-12 (implemented):** Enum `App\Enums\Difficulty` (with `spools()`), migration `add_difficulty_to_patterns_table`, lang files `difficulty.php`. Spools: `<x-difficulty-spools>` plus `<x-icons.spool-small>` (filled copper, empty spools hinted at ink/35; aria-hidden, the label is always text). Form: radio group `<x-pattern-form.difficulty>` with "Keine Angabe" as its own option, after the tags. Detail page: under the manufacturer (`data-pattern-difficulty`), label visible. List column: spools only, label as sr-only text plus tooltip, to keep the column narrow. Tests: tests/Feature/DifficultyTest.php.
