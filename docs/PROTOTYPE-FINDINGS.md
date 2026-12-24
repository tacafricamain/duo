# What the prototypes showed

Phase 0, tasks 0.9 to 0.12. Built and measured on 23 December 2026.

**All four ideas work, so the plan stands.** One method changed (how colours are generated), and the hand-written view needs a slightly different shape than the roadmap first showed.

The code in `prototypes/` is throwaway. It proves the ideas and is not the start of the package. [How to run it](../prototypes/README.md).

| Prototype | Result |
|---|---|
| 0.9 One table, two screens | Works. Same records, order, actions and permissions on both |
| 0.10 Speed against Filament | 2.3 to 3.2 times faster, with replies 5 to 6 times smaller |
| 0.11 Dialogs inside dialogs | Works three deep: text, errors and focus all stay right |
| 0.12 Colours from one seed | Works, but in PHP rather than CSS `color-mix()` |

## 0.9 One table, two screens

One table definition feeds a read-only `TableView`. Duo's screen and a hand-written card screen both draw from it. The hand-written file has no query and no permission check, and it can't show anything the user isn't allowed to see.

What we learned:

- **Views get cells, not the record.** `$row->cell('phone')` returns escaped HTML, is empty for a column this user can't see, and is an error for a misspelt name. Handing over the whole model would also hand over what hidden columns hide. A table can opt in with `exposeRecords()`.
- **Search and sort must follow column visibility.** Otherwise someone can find a hidden value by searching for it.
- **A Livewire island doesn't see the variables around it.** A hand-written view has to pass the table in: `@island(name: 'table', with: ['table' => $this->tableView()])`.
- **Tables and actions should know their model type.** Without that, a closure such as `fn (Client $record)` fails strict static analysis in the developer's own app.

## 0.10 Speed against Filament

The same table in both: 5,000 records, 50 rows, 10 columns, one relation, two row actions with policies, a filter and a five-field edit dialog. Before timing, the script checks that both show the same records and that both dialogs open and save.

| Step | Duo | Filament | Duo reply (zipped) | Filament reply (zipped) | Queries, Duo / Filament |
|---|---|---|---|---|---|
| Open the page | 30 ms | 80 ms | 87 KB (5.0) | 497 KB (16.8) | 3 / 3 |
| Sort | 26 ms | 78 ms | 86 KB (3.8) | 512 KB (16.8) | 3 / 3 |
| Filter | 26 ms | 84 ms | 90 KB (3.8) | 554 KB (17.6) | 3 / 3 |
| Search | 28 ms | 85 ms | 90 KB (3.7) | 553 KB (17.5) | 3 / 3 |
| Open the edit dialog | 6 ms | 14 ms | 7 KB (1.4) | 34 KB (4.1) | 2 / 2 |
| Save the edit dialog | 40 ms | 101 ms | 90 KB (3.8) | 554 KB (17.6) | 6 / 7 |

Times are the middle of 25 rounds. Nine rounds in ten were within 4 ms of that for Duo and 6 ms for Filament. Both run 3 queries for 10 rows and for 100; at 100 rows Duo takes 48 ms and Filament 149 ms.

PHP 8.3.37 with OPcache, Laravel 13.49.0, Livewire 4.4.13, Filament 5.12.7, SQLite, Windows laptop.

**Read these with care:**

- The prototype does much less than Filament: no icons, column manager, bulk selection or grouping. Duo will get slower as it grows. The gap is room to grow into, not a claim to advertise.
- Filament already draws its dialogs separately and runs the same number of queries. The difference is mostly the amount of HTML per row.
- Times leave out starting PHP and Laravel, the network, and the browser drawing the page.

### Budgets for Phase 5

Measured with the same script, so they hold on any machine:

| What | Budget |
|---|---|
| Time for each step | At most 60% of Filament's in the same run (the prototype is at 31 to 43%) |
| Reply for 50 rows by 10 columns | At most 150 KB, 10 KB zipped |
| Opening a dialog | At most 15 KB, and never queries the list |
| Queries for a list with one relation | 3, whatever the row count |

## 0.11 Dialogs inside dialogs

Edit a client, add a doctor from that form, add a speciality from *that* form. Each result is selected in the form underneath, whose text is untouched.

How it works:

- The stack (which action, on which record) is locked, so the browser can't edit it. What the user types is kept apart from it, one set per level.
- Every request walks the stack from the bottom, finding and authorizing each level again. If permission is lost while a dialog is open, saving is refused.
- Every call names its level. A double click opens one dialog, and a double submit saves once.
- The dialogs are native `<dialog>` elements, so the browser handles stacking, Escape and trapping focus.

Only a real browser showed these, so Phase 4 needs browser tests for them:

- Focus must go back to the button that opened the dialog, set by Duo. The browser forgets when the server removes a dialog.
- It must happen at once. Waiting for an animation frame took up to 290 ms, long enough to lose a key press.
- If the button is gone (its row was deleted), focus goes to the page heading.
- `wire:ignore.self` is needed on `<dialog>`, or a redraw closes it.

Still to solve in Phase 4: snackbars appear behind an open dialog, and each extra dialog darkens the page further.

Worth knowing: a doctor added from the inner dialog stays added if the outer form is then cancelled.

## 0.12 Colours from one seed

Three methods, tried on 13 seeds including yellow, white, black and neon green:

| Method | Difference from the design at the default seed | Unreadable colour pairs | Tints keep the seed's hue |
|---|---|---|---|
| `color-mix()`, as in our current panels | Up to 86 of 255 | 24 | No |
| `color-mix()` with corrected values | None | 23 | No |
| Calculated in PHP (OKLCH) | None | 0 | Yes, within 4° |

Blues are the exception: they keep the sky-blue tint the design has, which sits about 24° from the button colour. That step fades out for other hues, where it turned red pink and green olive.

CSS can't check contrast, so a yellow brand gets white text on yellow. PHP can: it darkens the button colour only as far as needed and reports that it did, which is the warning task 1.2 asks for. The palette is about 30 CSS variables, so apps can still override any of them.

## Also found

- **A provider's place in the list matters.** Filament registers a Livewire hook while booting, and loading Livewire first silently turned its partial redraws off. My first measurements were wrong because of it. Duo should not depend on load order, and `duo:doctor` should check it if it ever does.
- **`openspout`, which Filament uses for spreadsheets, has an open high-severity advisory** ([GHSA-84qc-g7hh-cwgg](https://github.com/advisories/GHSA-84qc-g7hh-cwgg)): a crafted XLSX or ODS file can exhaust memory. Composer refused to install it here, so the benchmark leaves it out. Check it again before choosing a library for tasks 8.12 and 8.13.

## Not covered

- Only a Chromium browser. Safari, Firefox and screen readers are untested.
- The million-row table (5.25) and slow phones (12.2) come later.

Added on 24 December: the focus checks are now browser tests, and the PHP tests also pass on MariaDB 10.4 and PostgreSQL 19 (in its PGlite build). PostgreSQL needed one fix: its `like` is case-sensitive, so search uses `ilike` there. MySQL itself is still untested.
