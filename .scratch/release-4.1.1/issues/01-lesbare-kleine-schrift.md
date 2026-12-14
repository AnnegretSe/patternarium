# 01: Kleine Texte in gut lesbarer Schrift

**What to build:** Patch-Release 4.1.1. Die verzierte Steampunk-Schrift „IM Fell English SC“ (Kapitälchen mit alten Formen) wurde als schwer lesbar gemeldet. Sie bleibt nur dort, wo sie groß steht und Charakter gibt (Logo, Seitenüberschriften, Titel auf Detail- und Anmeldeseite); kleine Texte bekommen die gut lesbare Schrift Source Sans 3. Keine neue Einstellung; eine Umschaltung „verziert / gut lesbar“ wäre erst 4.2, falls es danach noch stört.

**Blocked by:** –

**Status:** ready-for-agent

- [x] Kacheltitel (`components/pattern-tile.blade.php`, h2 mit 1.05rem) in der Fließtextschrift, halbfett; gilt für alle Designs gleich lesbar (Atelier ist schon sans, Garnkorb Nunito prüfen)
- [x] Kleine Überschriften ohne `font-sans` (z. B. „Dateien“-Schild im Formular `text-lg`, h3 in Daten und Personen) auf die Fließtextschrift
- [x] Schwelle festlegen und dokumentieren: verziert nur ab etwa `text-2xl`; die Abschnittsschilder `label-plate text-xl` (Einstellungen, Detailseite) beim Umsetzen anhand von Screenshots mit dem User entscheiden
- [x] Anfangsbuchstaben in Personen-Kreisen dürfen verziert bleiben (einzelner großer Buchstabe)
- [x] SPEC „Gestaltung → Schrift“ bzw. „Design → Typography“ (DE + EN) nachziehen
- [x] Screenshots neu erzeugen (`npm run screenshots`), Doku prüfen
- [x] Tests: z. B. Kacheltitel trägt die Fließtextschrift; bestehende Design-Tests (Steampunk, Atelier, Garnkorb) grün

## Comments

**2026-12-14:** Feedback to the user: the font is not easy to read. Decision of the user: fix it as 4.1.1 (decorative font only where it is large), no font switch for now; a switch would be 4.2.

**2026-12-14:** Implemented on feature/r4.1.1-01-readable-font: CSS class `heading-plain` (steampunk only: Source Sans 3, 600; Atelier is sans already, Garnkorb keeps the readable Nunito). Used on the tile title (`data-tile-title`), the "Dateien" plate in the form and the small h3 in data and people. Section plates `label-plate text-xl` stay decorative for now (short single words, readable in the screenshots).

**2026-12-14:** Decision of the user after a side-by-side comparison: section plates stay decorative; only the actual text (tile titles, small headings) needed the readable font.
