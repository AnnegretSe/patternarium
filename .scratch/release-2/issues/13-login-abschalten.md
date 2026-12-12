# 13: Login abschalten

**What to build:** Als verwaltende Person schalte ich den Login unter Einstellungen → Personen wieder ab. Danach öffnet sich die App ohne Anmeldung und läuft als ich. Die anderen Personen bleiben mit Passwort, Status und Einstellungen erhalten und sind wieder da, wenn ich den Login erneut einschalte (SPEC: „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** done

- [x] Nur die verwaltende Person sieht und darf „Login abschalten“
- [x] Rückfrage mit dem Hinweis, dass dann jede Person im Netz die App ohne Passwort öffnen kann
- [x] Nach dem Abschalten ist `CurrentUser` die verwaltende Person; andere Personen bleiben unverändert gespeichert
- [x] Erneutes Einschalten: Passwörter der Personen gelten weiter; die verwaltende Person bestätigt mit ihrem Passwort
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests (abschalten, Status und Kommentare danach, wieder einschalten, Rechte)

## Comments

**2026-12-12:** Decided in the login interview (L8).

**2026-12-12 (implemented):**
- `Login::disable()` stores the switch as off, changes every remember token and deletes every signed-in row in the `sessions` table. That signs everyone out on every device, and from then on `CurrentUser` falls back to the managing person.
- `CurrentUser` itself is unchanged. Tests that simulate people with `actingAs` keep working.
- `Login::wasEnabledBefore()`: the setting row exists with value "0". The People page then shows "Login wieder einschalten", where the managing person confirms with their password. `Login::reenable()` only sets the switch again; names and passwords stay. The first switch-on form (ticket 09) is refused in this state.
- The UI is in `components/people/disable-login` and `reenable-login`. The logic is in the trait `App\Livewire\Concerns\SwitchesLoginOff`, and the texts are in `lang/*/login_switch.php`.
- Tests are in `tests/Feature/LoginOffTest.php`.


**2026-12-12 (merge):** After switching the login off, the managing person's stored settings keep applying (`Preferences::person()` falls back to `Login::manager()` once the login was on before). This follows SPEC L8.
