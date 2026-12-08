# 17: Eingang zusammenfassen

**What to build:** Im Eingang wähle ich mehrere Dateien und mache daraus ein neues Muster (Titel und Eigenschaften aus den Dateinamen vorgeschlagen) oder füge sie einem bestehenden Muster hinzu. Beim Löschen eines Musters oder einer Datei kann ich wählen, die Dateien in den Eingang zu legen.

**Blocked by:** 16 (Dateien in den Eingang), 08 (Muster bearbeiten und löschen)

**Status:** done

- [x] Mehrfachauswahl; „Neues Muster“ öffnet die Anlegen-Maske vorbefüllt
- [x] „Zu bestehendem hinzufügen“ mit Suche nach dem Muster
- [x] Zugeordnete Dateien werden verschoben und verschwinden aus dem Eingang
- [x] Löschen-Dialoge mit Option „Dateien in den Eingang legen“ (Standard aus)
- [x] Tests für beide Wege und die Löschoption

## Comments

**2026-12-07:** From ticket 08: deleting a pattern or a single file (pattern page / edit form) still lacks the spec's option "Dateien in den Eingang legen" (default off). Add it here once the inbox exists (DeletePattern action, EditPattern::deleteFile).

**2026-12-07 (implementation):**
- Inbox: checkboxes + "Alle auswählen"; "Neues Muster daraus" → /patterns/create?inbox=1,2; "Zu bestehendem Muster hinzufügen" opens a title search (fold(), umlaut-aware) → /patterns/{id}/edit?inbox=1,2.
- PatternForm::takeFromInbox() puts the inbox files into the form as Livewire temporary uploads (hard link, copy as fallback; App\Uploads\LivewireTemporaryFiles, shared with the chunked upload), so rows, suggestions (incl. existing files of the pattern), image separation and cover rule work unchanged. #[Locked] $fromInbox maps temp files to inbox ids; consumeInbox() deletes those inbox files after a successful save, only for files still in the form. Not saving leaves the inbox untouched.
- Title suggestion: FilePropertySuggester::suggestTitle() — words all filenames share, else the instructions file's words; keywords, numbers, single letters dropped ("A0-Wilma Oberstoff.pdf" + "… Wilma Naehanleitung D.pdf" → "Wilma").
- Delete with "Dateien in den Eingang legen" (default off): pattern page has an inline confirmation panel with the checkbox (wire:confirm cannot carry an option); the edit form's ✕ opens a small panel "In den Eingang legen" / "Endgültig löschen". InboxStore::takeFromPattern() moves the file and keeps name, size and checksum. Images and comments are deleted anyway (SPEC: Löschen).
- tests/TestCase.php also fakes Livewire's temporary upload disk.
