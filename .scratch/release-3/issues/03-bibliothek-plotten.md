# 03: Bibliothek „Plotten“

**What to build:** Eine vierte Bibliothek `plotting` für Plottervorlagen. Muster lassen sich dort anlegen, hochladen, importieren und filtern wie in den anderen Bibliotheken. Plotterdateien sind meist keine PDFs, sondern Vektor- und Bilddateien (SVG, DXF, PNG, Silhouette `.studio3`), oft mehrere Formate desselben Motivs.

**Blocked by:** –

**Status:** needs-info

- [ ] Vor der Umsetzung mit dem User klären: welche Dateiformate genau, vordefinierte Kategorien für Plotten, Datei-Eigenschaften (Format; Inhalt wie „Vorlage“ / „Anleitung“?), was ein PNG ist (Plotterdatei oder Bild/Cover)
- [ ] `craft` um `plotting` erweitern (Umschalter, Icon Schneidmesser, Kategorien, Sprachdateien DE + EN)
- [ ] `pattern_files` bekommt ein Feld für das Dateiformat; Upload, Eingang und Ordner-Import nehmen die Plotterformate an (`config/import.php`, `supported_extensions`)
- [ ] Dateinamen-Regeln für Plotten (Schlüsselwörter in `config/import.php`)
- [ ] Filter nach Dateiformat in der Bibliothek Plotten
- [ ] SPEC (DE + EN), Tests nur mit erzeugten Dummy-Dateien

## Comments

**2026-12-08:** Wish of the user: plotting and embroidery as separate issues; plotter files look different from sewing patterns, mostly images rather than PDFs. Embroidery moves to a release of its own (release 4).
