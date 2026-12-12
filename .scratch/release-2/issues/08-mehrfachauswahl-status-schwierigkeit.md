# 08: Status und Schwierigkeit in der Mehrfachauswahl

**What to build:** In der Mehrfachauswahl der Bibliothek setze ich neben Kategorie, Tag und Hersteller auch Status und Schwierigkeit für viele Muster auf einmal, z. B. 20 Muster als *will ich machen* (SPEC: Oberfläche, „Bibliothek“).

**Blocked by:** 04 (Status), 05 (Schwierigkeit)

**Status:** done

- [x] Leiste der Mehrfachauswahl: Auswahl „Status setzen“ und „Schwierigkeit setzen“, jeweils auch „entfernen“ (zurück auf leer)
- [x] Ergebnis wird wie bei den bestehenden Massenaktionen einmal angesagt
- [x] Weiterhin kein Massen-Löschen
- [x] Bezeichnungen in lang/de und lang/en
- [x] Tests (setzen, entfernen, nur ausgewählte Muster betroffen)

## Comments

**2026-12-12:** Decided in the metadata interview: the bulk bar is the quick way to sort a large collection the first time.

**2026-12-12 (implemented):** Two more forms in the bulk bar (component `x-library.bulk-status-difficulty`, logic in the trait `App\Livewire\Concerns\BulkSetsStatusAndDifficulty`): a select with the three values plus "Status entfernen" / "Schwierigkeit entfernen" (value `none`), each with "Anwenden". The bulk status changes only the current person's status (`CurrentUser`); the note "Gilt nur für deinen eigenen Status." is shown only when more than one person exists. Tests in tests/Feature/BulkStatusDifficultyTest.php.
