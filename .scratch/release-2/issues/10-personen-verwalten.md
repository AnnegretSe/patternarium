# 10: Personen verwalten

**What to build:** Als verwaltende Person lege ich unter Einstellungen → Personen weitere Personen an, benenne sie um, setze ihr Passwort zurück, entferne sie oder übertrage die Verwaltung an eine andere Person. Jede Person ändert dort selbst ihren Namen und ihr Passwort (SPEC: „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** ready-for-agent

- [ ] Verwaltende Person: Person anlegen (Name, Startpasswort), umbenennen, Passwort zurücksetzen
- [ ] Person entfernen mit Rückfrage: ihre Statuswerte werden gelöscht, ihre Kommentare bleiben (Autor „ehemalige Person“, siehe Ticket 11)
- [ ] Die verwaltende Person kann sich nicht selbst entfernen; erst die Verwaltung übertragen (mit Rückfrage), danach gilt sie als normale Person
- [ ] Jede Person: eigenen Namen ändern, eigenes Passwort ändern (altes Passwort zur Bestätigung)
- [ ] Andere Personen sehen die Verwaltungsfunktionen nicht und können sie auch direkt nicht ausführen (Prüfung serverseitig)
- [ ] Neue Personen erscheinen als Kachel auf der Anmeldeseite
- [ ] Bezeichnungen in lang/de und lang/en; hell und dunkel, WCAG AA, nur Theme-Tokens
- [ ] Tests (Rechte, Entfernen mit Status und Kommentaren, Übertragen, eigenes Passwort)

## Comments

**2026-12-12:** Decided in the login interview: one managing person, no finer roles.
