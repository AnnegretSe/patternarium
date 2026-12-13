# 07: Download als ZIP

**What to build:** Ein Knopf „Herunterladen“ über der Dateiliste packt genau die Stickdateien, die der Formatfilter zeigt, in eine ZIP, z. B. alle Größen in DST (SPEC: „Release 4: Sticken“, Download).

**Blocked by:** 04

**Status:** ready-for-agent

- [ ] ZIP lokal erzeugen (gestreamt, ohne die ganze Datei im Speicher), Inhalt = aktueller Formatfilter, ohne Filter alles
- [ ] Dateinamen im ZIP mit Größe (`rose-monochrome_127x115mm.dst`); ohne gemessene Größe Ordnerpfad/Variante, Doppelte eindeutig machen
- [ ] ZIP-Name aus dem Muster-Titel (und dem Format, wenn gefiltert)
- [ ] Auslieferung als Anhang (`nosniff`, `sandbox`)
- [ ] Tests (gefiltert, ungefiltert, gleichnamige Dateien in Größenordnern)
- [ ] SPEC (DE + EN) bei Abweichungen nachziehen

## Comments
