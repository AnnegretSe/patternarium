# 04: Status eines Musters (will ich machen, in Arbeit, fertig)

**What to build:** Ich halte bei jedem Muster fest, wie weit ich damit bin: *will ich machen*, *in Arbeit* oder *fertig*. Ohne Eintrag ist es einfach Teil der Sammlung. Auf der Detailseite schalte ich den Status mit einem Klick um. In der Bibliothek sehe ich ihn als kleines Zeichen auf der Kachel und als Spalte in der Listenansicht (SPEC: Datenmodell, „Release 2: Metadaten“).

**Blocked by:** –

**Status:** ready-for-agent

- [ ] Migration: `patterns.status` (nullable), PHP-Enum `want_to_make`, `in_progress`, `done`
- [ ] Formular „Bearbeiten“ (und „Anlegen“): Status auswählbar, leer erlaubt
- [ ] Detailseite: Status im Kopfbereich unter dem Hersteller, direkt umschaltbar (ohne Formular), auch zurück auf leer
- [ ] Kachel: kleines Status-Zeichen (Lesezeichen = will ich machen, Nadel mit Faden = in Arbeit, Häkchen = fertig) als eigene einfarbige SVGs; ohne Status kein Zeichen; mit Textalternative
- [ ] Listenansicht: Spalte „Status“
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Hell und dunkel, WCAG AA, nur Theme-Tokens
- [ ] Tests (Enum, Speichern, Umschalten auf der Detailseite, Anzeige in Kachel und Liste)

## Comments

**2026-12-12:** Decided in the metadata interview: three values plus empty, no "times made" counter (use comments for that). Status shows on the tile; difficulty does not (keeps tiles calm).
