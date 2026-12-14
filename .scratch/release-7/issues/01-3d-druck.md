# 01: 3D-Druck-Dateien

**What to build:** Eine Bibliothek für 3D-Druck-Vorlagen (z. B. STL, 3MF, OBJ, STEP; evtl. G-Code), etwa Knöpfe, Schnittmuster-Gewichte, Garnhalter, Deko. Ein gekauftes oder heruntergeladenes Modell mit seinen Dateien, Bildern und Anleitung ist ein Muster, wie bei Plotten und Sticken.

**Blocked by:** release-5 (Sticken; viele Grundlagen wie Formate als Datei-Eigenschaft, Varianten, Download als ZIP, Vorschau aus Dateidaten werden dort gebaut), release-6 (Bibliotheken ausblenden)

**Status:** needs-info

- [ ] Mit dem User klären: Formate, Steckbrief (z. B. Material, Düse, Schichthöhe, Druckzeit, Stützen), Kategorien und Tags
- [ ] Vorschaubilder: mitgelieferte Bilder; eigene Vorschau aus STL/3MF lokal rendern (ohne externe Dienste) prüfen
- [ ] Mehrteilige Modelle (viele Teile, Varianten) und Druckplatten-Größe (ähnlich „Meine Stickrahmen“) klären

- [ ] Logo: Wer nur oder hauptsächlich 3D-Druck nutzt, bekommt evtl. ein eigenes Logo (z. B. 3D-Drucker statt Nähmaschine). Heute hängt das Logo am Design (Steampunk: Nähmaschine, Atelier: Garnrolle, Garnkorb: Wollknäuel), also bräuchte es je Design eine Variante. Klären: Wann gilt „hauptsächlich“ (nur 3D-Druck eingeblendet, Mehrheit der Muster, oder selbst gewählt)? Und gilt das auch für andere Bibliotheken (z. B. Wollknäuel für reine Strickerinnen)?

## Wünsche aus der 3D-Druck-Bekanntschaft (2026-12-14)

- [ ] **Taggen, Filtern, Suchen:** gibt es schon; gilt für die neue Bibliothek wie überall.
- [ ] **Vorschau:** aus der 3D-Datei selbst gerendert (lokal, ohne externe Dienste; z. B. im Browser mit einer gebündelten 3D-Bibliothek oder serverseitig) oder ersatzweise aus einer mitgelieferten Bilddatei. Passt zur Kachelbild-Regel (Cover > mitgeliefertes Bild > gerenderte Vorschau > Platzhalter).
- [ ] **Eine Datei in mehreren Formaten nur einmal zeigen** (z. B. `halter.stl`, `halter.step`, `halter.3mf`), mit Hinweis auf die vorhandenen Formate. Vorbild: Plotten (SVG + PNG gleichen Namens = ein Motiv) und die Varianten beim Sticken (Release 5).
- [ ] **Kollektion mit Titelbild:** Ein Design aus vielen Einzelteilen ist ein Muster mit einem Cover; die Einzelteile erscheinen erst auf der Detailseite (als Raster wie die Motive beim Plotten).
- [ ] **Formate:** STL, STEP, OBJ, 3MF, F3D, F3Z; dazu vorgeslicte Dateien (G-Code und Varianten) und Slicer-Projektdateien. Klären: welche bekommen eine Vorschau (STL, OBJ, 3MF gut machbar; STEP aufwendig; F3D/F3Z sind Archive eines CAD-Programms, eher nur Download) und welche Eigenschaften liest die App aus (z. B. Maße, Druckzeit, Material aus G-Code-Kommentaren)?
- [ ] **„Ordner mit den Dateien öffnen“ → alle Dateien als ZIP herunterladen** (Entscheidung 2026-12-14): Ein Knopf auf der Detailseite lädt alle Dateien des Designs als eine ZIP-Datei herunter; baut auf dem ZIP-Download aus Release 5 (Sticken) auf. Kein „im Slicer öffnen“, kein Zugriff auf Ordner des eigenen Rechners.

## Comments

**2026-12-13:** Idea of the user while planning release 4: "Idee für eine der zukünftigen Releases: 3D-Druck-Dateien".

**2026-12-14:** The user scheduled it as release 7 (moved from .scratch/later/issues/05). Release 6 (hide libraries) comes first, so people who do not print can hide the new library.

**2026-12-14:** Idea of the user: maybe a different logo when 3D printing is the only or main library in use (builds on release 6, hide libraries).

**2026-12-14:** The user forwarded wishes from people who print in 3D (tags/filter/search, preview from the 3D file or an included image, one design in several formats shown once, collections of parts with one cover, formats STL/STEP/OBJ/F3D/F3Z plus sliced and slicer project files, open the folder of a design). Recorded above; mapped to existing concepts where possible.

**2026-12-14:** User: "open the folder" becomes a ZIP download of all files of a design.
