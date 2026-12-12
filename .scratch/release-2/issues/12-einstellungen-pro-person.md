# 12: Einstellungen pro Person

**What to build:** Ist der Login an, merkt sich die App Sprache, Theme, Papierstruktur, die zuletzt gewählte Bibliothek, Ansicht und Kachelgröße bei der Person statt im Browser. So findet jede Person auf jedem Rechner ihre eigenen Einstellungen vor. Ohne Login bleibt alles wie bisher in Cookies (SPEC: „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** done

- [x] Eine Stelle, die Einstellungen liest und schreibt: bei aktivem Login aus `users.settings`, sonst aus Cookies (heute verteilt auf `Language`, `Theme`, `PaperTexture`, `SelectedLibrary`, `LibraryView`, `TileSize`)
- [x] Beim Einschalten des Logins übernimmt die verwaltende Person die aktuellen Browser-Einstellungen
- [x] Die Anmeldeseite nutzt die Browser-Einstellungen (Cookies)
- [x] Neue Personen starten mit den Standardwerten
- [x] Tests (zwei Personen mit verschiedenen Einstellungen; ohne Login weiter Cookies)

## Comments

**2026-12-12:** Decided in the login interview (L7): people sharing one computer should not override each other's language and theme. When ticket 03 (theme "Atelier") arrives, its choice is one of these settings.

**2026-12-12 (implemented):** The seam is `App\Support\Preferences` (`get`, `put`, `adoptBrowser`), and its keys are the existing cookie names. While the login is on and someone is signed in, preferences are read from and written to `users.settings`, and nothing goes into cookies. In every other case (no login, or the sign-in page) the cookies are used as before. `Login::enable()` calls `Preferences::adoptBrowser()`, which takes over only valid cookie values. Every reader goes through the seam: `SetLanguage`, `PaperTexture`, `SelectedLibrary`, both layouts, `Settings`, `LibrarySwitcher` and `Library`. Tests: `tests/Feature/PersonSettingsTest.php`.
