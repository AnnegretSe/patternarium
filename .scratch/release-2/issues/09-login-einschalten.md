# 09: Login einschalten und anmelden

**What to build:** Unter Einstellungen → Personen gebe ich der Standardperson einen Namen und ein Passwort und schalte damit den Login ein. Ab dann zeigt die App eine Anmeldeseite mit den Personen als Kacheln, wie bei Jellyfin. Ich klicke auf mich und gebe mein Passwort ein. Über ein Menü in der Kopfleiste melde ich mich ab. Ohne eingeschalteten Login ändert sich nichts (SPEC: „Login und Personen“).

**Blocked by:** 04 (Status pro Person, `CurrentUser`)

**Status:** ready-for-agent

- [ ] `users`: Name (eindeutig), Passwort, `is_manager`, `settings` (JSON, für Ticket 12), `remember_token`. Die Standardperson aus Ticket 04 weiterverwenden; E-Mail ist nicht nötig.
- [ ] Ob der Login an ist, an einer Stelle festhalten (z. B. „die Standardperson hat ein Passwort“ oder ein App-Setting), nicht in der `.env`
- [ ] Einstellungen → Personen: Ist der Login aus, Name und Passwort (mit Wiederholung) setzen und damit einschalten. Die Person wird verwaltende Person.
- [ ] Anmeldeseite: Personen als Kacheln (Name, Anfangsbuchstabe), Klick, dann Passwortfeld; „Angemeldet bleiben“ vorausgewählt. Theme und Sprache wie im Browser eingestellt.
- [ ] Bei aktivem Login sind alle Seiten, Livewire-Aktionen und Datei-Routen (Download, PDF-Vorschau, Bilder, Vorschaubilder) nur angemeldet erreichbar
- [ ] `CurrentUser` liefert die angemeldete Person
- [ ] Kopfleiste: Menü mit dem Anfangsbuchstaben (Name, „Abmelden“; „Person wechseln“ = Abmelden und zurück zu den Kacheln)
- [ ] Passwort mindestens 8 Zeichen, als Hash gespeichert; höchstens 5 Fehlversuche pro Minute; Session nach der Anmeldung erneuert
- [ ] `php artisan user:reset-password {name}` setzt ein neues Passwort (interaktiv abgefragt)
- [ ] Bezeichnungen in lang/de und lang/en; hell und dunkel, WCAG AA, nur Theme-Tokens
- [ ] Tests (ohne Login wie bisher; einschalten; Anmeldung richtig und falsch; Sperre; geschützte Seiten und Dateien; Abmelden; Kommando)

## Comments

**2026-12-12:** Decided in the login interview (questions L1–L8). Several people share one collection, and each has their own status. Login is optional and switched on in the settings, not in `.env`.
