# 25: Tags direkt auf der Detailseite vergeben

**What to build:** Auf der Detailseite füge ich Tags genauso schnell hinzu wie Kommentare: Tag eintippen (mit Vorschlägen), Enter, fertig. Entfernen geht per ✕ am Tag. Der Umweg über „Bearbeiten“ entfällt; dort bleiben die Tags trotzdem änderbar.

**Blocked by:** 11 (Tags), 12 (Kommentare)

**Status:** done

- [x] Eingabefeld mit Vorschlägen (beide Sprachen, wie im Formular) direkt bei den Tags unter dem Titel
- [x] Hinzufügen speichert sofort; ein bekannter Tag wird wiedererkannt (Groß/klein, Sprache), ein neuer angelegt
- [x] Entfernen per ✕ am Tag speichert sofort; der Tag selbst bleibt für andere Muster bestehen
- [x] Die Tag-Links zum Filter bleiben erhalten
- [x] Tests für Hinzufügen, Wiedererkennen, Entfernen

## Comments

**2026-12-07:** Wish of the user while working on ticket 17: "Tags auch einfach so wie Kommentare hinzufügen, nicht nur über Bearbeiten." Reuse Tag::suggestionsFor / findOrCreateByName (app/Models/Tag.php) and the chip markup from the pattern form.

**2026-12-08 (implementation):** ShowPattern: tagInput/tagSuggestions, addTag() (Tag::findOrCreateByName, syncWithoutDetaching), removeTag() (detach only). In the view the chips keep their filter link and get a ✕; a small "+ Tag" field with datalist sits at the end of the chip row and is always there (also without tags). Tags do not affect hints, so no HintChecker refresh.
