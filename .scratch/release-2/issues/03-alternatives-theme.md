# 03: Alternatives Theme „Atelier“, in den Einstellungen wählbar

**What to build:** Neben Steampunk gibt es ein zweites Theme „Atelier“: ruhig und modern, viel Weiß bzw. Anthrazit, Akzentfarbe Pflaume, schlichte Sans, keine Verzierungen. Ich wähle es in den Einstellungen unabhängig vom Farbmodus (SPEC: Gestaltung, „Zweites Theme Atelier“).

**Blocked by:** 02 (Steampunk-Design; Atelier schaltet dessen Verzierungen über `data-style` ab)

**Status:** ready-for-agent

Vorlage: Wegwerf-Prototyp `/tmp/claude-1000/s/749272663202/scratchpad/proto/atelier.html`, Variante „Pflaume wie hell“ mit Logo „Garnrolle“ (nur lokal, nicht im Repo).

- [ ] Einstellung „Design“ (`steampunk` | `atelier`, Standard `steampunk`) als Enum, gespeichert über die Preferences-Schnittstelle aus Ticket 12 (pro Person bzw. Cookie); setzt `data-style` auf `<html>` (App-Layout und Anmeldeseite)
- [ ] Einstellungsseite: Auswahl „Design“ neben dem Farbmodus; Wechsel ohne Neuladen wie beim Farbmodus
- [ ] Atelier-Tokens für hell, dunkel und `system` laut SPEC-Tabelle auf die bestehenden Tokens abbilden (z. B. `brass` → Akzent-Fläche, `on-brass` → Weiß, `patina` → Akzent-Text, `copper`/Linien → Akzent-Linie, `brass-hi`/`brass-lo` → ohne Glanz)
- [ ] Überschriften, Logo und Kacheltitel in Source Sans 3 (fett); IM Fell nur im Steampunk-Theme
- [ ] Logo-Symbol: Garnrolle als einfarbige Linienzeichnung statt der Nähmaschine
- [ ] Alle Verzierungen aus: Nieten, Rahmen, Metallglanz, Schubladenschilder, Ornamente, Messingschiene, Papierstruktur. Kacheln und Panels flach mit feinen Linien.
- [ ] Bedeutungstragende Icons bleiben (Bibliotheken, Status, Stecknadel, Garnrollen)
- [ ] Beide Themes hell und dunkel mit WCAG AA; Kontrast-Test deckt alle vier Kombinationen ab
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Tests (Einstellung speichern pro Person und im Cookie, `data-style` gesetzt, Kontrast Atelier hell/dunkel, keine Verzierungs-Klassen aktiv)

## Comments

**2026-12-08:** Wish of the user: "für Release 2 ein alternatives Theme, welches man in den Optionen auswählen kann". The user chose "Atelier"; "Garnkorb" is planned for release 3.

**2026-12-12 (interview A1–A3 with prototype):**
- **Scope:** the full counterpart (no decoration at all), not just a different palette.
- **Accent colour:** plum. The user found a light green accent in dark mode unpleasant to look at. So fills keep the light-mode plum in dark mode, text uses the normal text colour, and lines use a slightly lighter plum (#9A5F88) to reach 3:1.
- **Logo symbol:** a thread spool.
- **Theme choice:** independent of the colour mode. It is stored per person while the login is on, otherwise in the browser.
