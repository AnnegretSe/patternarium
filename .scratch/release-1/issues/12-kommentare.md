# 12: Kommentare

**What to build:** Auf der Detailseite schreibe ich Kommentare zu einem Muster und kann sie wieder löschen; sie stehen mit Datum, neueste zuerst.

**Blocked by:** 04 (Detailseite mit PDF-Vorschau)

**Status:** done

- [x] Kommentare ohne Autor (kein Login)
- [x] Leere Kommentare werden abgelehnt
- [x] Tests für Anlegen, Anzeige und Löschen

## Comments

**2026-12-07 (implementation):**
- Table comments (pattern_id cascadeOnDelete, body text, timestamps; index pattern_id + created_at); no author column while there is no login.
- Pattern::comments() is ordered newest first. Section "Kommentare" below the gallery on the pattern page: textarea, "Kommentar speichern"; body trimmed, empty or whitespace-only rejected, max 5000 characters.
- Shown with the date in the UI language (isoFormat "LL", e.g. "2. April 2026"), escaped, line breaks kept via whitespace-pre-line. Delete with confirmation; a comment of another pattern gives 404.
- Comments are not editable (not asked for); search does not cover comments (SPEC: title, manufacturer, tags).
