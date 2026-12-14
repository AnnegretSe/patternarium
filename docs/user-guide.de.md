# Patternarium: Anleitung

[English](user-guide.md) · **Deutsch**

Diese Anleitung zeigt, wo du was findest. Installation und Betrieb stehen in der README. In der App öffnest du die Anleitung jederzeit über das **Fragezeichen** oben rechts.

## Inhalt

1. [Überblick](#überblick)
2. [Ein Muster anlegen](#ein-muster-anlegen)
3. [Einen Ordner importieren](#einen-ordner-importieren)
4. [Der Eingang](#der-eingang)
5. [Nacharbeiten](#nacharbeiten)
6. [Finden](#finden)
7. [Die Detailseite](#die-detailseite)
8. [Wo stelle ich was ein](#wo-stelle-ich-was-ein)

## Überblick

![Die Bibliothek mit Kacheln, Kategorien und Tags](screenshots/de/library-grid.png)

- **Bibliotheken:** Der Umschalter oben in der Mitte wählt Nähen, Stricken, Häkeln, Plotten oder Alle. Jede Bibliothek hat ihre eigenen Kategorien; Tags und Hersteller gelten überall. Die App merkt sich deine letzte Wahl.
- **Kopfleiste rechts:** die **Lupe** öffnet Suche und Filter, das **+** legt Neues an, das **Fragezeichen** öffnet diese Anleitung, das **Zahnrad** die Einstellungen. Ist der Login eingeschaltet, kommt ein Kreis mit deinem Anfangsbuchstaben dazu (abmelden, Person wechseln).
- **Seitenleiste:** der Kategorienbaum der gewählten Bibliothek, darunter **Eingang** und **Nacharbeiten** mit der Zahl der offenen Einträge.
- **Kacheln:** Bild, Titel und Hersteller. Kleine Zeichen oben links zeigen deinen Status (Lesezeichen = will ich machen, Nadel und Faden = in Arbeit, Haken = fertig), eine Stecknadel oben rechts offene Hinweise.

Das **+** bietet: **Muster** (Formular), **Ordner importieren**, **Dateien in den Eingang**, **Kategorie** und **Tag**. Die gerade gewählte Bibliothek ist dabei schon eingestellt.

## Ein Muster anlegen

![Das Formular zum Anlegen und Bearbeiten](screenshots/de/pattern-edit.png)

**+ → Muster** öffnet das Formular. Nur der Titel ist Pflicht, alles andere kannst du später ergänzen.

1. **Bibliothek** wählen (unter „Alle“ musst du dich entscheiden).
2. **Dateien und Bilder** hineinziehen oder über „Durchsuchen …“ wählen. Große Dateien (A0, Beamer) werden in Stücken hochgeladen, mit Fortschrittsanzeige.
3. **Eigenschaften pro Datei** prüfen: Inhalt (Anleitung, Schnittbogen, Kombi aus beidem, Strick-/Häkelschrift oder Motiv), beim Nähen Format (A4, A0, US-Letter, Beamer) und Ebenen, dazu optional die Sprache. Die App schlägt alles aus dem Dateinamen vor und, wo der Name nichts sagt, aus der PDF selbst (Seitengröße, Ebenen mit Größennamen).
4. **Titel:** Sobald eine Anleitung hochgeladen ist, erscheinen unter dem Titelfeld ein paar Vorschläge aus dem Text der PDF. Ein Klick hängt den Vorschlag an deinen Titel an, so entsteht z. B. „Bluse“ + „Kaffeeklatsch“. Automatisch übernommen wird nie etwas.
5. **Hersteller** (Vorschläge beim Tippen, neue entstehen von selbst), **Kategorien** (mehrere möglich), **Tags**, **Status** und **Schwierigkeit** (eine bis drei Garnrollen).
6. **Steckbrief:** je nach Bibliothek Größen, Stoffempfehlung und Stoffverbrauch, Garn, Garnmenge, Nadelstärke und Maschenprobe, Zubehör und Nutzungslizenz. Leere Felder erscheinen nirgends.
7. **Cover** unter den Bildern wählen. Ohne eigenes Bild nimmt die App das Produktfoto aus der Anleitung oder die erste Seite, beim Plotten ein Mockup-Bild oder das erste Motiv.

**Plotten:** SVG- und PNG-Dateien sind Motive; Dateien mit gleichem Namen (`stern.svg`, `stern.png`) bilden ein Motiv. Bei einer PNG schaltest du im Formular um, ob sie Motiv oder Bild ist.

**Bearbeiten** geht über den Knopf auf der Detailseite. Wechselst du dort die Bibliothek, fallen nach einer Rückfrage die Kategorien der alten Bibliothek weg; alles andere bleibt. Eine einzelne Datei kannst du im Formular löschen oder zurück in den Eingang legen.

## Einen Ordner importieren

![Die Vorschau eines Ordner-Imports](screenshots/de/import-preview.png)

Mit **+ → Ordner importieren** holst du eine vorhandene Sammlung auf einmal herein, z. B. `Schnittmuster/Damen/Oberteile/…`. Deine Originalordner bleiben dabei unberührt; die App kopiert.

1. **Bibliothek** wählen. Heißt ein Ordner direkt unter dem obersten Ordner Nähen, Stricken oder Häkeln, landet sein Inhalt in dieser Bibliothek.
2. **Ordner** hineinziehen oder auswählen. Er wird zuerst nur in einen Zwischenbereich hochgeladen.
3. **Vorschau prüfen** und korrigieren.
4. **Übernehmen** legt alles an. **Abbrechen** verwirft die hochgeladenen Dateien.

### So liest die App deine Ordner

- Der **oberste Ordner** ist nur die Wurzel und wird keine Kategorie.
- Ein **Ordner mit Unterordnern** wird zur Kategorie. Vorhandene Kategorien werden wiederverwendet, auch unter anderem Namen (Damen, Ladies, Women's → Frauen; Herren → Männer; Children → Kinder …).
- Eine **PDF direkt in einem Kategorie-Ordner** wird ein Muster mit einer Datei; der Dateiname ist der Titel.
- Ein **Ordner ohne Unterordner** wird ein Muster, wenn ein Dateiname ein Schlüsselwort enthält (z. B. Anleitung, Schnittbogen, A0, Beamer) oder ein Bild darin liegt; der Ordnername ist der Titel. Sonst bleibt er eine Kategorie mit einzelnen PDFs und ist als unsicher markiert.
- **Shop-Downloads** (Stricken und Häkeln): Ein Ordner mit genau einer PDF oder mit einem Namen wie `wollshop_12345` ist ein Muster; den Titel liefert dann die PDF. Ein Hüllordner, der nur einen gleichnamigen oder Download-Ordner enthält, wird mit diesem zusammengelegt (in allen Bibliotheken).
- **Titel** werden bereinigt: ohne Artikelnummern, Sprachwörter, „final“, „v2“ und Ähnliches. Der Originalname bleibt in der Vorschau sichtbar und lässt sich mit „Originalnamen als Titel“ übernehmen.
- **Stricken oder Häkeln?** Zwischen diesen beiden schlägt die App die Bibliothek pro Muster vor (strick, socke → Stricken; häkel, amigurumi → Häkeln) und lässt sie dich umstellen.
- **Übersprungen** werden Dubletten (die gleiche Datei gibt es schon), nicht unterstützte Formate (z. B. ZIP) und Shop-Beiblätter wie Produktsicherheit, AGB oder Widerrufsbelehrung. Ein Beiblatt lässt sich per Klick doch als Anleitung übernehmen.

### Die Vorschau korrigieren

- **„ist eine Kategorie“ / „ist ein Muster“** schaltet einen Ordner um; die Vorschau rechnet sofort neu.
- **Titel, Hersteller, Datei-Eigenschaften** direkt in der Tabelle ändern.
- **Hersteller für viele auf einmal:** Muster oder ganze Ordner anhaken, oben den Hersteller eintragen und „Setzen“ klicken.
- **„Übernehmen?“** pro Zeile: übernehmen, weglassen oder in den Eingang legen.
- **Hinweise** rechts (z. B. „Kein Hersteller“) blockieren nichts; sie landen nach dem Import unter Nacharbeiten.

Die Schlüsselwörter (Dateinamen, Kategorie-Synonyme, Sprachen, Shop-Beiblätter, Download-Ordner, unterstützte Formate) stehen in der Datei `config/import.php`. Dort lassen sie sich ohne Programmänderung erweitern.

## Der Eingang

![Der Eingang mit losen Dateien](screenshots/de/inbox.png)

Der Eingang sammelt Dateien, die noch zu keinem Muster gehören.

- **Hineinlegen:** über **+ → Dateien in den Eingang**, per Drag & Drop auf der Eingangsseite, aus der Import-Vorschau („in den Eingang“) oder beim Löschen eines Musters.
- **Dubletten:** Gibt es eine Datei schon, warnt die App und zeigt, wo sie liegt. Du entscheidest: „Behalten“ oder „Wieder entfernen“.
- **Daraus Muster machen:** Dateien anhaken, dann **Neues Muster daraus** (Titel und Eigenschaften werden aus den Namen vorgeschlagen) oder **Zu bestehendem Muster hinzufügen**.

## Nacharbeiten

![Die Liste unter Nacharbeiten](screenshots/de/hints.png)

Nacharbeiten zeigt Muster, die noch etwas Pflege brauchen. Die Hinweise blockieren nie etwas und verschwinden von selbst, sobald die Ursache behoben ist. Muster mit Hinweisen tragen eine Stecknadel auf der Kachel.

| Hinweis | Bedeutung |
| --- | --- |
| Nichtssagender Titel | nur Ziffern oder ein Name wie „scan_001“; hier erscheinen auch die Titelvorschläge aus der PDF |
| Kein Hersteller | trag ein, von wem das Muster stammt |
| Kein eigenes Bild | das automatische Vorschaubild zählt nicht |
| Datei-Eigenschaften geraten | prüfe Inhalt, Format und Ebenen der markierten Dateien |
| Keine Kategorie | ordne das Muster mindestens einer Kategorie zu |
| Keine Dateien | das Muster hat noch keine einzige Datei |
| Mögliche Dublette | gleiche Datei oder sehr ähnlicher Titel beim selben Hersteller |

- **Bearbeiten** öffnet das Muster direkt.
- **Ausblenden**, wenn ein Hinweis bewusst so bleibt (z. B. ein Muster ohne Hersteller). Kommt die Ursache später neu, erscheint der Hinweis wieder. **Ausgeblendete zeigen** holt ausgeblendete Hinweise zurück.
- **Mögliche Dublette:** Meist legst du das eine Muster zusätzlich in die Kategorien des anderen und löschst das andere.

## Finden

![Die Bibliothek als Liste](screenshots/de/library-list.png)

- **Suche:** Lupe oder Taste `/`. Gesucht wird in Titel, Hersteller, Tags und Steckbrief, ohne Rücksicht auf Groß- und Kleinschreibung; beim Plotten auch in den Motivnamen. `Esc` schließt ein leeres Suchfeld.
- **Filter:** der Knopf **Filter** links über dem Raster. Filtern lässt sich nach Kategorie (Seitenleiste), Tag, Hersteller, Status und Schwierigkeit, beim Nähen nach Papierformat und Ebenen, beim Plotten nach SVG und PNG. Aktive Filter stehen als Chips da und lassen sich einzeln entfernen. Jede gefilterte Ansicht hat ihre eigene Adresse, du kannst sie also als Lesezeichen speichern.
- **Ansicht:** rechts über dem Raster zwischen **Kacheln** (in drei Größen) und **Liste** wechseln. Die Liste zeigt auch Bibliothek, Status und Schwierigkeit.
- **Tastatur:** Pfeiltasten wechseln das Muster, `Enter` öffnet, `Leertaste` oder `Strg`+Klick wählt aus, `Esc` hebt die Auswahl auf.
- **Mehrfachauswahl:** Für ausgewählte Muster erscheint eine Leiste, mit der du allen auf einmal eine Kategorie, einen Tag, einen Hersteller, einen Status oder eine Schwierigkeit gibst.

## Die Detailseite

![Die Detailseite eines Musters](screenshots/de/pattern-detail.png)

- **Cover** links; ein Klick vergrößert es.
- **Oben rechts:** Bibliothek und Kategorien (führen zurück in die Bibliothek), Titel, Hersteller, dein **Status** zum direkten Umschalten, die **Schwierigkeit**, der Knopf **Bearbeiten** und die **Tags** (hier direkt hinzufügen und entfernen).
- **Steckbrief:** nur die ausgefüllten Felder, Maße in Schreibmaschinenschrift.
- **Nacharbeiten:** offene Hinweise zu diesem Muster, zugeklappt.
- **Dateien** nach Inhalt gruppiert, mit Abzeichen für Format, Ebenen und Sprache. Dateien in deiner Oberflächensprache stehen zuerst. **Ansehen** öffnet PDFs im Browser, **Herunterladen** lädt die Originaldatei.
- **Plotten:** Die Motive stehen als Raster aus Vorschaubildern über der Dateiliste; ein Klick vergrößert ein Motiv und bietet SVG und PNG zum Herunterladen.
- **Kommentare**, darunter die **Bildergalerie**.
- **Löschen** ganz unten, mit Rückfrage. Auf Wunsch kommen die Dateien dabei in den Eingang; Bilder und Kommentare werden trotzdem gelöscht. Einen Papierkorb gibt es nicht.

## Wo stelle ich was ein

![Die Einstellungen](screenshots/de/settings.png)

Alles Folgende liegt hinter dem **Zahnrad** oben rechts.

### Darstellung

- **Design:** Steampunk (Messing, Papier und Holz), Atelier (ruhig und schlicht) oder Garnkorb (weich und gemütlich, Lavendel und Mint).
- **Farbmodus:** Wie das System, Hell oder Dunkel.
- **Sprache** der Oberfläche: Deutsch oder English.
- **Hintergrundstruktur** (Papier bei Steampunk, Maschen bei Garnkorb) ein- oder ausschalten.

Ohne Login gelten diese Einstellungen für deinen Browser, mit Login für deine Person. Genauso merkt sich die App Bibliothek, Ansicht und Kachelgröße.

### Sammlung

- **Kategorien verwalten:** eigene Kategorien anlegen, umbenennen, verschieben und leere löschen.
- **Tags und Hersteller zusammenführen:** doppelte Einträge wie „Nadelwerk“ und „nadelwerk Schnittmuster“ zu einem machen.

### Personen

Ohne Login benutzt jede Person, die die App erreicht, sie als dieselbe Person. Mit **Login einschalten** bekommst du einen Namen und ein Passwort und wirst zur **verwaltenden Person**. Danach:

- Alle melden sich wie bei Jellyfin an: Namen anklicken, Passwort eingeben.
- Die Sammlung ist gemeinsam; **Status** und Einstellungen hat jede Person für sich. Kommentare zeigen, von wem sie sind.
- Nur die verwaltende Person legt Personen an, entfernt sie, setzt Passwörter zurück und kann den Login wieder abschalten. Jede Person ändert ihren eigenen Namen und ihr Passwort.
- Passwort der verwaltenden Person vergessen? Auf dem Rechner der App hilft `php artisan user:reset-password <name>`.

### Daten

Nur für die verwaltende Person (ohne Login: für alle).

- **Exportieren:** die ganze Sammlung als eine ZIP-Datei, z. B. zum Umziehen. Der Export läuft im Hintergrund; der Download bleibt 24 Stunden verfügbar.
- **Importieren:** einen Export in eine **leere** Installation einspielen. Danach gelten die Personen und Passwörter aus dem Export.
- **Automatisch sichern:** aus, täglich oder wöchentlich, die letzten N Sicherungen werden aufgehoben. Die Sicherungen liegen auf demselben Rechner; kopiere sie ab und zu woanders hin.
