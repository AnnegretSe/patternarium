# 09: Login einschalten und anmelden

**What to build:** Unter Einstellungen → Personen gebe ich der Standardperson einen Namen und ein Passwort und schalte damit den Login ein. Ab dann zeigt die App eine Anmeldeseite mit den Personen als Kacheln, wie bei Jellyfin. Ich klicke auf mich und gebe mein Passwort ein. Über ein Menü in der Kopfleiste melde ich mich ab. Ohne eingeschalteten Login ändert sich nichts (SPEC: „Login und Personen“).

**Blocked by:** 04 (Status pro Person, `CurrentUser`)

**Status:** done

- [x] `users`: Name (eindeutig), Passwort, `is_manager`, `settings` (JSON, für Ticket 12), `remember_token`. Die Standardperson aus Ticket 04 weiterverwenden; E-Mail ist nicht nötig.
- [x] Ob der Login an ist, an einer Stelle festhalten (z. B. „die Standardperson hat ein Passwort“ oder ein App-Setting), nicht in der `.env`
- [x] Einstellungen → Personen: Ist der Login aus, Name und Passwort (mit Wiederholung) setzen und damit einschalten. Die Person wird verwaltende Person.
- [x] Anmeldeseite: Personen als Kacheln (Name, Anfangsbuchstabe), Klick, dann Passwortfeld; „Angemeldet bleiben“ vorausgewählt. Theme und Sprache wie im Browser eingestellt.
- [x] Bei aktivem Login sind alle Seiten, Livewire-Aktionen und Datei-Routen (Download, PDF-Vorschau, Bilder, Vorschaubilder) nur angemeldet erreichbar
- [x] `CurrentUser` liefert die angemeldete Person
- [x] Kopfleiste: Menü mit dem Anfangsbuchstaben (Name, „Abmelden“; „Person wechseln“ = Abmelden und zurück zu den Kacheln)
- [x] Passwort mindestens 8 Zeichen, als Hash gespeichert; höchstens 5 Fehlversuche pro Minute; Session nach der Anmeldung erneuert
- [x] `php artisan user:reset-password {name}` setzt ein neues Passwort (interaktiv abgefragt)
- [x] Bezeichnungen in lang/de und lang/en; hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests (ohne Login wie bisher; einschalten; Anmeldung richtig und falsch; Sperre; geschützte Seiten und Dateien; Abmelden; Kommando)

## Comments

**2026-12-12:** Decided in the login interview (questions L1–L8). Several people share one collection, and each has their own status. Login is optional and switched on in the settings, not in `.env`.

**2026-12-12 (implemented):**
- Whether the login is on is stored in the new table `app_settings` (key `login_enabled`), behind `App\Support\Login`. Ticket 13 adds `disable()` there.
- `users` only gets new columns: `is_manager`, `settings` (JSON) and a unique index on `name`. The e-mail column stays NOT NULL. Rebuilding the table on SQLite could cascade into `pattern_user_status`, so new people get a placeholder address `<uuid>@people.patternarium.invalid` (`User::booted()`). The default person becomes the managing person in the migration.
- `CurrentUser::get()` returns the signed-in person, otherwise `Login::manager()`.
- `App\Http\Middleware\RequireLogin` is appended to the web group. While the login is on, guests are redirected to /login. Livewire actions of guests get 419, so Livewire offers a reload that leads to the sign-in page. JSON requests get 401. Livewire's asset routes and /up stay open, because they are not in the web group.
- The sign-in page is a plain Blade view with Alpine (`auth/login.blade.php`) and shares `layouts/partials/head.blade.php` with the app layout. With only one person, that person is preselected. "Andere Person" goes back to the tiles.
- Sign-in uses `LoginController` (POST /login with user_id and password). Up to 5 failed attempts per minute per IP are allowed; the error is shown at the password field. The session is regenerated, and the person returns to the page they asked for.
- The header has a person menu (`<x-person-menu>`) with the initial. "Person wechseln" and "Abmelden" both sign out and lead back to the tiles.
- Settings has a new section "Personen" that links to /settings/people (`App\Livewire\People`). It shows the enable form while the login is off and the list of people while it is on. Tickets 10 and 13 add their sections there.
- Password rules live in one place: `App\Support\Passwords` (at least 8 characters, confirmed).
- The migration was checked on a copy of the real database: the statuses were kept.
