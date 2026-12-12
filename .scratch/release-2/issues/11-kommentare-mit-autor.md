# 11: Kommentare mit Autor

**What to build:** Bei jedem Kommentar steht, wer ihn geschrieben hat. Kommentare von vor dem Login gehören der Standardperson. Kommentare entfernter Personen bleiben stehen und zeigen „ehemalige Person“ (SPEC: Datenmodell `comments`, „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** ready-for-agent

- [ ] Migration: `comments.user_id` (nullable, beim Entfernen der Person auf null); bestehende Kommentare der Standardperson zuordnen
- [ ] Neue Kommentare bekommen die aktuelle Person (`CurrentUser`)
- [ ] Anzeige des Namens am Kommentar nur bei aktivem Login (ohne Login wie bisher, ohne Namen)
- [ ] Ohne Person: „ehemalige Person“ / "former person"
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Tests (Autor gespeichert, Anzeige mit und ohne Login, entfernte Person)

## Comments

**2026-12-12:** Decided in the login interview (L6): comments of removed people stay, because they are often useful notes on the pattern.
