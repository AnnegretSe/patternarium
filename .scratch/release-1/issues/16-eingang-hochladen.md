# 16: Dateien in den Eingang

**What to build:** Über „+ → Dateien in den Eingang“ lege ich lose Dateien ab, ohne sie gleich einem Muster zuzuordnen. Die Seitenleiste zeigt „Eingang“ mit Anzahl; dort sehe ich die Dateien und kann sie ansehen oder löschen. Liegt dieselbe Datei schon in der Sammlung, warnt die App mit Link.

**Blocked by:** 15 (Große Dateien hochladen)

**Status:** done

- [x] Inbox-Dateien unter storage/app/inbox/ mit Prüfsumme
- [x] Seitenleiste mit Anzahl
- [x] Dubletten-Warnung (gleiche Prüfsumme in Mustern oder Eingang), Datei behalten oder entfernen
- [x] Tests für Hochladen, Anzahl und Warnung

## Comments

**2026-12-07:** From ticket 15: upload through <x-drop-zone> (chunked, tape measure, cancel). For a folder upload, the chunk endpoints can be reused directly (one upload per file).

**2026-12-07 (implementation):**
- Table inbox_files (per SPEC), disk "inbox" (storage/app/inbox/, private), App\Files\InboxStore (store/delete, safe unique names), files served only through InboxFileController (download; inline only for real PDFs).
- /inbox: chunked <x-drop-zone>; dropped files are stored at once (no save button), any type, size limit as for patterns. List newest first with size, date, Ansehen (PDFs, pdf.js), Herunterladen, Löschen with confirmation.
- Duplicate warning right after dropping: App\Files\Duplicates finds the same SHA-256 in pattern files and other inbox files; the warning links the patterns and names the inbox copies, "Behalten" dismisses it, "Wieder entfernen" deletes the new file. Warnings live only on the page (no column for "acknowledged"). Ticket 19 reuses Duplicates for the create form.
- The pdf.js viewer page is now the Blade component <x-pdf-viewer> (pattern files and inbox files); PdfCheck holds the "is it really a PDF" test.
- Sidebar: "Eingang" with count below the category trees. "+ → Dateien in den Eingang" active.
- Incident found while checking: tests/Feature/CommentTest.php (ticket 12) deleted a pattern without faking storage; the in-memory DB reuses id 1, so the real storage/app/patterns/1 (Bluse Frieda's PDF) was deleted, and thumbnail tests overwrote real thumbnails. Fix: tests/TestCase.php now fakes every configured disk for every test, plus StorageIsolationTest. A full test run was verified to leave storage/app unchanged. Thumbnails regenerated; the Frieda PDF must be uploaded again by the user.
