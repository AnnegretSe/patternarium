# 13: Login abschalten

**What to build:** Als verwaltende Person schalte ich den Login unter Einstellungen → Personen wieder ab. Danach öffnet sich die App ohne Anmeldung und läuft als ich. Die anderen Personen bleiben mit Passwort, Status und Einstellungen erhalten und sind wieder da, wenn ich den Login erneut einschalte (SPEC: „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** ready-for-agent

- [ ] Nur die verwaltende Person sieht und darf „Login abschalten“
- [ ] Rückfrage mit dem Hinweis, dass dann jede Person im Netz die App ohne Passwort öffnen kann
- [ ] Nach dem Abschalten ist `CurrentUser` die verwaltende Person; andere Personen bleiben unverändert gespeichert
- [ ] Erneutes Einschalten: Passwörter der Personen gelten weiter; die verwaltende Person bestätigt mit ihrem Passwort
- [ ] Bezeichnungen in lang/de und lang/en
- [ ] Tests (abschalten, Status und Kommentare danach, wieder einschalten, Rechte)

## Comments

**2026-12-12:** Decided in the login interview (L8).
