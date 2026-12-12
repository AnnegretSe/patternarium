# 05: Schwierigkeit eines Musters (Garnrollen)

**What to build:** Ich trage bei jedem Muster die Schwierigkeit ein: *Anfänger*, *Fortgeschritten* oder *Profi*. Ob ich sie aus der Anleitung übernehme oder selbst einschätze, bleibt mir überlassen. Angezeigt wird sie als 1–3 Garnrollen mit der Bezeichnung (SPEC: Datenmodell, „Release 2: Metadaten“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Migration: `patterns.difficulty` (nullable), PHP-Enum `beginner`, `intermediate`, `advanced`
- [ ] Formular „Bearbeiten“ (und „Anlegen“): Schwierigkeit auswählbar, leer erlaubt
- [ ] Garnrollen-Darstellung als wiederverwendbare Blade-Komponente (eigenes einfarbiges SVG; 1–3 gefüllte Rollen, Rest angedeutet; Bezeichnung als Text, nicht nur Symbol)
- [ ] Detailseite: Schwierigkeit im Kopfbereich unter dem Hersteller (neben dem Status aus 04)
- [ ] Listenansicht: Spalte „Schwierigkeit“ (Garnrollen); nicht auf der Kachel
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Hell und dunkel, WCAG AA, nur Theme-Tokens
- [ ] Tests (Enum, Speichern, Anzeige Detailseite und Liste, keine Anzeige auf der Kachel)

## Comments

**2026-12-12:** Decided in the metadata interview: three levels (mix of "three words" and "spools" — the user wants the words plus the spool display).
