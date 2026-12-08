# 08: Muster bearbeiten und löschen

**What to build:** Auf der Detailseite öffne ich „Bearbeiten“ und ändere Titel, Bibliothek, Dateien und deren Eigenschaften. Ich kann ein Muster oder einzelne Dateien mit Rückfrage löschen.

**Blocked by:** 03 (Dateien zu einem Muster hinzufügen)

**Status:** done

- [x] Formular „Bearbeiten“ nutzt dieselbe Maske wie „Anlegen“
- [x] Bibliothek wechselbar; unpassende Datei-Eigenschaften bleiben gespeichert, werden aber ausgeblendet
- [x] Muster löschen mit Rückfrage entfernt Muster, Dateien, Bilder und den Speicherordner; kein Papierkorb
- [x] Einzelne Datei löschen mit Rückfrage
- [x] Tests für Bearbeiten, Bibliothekswechsel und Löschen inkl. Dateisystem

## Comments

**2026-12-07 (implementation):**
- Create and edit share PatternForm (abstract Livewire component) and the view livewire/pattern-form; the file-row cells are one Blade component for existing and new files.
- Suggestions for new files take the content types of existing files into account (e.g. an existing instructions file makes a new "A0-….pdf" a sure pattern sheet).
- Library switch: paper format and layers of existing files stay stored and are only hidden. An existing chart stays a chart after switching to sewing (its stored content type remains valid), but sewing offers no chart for other files.
- Existing files are deleted immediately after confirmation (like images in the gallery); the thumbnail is queued again. Changing a file's properties clears "guessed".
- Deleting a pattern removes rows (files, images by cascade) and the folder storage/app/patterns/{id}. The option "move files to the inbox" needs the inbox; noted in ticket 17.
- Categories are not removed on library switch yet: they come with ticket 09.
