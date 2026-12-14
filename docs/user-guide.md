# Patternarium: user guide

**English** · [Deutsch](user-guide.de.md)

This guide shows where to find what. Installation and operation are covered in the README. In the app you can open this guide at any time with the **question mark** at the top right.

## Contents

1. [Overview](#overview)
2. [Creating a pattern](#creating-a-pattern)
3. [Importing a folder](#importing-a-folder)
4. [The inbox](#the-inbox)
5. [To tidy up](#to-tidy-up)
6. [Finding patterns](#finding-patterns)
7. [The detail page](#the-detail-page)
8. [Where do I set what](#where-do-i-set-what)

## Overview

![The library with tiles, categories and tags](screenshots/en/library-grid.png)

- **Libraries:** the switch at the top centre picks Sewing, Knitting, Crochet, Plotting or All. Each library has its own categories; tags and manufacturers apply everywhere. The app remembers your last choice.
- **Header, right side:** the **magnifier** opens search and filters, the **+** creates something new, the **question mark** opens this guide, the **gear** the settings. With the login on, a circle with your initial is added (sign out, switch person).
- **Sidebar:** the category tree of the chosen library, below it **Inbox** and **To tidy up** with the number of open entries.
- **Tiles:** image, title and manufacturer. Small marks at the top left show your status (bookmark = want to make, needle and thread = in progress, tick = done), a pin at the top right shows open hints.

The **+** offers: **Pattern** (form), **Import folder**, **Files to inbox**, **Category** and **Tag**. The library you have chosen is already set in each.

## Creating a pattern

![The form for creating and editing](screenshots/en/pattern-edit.png)

**+ → Pattern** opens the form. Only the title is required; you can add everything else later.

1. Choose the **library** (under “All” you have to pick one).
2. Drop in **files and images** or choose them with “Browse …”. Large files (A0, projector) are uploaded in pieces, with a progress bar.
3. Check the **properties of each file**: content (instructions, pattern sheet, combined, knitting/crochet chart or motif), for sewing the format (A4, A0, US Letter, projector) and layers, and optionally the language. The app suggests all of it from the file name and, where the name says nothing, from the PDF itself (page size, layers named like sizes).
4. **Title:** as soon as instructions are uploaded, a few suggestions from the text of the PDF appear below the title field. A click appends a suggestion to your title, so that e.g. “Blouse” + “Coffee Party” comes about. Nothing is ever applied automatically.
5. **Manufacturer** (suggestions while typing; new ones are created by themselves), **categories** (several allowed), **tags**, **status** and **difficulty** (one to three spools).
6. **Fact sheet:** depending on the library sizes, fabric recommendation and fabric requirement, yarn, yarn amount, needle size and gauge, notions and usage licence. Empty fields appear nowhere.
7. Choose the **cover** among the images. Without an image of your own the app takes the product photo from the instructions or the first page; in plotting a mockup image or the first motif.

**Plotting:** SVG and PNG files are motifs; files with the same name (`star.svg`, `star.png`) form one motif. For a PNG you switch in the form whether it is a motif or an image.

**Editing** starts with the button on the detail page. If you change the library there, the categories of the old library are removed after a confirmation; everything else stays. A single file can be deleted in the form or put back into the inbox.

## Importing a folder

![The preview of a folder import](screenshots/en/import-preview.png)

**+ → Import folder** brings in an existing collection at once, e.g. `Patterns/Women/Tops/…`. Your original folders stay untouched; the app makes copies.

1. Choose the **library**. If a folder right below the top folder is called Nähen, Stricken or Häkeln, its content goes into that library.
2. Drop the **folder** in or choose it. It is first uploaded into a holding area only.
3. **Check the preview** and correct it.
4. **Take over** creates everything. **Cancel** discards the uploaded files.

### How the app reads your folders

- The **top folder** is only the root and does not become a category.
- A **folder with subfolders** becomes a category. Existing categories are reused, also under another name (Damen, Ladies, Women's → Women; Herren → Men; Children → Kids …).
- A **PDF directly in a category folder** becomes a pattern with one file; the file name is the title.
- A **folder without subfolders** becomes a pattern if a file name contains a keyword (e.g. instructions, pattern sheet, A0, projector) or an image lies in it; the folder name is the title. Otherwise it stays a category with single PDFs and is marked as uncertain.
- **Shop downloads** (knitting and crochet): a folder with exactly one PDF or with a name like `woolshop_12345` is a pattern; the title then comes from the PDF. A wrapper folder that only holds a folder of the same name or a download folder is merged with it (in all libraries).
- **Titles** are cleaned: without article numbers, language words, “final”, “v2” and the like. The original name stays visible in the preview and can be taken with “Use original name”.
- **Knitting or crochet?** Between these two the app suggests the library per pattern (knit, sock → knitting; crochet, amigurumi → crochet) and lets you change it.
- **Skipped** are duplicates (the same file exists already), unsupported formats (e.g. ZIP) and shop supplements such as product safety sheets, terms and conditions or cancellation policies. A supplement can still be taken over as instructions with one click.

### Correcting the preview

- **“is a category” / “is a pattern”** switches a folder; the preview recalculates at once.
- Change **titles, manufacturers and file properties** right in the table.
- **One manufacturer for many:** tick patterns or whole folders, enter the manufacturer at the top and click “Set”.
- **“Take over?”** per row: take over, leave out or put into the inbox.
- **Notes** on the right (e.g. “No manufacturer”) block nothing; after the import they show up under To tidy up.

The keywords (file names, category synonyms, languages, shop supplements, download folders, supported formats) are in the file `config/import.php`. They can be extended there without changing the program.

## The inbox

![The inbox with loose files](screenshots/en/inbox.png)

The inbox collects files that belong to no pattern yet.

- **Putting files in:** via **+ → Files to inbox**, by drag & drop on the inbox page, from the import preview (“to inbox”) or when deleting a pattern.
- **Duplicates:** if a file exists already, the app warns and shows where it is. You decide: “Keep” or “Remove again”.
- **Making patterns:** tick files, then **New pattern from them** (title and properties are suggested from the names) or **Add to an existing pattern**.

## To tidy up

![The list under To tidy up](screenshots/en/hints.png)

To tidy up (Nacharbeiten) lists patterns that still need some care. The hints never block anything and disappear by themselves once the cause is fixed. Patterns with hints carry a pin on their tile.

| Hint | Meaning |
| --- | --- |
| Meaningless title | digits only or a name like “scan_001”; the title suggestions from the PDF appear here too |
| No manufacturer | add who published the pattern |
| No own image | the generated thumbnail does not count |
| File properties guessed | check content, format and layers of the marked files |
| No category | put the pattern into at least one category |
| No files | the pattern has no files yet |
| Possible duplicate | same file, or a very similar title by the same manufacturer |

- **Edit** opens the pattern right away.
- **Dismiss** when a hint is meant to stay (e.g. a pattern without a manufacturer). If the cause comes back later, the hint appears again. **Show dismissed** brings dismissed hints back.
- **Possible duplicate:** usually you put one pattern into the other's categories as well and delete the other.

## Finding patterns

![The library as a list](screenshots/en/library-list.png)

- **Search:** the magnifier or the `/` key. It searches title, manufacturer, tags and fact sheet, case-insensitive; in plotting also the motif names. `Esc` closes an empty search field.
- **Filters:** the **Filters** button at the left above the grid. You can filter by category (sidebar), tag, manufacturer, status and difficulty; for sewing by paper format and layers, for plotting by SVG and PNG. Active filters show as chips that can be removed one by one. Every filtered view has its own address, so you can bookmark it.
- **View:** at the right above the grid, switch between **Tiles** (in three sizes) and **List**. The list also shows library, status and difficulty.
- **Keyboard:** arrow keys move between patterns, `Enter` opens, `Space` or `Ctrl`+click selects, `Esc` clears the selection.
- **Selecting several:** for selected patterns a bar appears that gives all of them a category, a tag, a manufacturer, a status or a difficulty at once.

## The detail page

![The detail page of a pattern](screenshots/en/pattern-detail.png)

- **Cover** on the left; a click enlarges it.
- **Top right:** library and categories (they lead back into the library), title, manufacturer, your **status** to switch right there, the **difficulty**, the **Edit** button and the **tags** (add and remove them right here).
- **Fact sheet:** only the filled fields, measurements in a typewriter font.
- **To tidy up:** open hints of this pattern, collapsed.
- **Files** grouped by content, with badges for format, layers and language. Files in your interface language come first. **View** opens PDFs in the browser, **Download** gets the original file.
- **Plotting:** the motifs sit as a grid of previews above the file list; a click enlarges a motif and offers SVG and PNG for download.
- **Comments**, below them the **image gallery**.
- **Delete** at the very bottom, with a confirmation. If you like, the files go into the inbox; images and comments are deleted anyway. There is no trash.

## Where do I set what

![The settings](screenshots/en/settings.png)

Everything below is behind the **gear** at the top right.

### Appearance

- **Design:** Steampunk (brass, paper and wood), Atelier (calm and plain) or Garnkorb (soft and cosy, lavender and mint).
- **Colour mode:** follow system, light or dark.
- **Language** of the interface: Deutsch or English.
- **Background texture** (paper for Steampunk, stitches for Garnkorb) on or off.

Without the login these settings apply to your browser, with the login to your person. The app remembers library, view and tile size the same way.

### Collection

- **Manage categories:** add your own categories, rename, move and delete empty ones.
- **Merge tags and manufacturers:** turn duplicates such as “Nadelwerk” and “nadelwerk patterns” into one entry.

### People

Without the login, everyone who reaches the app uses it as the same person. **Switch the login on** gives you a name and a password and makes you the **managing person**. Then:

- Everyone signs in like in Jellyfin: click your name, enter your password.
- The collection is shared; each person has their own **status** and settings. Comments show who wrote them.
- Only the managing person adds and removes people, resets passwords and can switch the login off again. Everyone changes their own name and password.
- The managing person forgot their password? On the machine running the app, `php artisan user:reset-password <name>` helps.

### Data

Only for the managing person (without the login: for everyone).

- **Export:** the whole collection as one ZIP file, e.g. to move it. The export runs in the background; the download stays available for 24 hours.
- **Import:** load an export into an **empty** installation. Afterwards the people and passwords of the export apply.
- **Automatic backup:** off, daily or weekly, keeping the last N backups. The backups stay on the same machine; copy them somewhere else from time to time.
