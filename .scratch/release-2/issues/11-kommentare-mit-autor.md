# 11: Kommentare mit Autor

**What to build:** Bei jedem Kommentar steht, wer ihn geschrieben hat. Kommentare von vor dem Login gehören der Standardperson. Kommentare entfernter Personen bleiben stehen und zeigen „ehemalige Person“ (SPEC: Datenmodell `comments`, „Login und Personen“).

**Blocked by:** 09 (Login einschalten)

**Status:** done

- [x] Migration: `comments.user_id` (nullable, beim Entfernen der Person auf null); bestehende Kommentare der Standardperson zuordnen
- [x] Neue Kommentare bekommen die aktuelle Person (`CurrentUser`)
- [x] Anzeige des Namens am Kommentar nur bei aktivem Login (ohne Login wie bisher, ohne Namen)
- [x] Ohne Person: „ehemalige Person“ / "former person"
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests (Autor gespeichert, Anzeige mit und ohne Login, entfernte Person)

## Comments

**2026-12-12:** Decided in the login interview (L6): comments of removed people stay, because they are often useful notes on the pattern.

**2026-12-12 (implemented):** Migration `2026_12_12_140000_add_user_id_to_comments_table` adds only `comments.user_id` (nullable, `nullOnDelete`); `users` is not rebuilt. Existing comments go to the managing person (`Login::manager()`). New comments store `CurrentUser::id()`. The detail page shows "Name · Datum" above each comment only while `Login::enabled()`; a comment without author shows "ehemalige Person" / "former person". Tests in tests/Feature/CommentAuthorTest.php.
