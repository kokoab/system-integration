# Talaan design rules

The owner chose Talaan on 7 December 2026 and asked for a cleaner, more modern and more consistent version. This document decides the look. [SCOPE.md](SCOPE.md) decides what the system does.

## Built with Bootstrap

Bootstrap 5 supplies the grid, forms, tables, dialogs and the small-screen menu. Talaan's tokens override its variables in one stylesheet, `public/css/talaan.css`, so every page shares the same colours, type, spacing and shapes. Pages use the shared Blade components in `resources/views/components/`, never raw Bootstrap markup for something a component already covers.

## What stays

The idea of a notebook or record book, the blue sidebar whose current item opens into the page, the student's name in Playwrite, blue for posted grades, the red margin line before grades, and buttons with one round end.

## What changes

| Owner's feedback | Rule |
|---|---|
| The green is off | White paper, blue ink and a red margin, like a notebook. No green page or table backgrounds |
| The serif is off | One sans-serif family for the whole interface, including the logo. Playwrite is the only other font |
| Squares, rounded shapes and circles are mixed | Two shapes only, defined below |
| Tables stretch from end to end | Every table sits in its own card with space around it |
| Lia's part needs icons or an avatar | An avatar beside every person, and icons on key facts |
| Navigation on small screens | A menu button that opens the same items (superseded the icon rail and mobile app, 17 Dec 2026) |

## Shapes

1. **Tab: things you press, choose or fill.** Square end with 8 px corners, opposite end fully round. Used for buttons, filter chips, the current navigation item, the current page number, and the filled part of bars. The navigation tab joins the page on its square side, so its round end faces left. Everywhere else, the round end faces right.
2. **Soft rectangle: things that hold content.** 12 px corners for cards, tables and panels, 16 px for dialogs. 8 px corners for fields, selects, icon buttons, avatars, status tags and counts.

On anything under 24 px high, such as thin bars and the counts on the icon rail, corners are about a third of the height so they don't turn into pills.

No circles, full pills or sharp squares. An outlined box around the student ID isn't needed; use an icon and text. Icons keep their own shapes.

## Color

| Name | Value | Job |
|---|---|---|
| Paper | `#FFFFFF` | Cards, tables, fields, panels |
| Desk | `#F5F7FC` | Page background and the current navigation item |
| Cover blue | `#2340B8` | Sidebar, primary button, links, posted grades, chart |
| Blue tint | `#E8EDFB` | Selected row, avatars, counts, quiet tags |
| Ink | `#1B2136` | Main text |
| Soft ink | `#566079` | Supporting text |
| Rule | `#DCE3F1` | Card borders and row lines |
| Field edge | `#7A859E` | Field and secondary button outlines |
| Red pen | `#B3261E` | Errors, and at lower strength the margin line before grades |

The margin line appears only beside a column of grades, never as decoration.

## Type

Hanken Grotesk for everything, including the logo: 400, 500 and 600 only. Its figures are tabular by default, so grades line up. Page title 28, section title 18, body and tables 16 or 15, supporting text 14 or 15, key figures 32. Tabular figures for every number. Hanken Grotesk's bullet is square, so hidden passwords use Inter for round dots. Playwrite is used once per screen at most, for the signed-in student's own name.

## People and icons

- Avatar: initials on blue tint, or a photo if one is added later. 40 px in rows, 64 px in the student's own card, 56 px in panels.
- One icon set (Lucide), 20 px, one stroke weight. Icons mark navigation, key figures, facts such as course and student ID, status and actions. Don't put one on every line of text.

## Tables

- A table is a card with a border, 12 px corners and the page margin on both sides. Its header and paging belong to the card. Search and filters sit above it: search first on the left with its label, then the filters.
- Columns have a minimum and a flexible width. The name column takes spare space up to a limit, and the content area stops growing at 1280 px.
- When space runs out, columns leave in this order: Registered, Subjects, Course. On Subjects, Units leaves first. They stay available in the detail panel. If the hidden column is the one the table is sorted by, a Sort by select appears beside the filters. Nothing is cut off mid-word and type never shrinks to fit.
- While someone searches, filter chips count the results.
- Under 992 px, every control is at least 44 px high, including paging arrows and close buttons.
- Columns that can be sorted show a small sort icon, with a stronger one on the current column.
- Rows are about 60 px with two lines, the header about 44 px with readable text.

## Screen sizes

A website only, built with Bootstrap (17 Dec 2026). The mobile app and separate iPad layouts are out of scope.

| | Navigation | Tables and panels |
|---|---|---|
| 992 px and wider | 224 px sidebar with icons and names | Tables in cards |
| Under 992 px | A top bar with a menu button that opens the same items, with icons and names | Tables scroll inside their card; nothing scrolls the whole page sideways |

The page title tells people where they are. Menu and icon buttons have an accessible name and a target of at least 44 px.

## Words on screen

Every piece of text is a label, a value, an action, or a message the person needs right now. Anything else goes.

- No line under a key figure. "Average 1.69", "Grades posted 4 of 5" and "Units 15" are complete.
- No line under a title that explains or repeats it. No "A longer bar is a better grade"; the chart's axis says it.
- No text that describes the interface, reassures or fills space.
- A second line is fine when it is data someone scans for, such as an email under a name or a teacher under a subject.
- If a screen needs a sentence to be understood, fix the screen.
- No date beside Dashboard. The device already shows it.
- The same situation uses the same words for every role, such as "Can't connect. Check your connection."
- The same situation uses the same button too. "Try again" is primary when it is the only action on the page. If the page already has a primary button, the one inside an empty list is secondary.

## Entering grades

The grade column works like a spreadsheet. Nothing is sent until the teacher saves.

1. Click or tap a grade, empty or posted, and it becomes a field in the same spot. The value is selected, and nothing around it moves. A double click works too.
2. Type. Enter or the down arrow moves to the next student, Tab moves on, Escape restores the old grade.
3. An edited grade is marked in place: blue tint behind it, with the old grade struck through beside it if there was one.
4. One **Save grades** button covers the whole class, however many grades were edited. It sits at the top right with the page title, and stays in view while scrolling. It is disabled until something changes.
5. A wrong grade keeps its field outlined in red with the reason directly below the number: "1.00 to 5.00". Save takes the teacher to it.

There is no Change, Save or Cancel button in a row, no "Ready to post" status, and no second bar at the bottom. Filters are All, No grade and Graded.

If only empty grades were filled, Save saves at once and a short message confirms it. If any posted grade was changed, Save opens one dialog that lists those changes. Its title counts the posted grades being changed, and its button saves everything: "2 posted grades will change", "Save grades".

A class list shows all its students without paging, so an unsaved grade is never on a hidden page. On small screens it stays one card with rows, because grades are read and filled as a column.

## Dialogs

A dialog appears only when someone is about to lose or overwrite something, or needs to fill in two or more fields. Signing out loses nothing, so it happens at once; only unsaved grades ask first. It should show the thing itself, so people can decide by looking.

- 480 px wide for a decision, up to 560 px for a form or a list. 16 px corners, a soft shadow, and the page dimmed behind it with ink at 40%.
- **Header:** a 48 px icon tile (blue tint, or red tint for deleting), the title at 20, and a close button. **Body:** the actual record, person or list. **Footer:** a divided strip on Desk color with the actions at the right.
- The title names the action and its subject, with a question mark when it asks for a decision: "Drop Ethics?". The buttons repeat the verb: "Save 6 grades", "Delete subject". Never "Yes" or "OK".
- Changed grades are shown as rows: avatar, name, old grade struck through, an arrow, the new grade large in blue. This is the moment the notebook idea earns its place.
- Success is never a dialog. It is a short message at the bottom that leaves by itself.
