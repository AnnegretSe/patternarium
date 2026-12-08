# 19: Mögliche Dubletten

**What to build:** Haben zwei Muster eine gleiche Datei oder einen sehr ähnlichen Titel beim selben Hersteller, zeigen beide den Hinweis „mögliche Dublette“ mit Link auf das jeweils andere. Beim Hochladen über „+ → Muster“ warnt die App schon vorher.

**Blocked by:** 18 (Hinweise und Nacharbeiten)

**Status:** done

- [x] Regel possible_duplicate bezieht sich auf ein konkretes anderes Muster
- [x] Ausblenden gilt pro Paar; eine neue mögliche Dublette ergibt einen neuen Hinweis
- [x] Warnung beim Upload mit Link, Datei behalten oder entfernen
- [x] Tests für Prüfsumme, Titelähnlichkeit und Ausblenden pro Paar

## Comments

**2026-12-07 (implementation):**
- Rule App\Hints\Rules\PossibleDuplicate: other patterns sharing a checksum, plus patterns of the same manufacturer whose titles are equal after folding case/umlauts/punctuation, or differ by at most 2 edits when both are at least 8 characters ("Wickelkleid Mila"/"Mia" yes, "Lotte"/"Lotta" no).
- HintChecker::refresh() also refreshes the patterns hints point at (before and after), so both sides get/lose the hint. Deleting a pattern removes the other's hint via the FK cascade.
- PatternHint::dismiss()/restore() act on the pair (this hint and the mirror hint of the other pattern). A third duplicate is a new visible hint.
- Hints show "Mögliche Dublette: <link>" (components/hint-label).
- Pattern form: each new upload is hashed; a row below it warns "Diese Datei gibt es schon in „…“" (link opens in a new tab so the form stays) with Behalten / Wieder entfernen. Edit form ignores the pattern's own files.
