# Schnittmuster-Verwaltung

A self-hosted catalogue of one person's licensed sewing, knitting and crochet patterns, organised like a media library.

## Language

**Pattern** (Muster):
One entry in the collection: a single design with its files, images and descriptive data, belonging to exactly one library.
_Avoid_: Schnittmuster (as the generic term — only correct for sewing patterns), item, entry

**Library** (Bibliothek):
The craft a pattern belongs to — sewing, knitting, crochet or (from release 3) plotting. Every pattern is in exactly one library; each library has its own category tree.
_Avoid_: craft (only as the code field name), type, section

**Category** (Kategorie):
A node in a library's nested tree (e.g. Frauen → Oberteile). A pattern can sit in several categories of its own library.
_Avoid_: folder (folders only exist in the import source)

**Tag**:
A free label shared across all libraries, for details like collar shape or fabric type.

**Manufacturer** (Hersteller):
Whoever publishes a pattern: a company or label (e.g. Nadelwerk) as well as an individual designer.
_Avoid_: designer, label, author

**Status**:
Where a person stands with a pattern: want to make, in progress or done. Each person has their own status. Empty means the pattern is simply in the collection.
_Avoid_: progress, state (state is a technical term)

**Person**:
Someone who uses the app; in code a `User`. Without the optional login there is exactly one, the default person. All people share the collection; each has their own status and settings.
_Avoid_: account, member, user (in UI texts)

**Managing person** (verwaltende Person):
The one person who may add and remove people, reset passwords and switch the login off. Can hand the role to another person.
_Avoid_: admin, owner

**Difficulty** (Schwierigkeit):
How demanding a pattern is: beginner, intermediate or advanced, shown as one to three thread spools.
_Avoid_: level, skill

**Fact sheet** (Steckbrief):
The free-text details of a pattern that the user looks up when planning a project: sizes, notions, plus fabric fields for sewing or yarn, needle size and gauge for knitting and crochet. Not filterable, but searchable (except sizes).
_Avoid_: metadata (that also covers status and difficulty), details, specs

**Notions** (Zubehör):
Haberdashery and other materials a pattern needs besides fabric or yarn, e.g. zipper, buttons, elastic, interfacing, stitch markers.
_Avoid_: accessories (Accessoires is a category)

**Motif** (Motiv):
In the plotting library, one cut design inside a pattern. Files with the same name and different extensions (`star.svg`, `star.png`) are one motif in several formats; a purchased bundle is one pattern with many motifs.
_Avoid_: design file, cut file (as separate entities), pattern (for a single motif)

**Mockup**:
A picture showing the finished piece, shipped with plotter files. It is an image (cover candidate), not a motif; recognised by keywords in its filename.
_Avoid_: preview (that word is also used for thumbnails)

**Usage licence** (Nutzung / Lizenz):
Fact sheet field stating what the purchased pattern may be used for, e.g. private only or commercial up to a number of pieces. Plotting and sewing.

**Export** (Datenexport):
One ZIP holding the whole collection — database, files, images and an info file — for moving to another installation or as a backup. Imported only into an empty installation.
_Avoid_: dump, sync

**Backup** (Sicherung):
An export the app creates on a schedule into storage/app/backups, keeping the last N.

**Inbox** (Eingang):
Holding area for files not yet assigned to any pattern. A file leaves the inbox once it is assigned.
_Avoid_: unsorted, staging (staging is the temporary upload area of an import)

**Hint** (Hinweis):
A non-blocking note that a pattern still needs tidying up (e.g. no manufacturer). It exists only while its cause exists.
_Avoid_: warning, error, issue

**Dismissed hint** (ausgeblendeter Hinweis):
A hint the user has deliberately hidden; the dismissal ends together with the cause.

**Nacharbeiten**:
The view listing all patterns with open hints.
_Avoid_: todo, review queue

### Pattern files

**Content type** (Inhalt):
What a pattern file contains: instructions, pattern sheet, combined, or chart.

**Instructions** (Anleitung):
A file with the written and illustrated making-of steps, without the pieces to cut.

**Pattern sheet** (Schnittbogen):
A file containing only the pattern pieces to print, project or trace.
_Avoid_: pattern (reserved for the collection entry), Schnittmuster (for the file)

**Combined** (Anleitung + Schnittbogen):
A single file holding both instructions and pattern sheet.

**Chart** (Strick- oder Häkelschrift):
A symbol diagram for knitting or crochet.

**Part** (Teil):
A component of one pattern that has its own files, e.g. trousers and top of pyjamas, or outer fabric and lining of a coat. Not a field yet; recognisable from the original filename.
_Avoid_: Kombi (reserved for a combined file), variant, piece (pattern pieces are the shapes on a pattern sheet)

**Guessed** (geraten):
A file property set by a fallback rule rather than a keyword match. Shown so the user can check it.

**Paper format** (Format):
The output a file is laid out for: A4, A0, US Letter, or projector. One pattern often has the same pattern sheet in several paper formats, each as its own file.

**Layers** (Ebenen):
A file whose sizes sit on separately switchable PDF layers, so only the needed size is printed.
