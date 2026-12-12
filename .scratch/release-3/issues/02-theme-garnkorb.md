# 02: Drittes Theme „Garnkorb“

**What to build:** Ein drittes, in den Einstellungen wählbares Design „Garnkorb“: weich und gemütlich, Lavendel & Mint, runde Formen, dezente Strick- und Häkelmotive, hell und dunkel (SPEC: Gestaltung, „Drittes Theme Garnkorb“).

**Blocked by:** – (die Design-Auswahl aus Release 2, Ticket 03, ist in main)

**Status:** ready-for-agent

Vorlage: Wegwerf-Prototyp `/tmp/claude-1000/s/749272663202/scratchpad/proto/garnkorb.html`, Variante „Lavendel & Mint“ mit Strickstruktur (nur lokal, nicht im Repo).

- [ ] `DesignStyle` um `garnkorb` erweitern; Auswahl „Design: Steampunk · Atelier · Garnkorb“
- [ ] Garnkorb-Tokens hell/dunkel/system auf die bestehenden Tokens abbilden: Akzent-Fläche Lavendel #B8A6E0 mit dunkler Schrift #231C3A (auch im Dunkelmodus), zweite Wollfarbe Mint #A8DCC8, Akzent-Linie hell #7B66B5, dunkel #B8A6E0; übrige Werte aus dem Prototyp
- [ ] Nunito (lokal über @fontsource) für Überschriften, Logo und Kacheltitel; Text Source Sans 3
- [ ] Logo-Symbol Wollknäuel; Trennlinie als Maschenreihe (kleine „V“) statt der Steppnaht
- [ ] Stark gerundete Ecken, Knöpfe als Pillen, weicher Schatten an Kacheln und Panels; keine Steampunk-Verzierungen
- [ ] Leichte Strickstruktur im Hintergrund, abschaltbar über dieselbe Einstellung wie die Papierstruktur (Bezeichnung passend zum Design)
- [ ] Bedeutungstragende Icons bleiben
- [ ] WCAG AA hell und dunkel; Kontrast-Test deckt alle sechs Kombinationen ab
- [ ] Bezeichnungen in lang/de und lang/en; SPEC (DE + EN) bei Abweichungen nachziehen
- [ ] Tests (Auswahl speichern, `data-style="garnkorb"`, Kontrast, keine Steampunk-Verzierungen aktiv)

## Comments

**2026-12-08:** The user liked the proposal "Garnkorb" as well: "das wäre evtl. etwas für Release 3". Release 2 gets "Atelier".

**2026-12-12:** Planned with the user: character (b) "own subtle motifs"; from three palettes the user chose lavender & mint with knit texture.
