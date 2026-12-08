# 15: Große Dateien hochladen

**What to build:** Auch sehr große Dateien (A0, Beamer, mehrere hundert MB) lade ich zuverlässig hoch und sehe den Fortschritt als Maßband.

**Blocked by:** 03 (Dateien zu einem Muster hinzufügen)

**Status:** done

- [x] Upload in Chunks für alle Upload-Wege (Anlegen, Bearbeiten, später Eingang und Import)
- [x] Fortschrittsanzeige als Maßband; abbrechbar
- [x] Prüfsumme nach dem Zusammensetzen
- [x] Tests für Zusammensetzen und Abbruch

## Comments

**2026-12-07 (implementation):**
- Own chunk endpoints (POST /uploads, /uploads/{uuid}/chunks with X-Upload-Offset and the raw piece, /complete, DELETE /uploads/{uuid}); App\Uploads\ChunkedUploads collects pieces in storage/app/private/chunked-uploads/{uuid}/. 4 MB pieces (config patterns.chunk_kb) stay below PHP's default post_max_size.
- Robust: a piece at the wrong offset gets 409 with "received", so the client resumes there; network/server errors are retried 3× with back-off; oversized or overlong pieces 422; abandoned uploads removed after 24 h (on each start).
- Complete checks the size, computes SHA-256 of the assembled file and moves it into Livewire's temporary upload folder under a Livewire-style name; the browser then calls $wire.call('_finishUpload', …) exactly like Livewire's own uploader. So all forms keep validation, suggestions and storing unchanged.
- The browser cannot compute a checksum over plain http on the LAN (crypto.subtle needs a secure context), so integrity rests on offsets + total size; the server checksum is returned and stored with the file as before.
- <x-drop-zone> is the one upload UI (create/edit files, gallery images); progress as a tape measure (.tape-measure in app.css, theme tokens), "Datei 2 von 5", MB counter, "Hochladen abbrechen" (AbortController + DELETE). Inbox (16) and import (20) should use <x-drop-zone> too.
- Verified end to end against the dev server with a Node script using resources/js/chunked-upload.js (30 MB in 8 pieces, checksum equal, cancel removes the pieces). Not clicked through in a browser.
