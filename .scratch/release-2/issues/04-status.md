# 04: Status eines Musters (will ich machen, in Arbeit, fertig)

**What to build:** Ich halte bei jedem Muster fest, wie weit ich damit bin: *will ich machen*, *in Arbeit* oder *fertig*. Ohne Eintrag ist es einfach Teil der Sammlung. Auf der Detailseite schalte ich den Status mit einem Klick um. In der Bibliothek sehe ich ihn als kleines Zeichen auf der Kachel und als Spalte in der Listenansicht (SPEC: Datenmodell, „Release 2: Metadaten“).

**Blocked by:** –

**Status:** done

- [x] Migration: Tabelle `pattern_user_status` (pattern_id, user_id, status; eindeutig je Muster und Person), PHP-Enum `want_to_make`, `in_progress`, `done`; Standard-Nutzer per einmaliger Migration
- [x] Formular „Bearbeiten“ (und „Anlegen“): Status auswählbar, leer erlaubt
- [x] Detailseite: Status im Kopfbereich unter dem Hersteller, direkt umschaltbar (ohne Formular), auch zurück auf leer
- [x] Kachel: kleines Status-Zeichen (Lesezeichen = will ich machen, Nadel mit Faden = in Arbeit, Häkchen = fertig) als eigene einfarbige SVGs; ohne Status kein Zeichen; mit Textalternative
- [x] Listenansicht: Spalte „Status“
- [x] Bezeichnungen in lang/de und lang/en
- [x] Hell und dunkel, WCAG AA, nur Theme-Tokens
- [x] Tests (Enum, Speichern, Umschalten auf der Detailseite, Anzeige in Kachel und Liste)

## Comments

**2026-12-12:** Decided in the metadata interview: three values plus empty, no "times made" counter (use comments for that). Status shows on the tile; difficulty does not (keeps tiles calm).

**2026-12-12 (change of plan, user decision in the login interview):** Release 2 gets an optional login with several people sharing one collection; the status is per person (difficulty, fact sheet and everything else stay shared). So the status is not a column on `patterns` but a row in `pattern_user_status` (unique pattern + user, cascade delete; no row = no status). Without a login everything belongs to a default user (`User::DEFAULT_EMAIL`, created once by the migration, like the predefined categories). "The current user" is resolved only through `App\Support\CurrentUser::get()`: the logged-in user, else the default user; the login plugs in there. The login itself is not part of this ticket.

**2026-12-12 (implemented):** `PatternStatus` enum, `PatternUserStatus` model, trait `HasPersonalStatus` on `Pattern` (`status` = current user's, `statusFor($user)`, `setStatus($status, $user = null)`; the library eager-loads `currentStatus`). Form field `<x-pattern-form.status-field>` (radio buttons incl. "ohne Status") after the manufacturer; detail page `<x-status-switcher>` below the manufacturer: three toggle buttons with aria-pressed, choosing the pressed one again removes the status; tile `<x-status-mark>` top left under the library icon (patina on surface, text via title + sr-only); list column "Status" with icon and label. Icons in `<x-status-icon>`. Strings in lang/{de,en}/status.php. Tests: tests/Feature/PatternStatusTest.php.
