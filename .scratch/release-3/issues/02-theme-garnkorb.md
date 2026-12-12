# 02: Drittes Theme „Garnkorb“

**What to build:** Ein drittes, in den Einstellungen wählbares Design „Garnkorb“: weich und gemütlich, Lavendel & Mint, runde Formen, dezente Strick- und Häkelmotive, hell und dunkel (SPEC: Gestaltung, „Drittes Theme Garnkorb“).

**Blocked by:** – (die Design-Auswahl aus Release 2, Ticket 03, ist in main)

**Status:** done

Vorlage: Wegwerf-Prototyp `/tmp/claude-1000/s/749272663202/scratchpad/proto/garnkorb.html`, Variante „Lavendel & Mint“ mit Strickstruktur (nur lokal, nicht im Repo).

- [x] `DesignStyle` um `garnkorb` erweitern; Auswahl „Design: Steampunk · Atelier · Garnkorb“
- [x] Garnkorb-Tokens hell/dunkel/system auf die bestehenden Tokens abbilden: Akzent-Fläche Lavendel #B8A6E0 mit dunkler Schrift #231C3A (auch im Dunkelmodus), zweite Wollfarbe Mint #A8DCC8, Akzent-Linie hell #7B66B5, dunkel #B8A6E0; übrige Werte aus dem Prototyp
- [x] Nunito (lokal über @fontsource) für Überschriften, Logo und Kacheltitel; Text Source Sans 3
- [x] Logo-Symbol Wollknäuel; Trennlinie als Maschenreihe (kleine „V“) statt der Steppnaht
- [x] Stark gerundete Ecken, Knöpfe als Pillen, weicher Schatten an Kacheln und Panels; keine Steampunk-Verzierungen
- [x] Leichte Strickstruktur im Hintergrund, abschaltbar über dieselbe Einstellung wie die Papierstruktur (Bezeichnung passend zum Design)
- [x] Bedeutungstragende Icons bleiben
- [x] WCAG AA hell und dunkel; Kontrast-Test deckt alle sechs Kombinationen ab
- [x] Bezeichnungen in lang/de und lang/en; SPEC (DE + EN) bei Abweichungen nachziehen
- [x] Tests (Auswahl speichern, `data-style="garnkorb"`, Kontrast, keine Steampunk-Verzierungen aktiv)

## Comments

**2026-12-08:** The user liked the proposal "Garnkorb" as well: "das wäre evtl. etwas für Release 3". Release 2 gets "Atelier".

**2026-12-12:** Planned with the user: character (b) "own subtle motifs"; from three palettes the user chose lavender & mint with knit texture.

**2026-12-12:** Done. Garnkorb tokens map onto the existing ones like Atelier (brass = lavender fill with #231C3A text in both modes, copper = accent line, patina = accent text); garnkorb-only values are `--theme-wool` (mint) and `--theme-knit` (the texture SVG). Colour adjustment: light-mode accent text is #6B56A5 instead of #7B66B5 (4.4:1 on the background, below AA); #7B66B5 stays as accent line. Because lavender as a line or icon is below 3:1 on light grounds, `border-brass` and `text-brass` are drawn in the accent line colour in Garnkorb; fills stay lavender. Mint is used for format badges (pills with dark text) and placeholder/pending tile covers. Buttons and button-like links are pills, other corners 1rem, panels and header 1.2rem with a soft shadow. Decision on the texture setting: one setting, named per design ("Papierstruktur/Strickstruktur im Hintergrund"), hidden in Atelier. The contrast test covers all six combinations plus the mint fills. Not checked in a real browser (no headless browser in the worktree); a visual pass by the user is still open. SPEC (DE + EN) got the value table and the deviations.
