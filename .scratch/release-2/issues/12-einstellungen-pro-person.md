# 12: Einstellungen pro Person

**What to build:** Ist der Login an, merkt sich die App Sprache, Theme, Papierstruktur, die zuletzt gewählte Bibliothek, Ansicht und Kachelgröße bei der Person statt im Browser. So findet jede Person auf jedem Rechner ihre eigenen Einstellungen vor. Ohne Login bleibt alles wie bisher in Cookies (SPEC: „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** ready-for-agent

- [ ] Eine Stelle, die Einstellungen liest und schreibt: bei aktivem Login aus `users.settings`, sonst aus Cookies (heute verteilt auf `Language`, `Theme`, `PaperTexture`, `SelectedLibrary`, `LibraryView`, `TileSize`)
- [ ] Beim Einschalten des Logins übernimmt die verwaltende Person die aktuellen Browser-Einstellungen
- [ ] Die Anmeldeseite nutzt die Browser-Einstellungen (Cookies)
- [ ] Neue Personen starten mit den Standardwerten
- [ ] Tests (zwei Personen mit verschiedenen Einstellungen; ohne Login weiter Cookies)

## Comments

**2026-12-12:** Decided in the login interview (L7): people sharing one computer should not override each other's language and theme. When ticket 03 (theme "Atelier") arrives, its choice is one of these settings.
