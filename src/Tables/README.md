# Tables

Columns, filters, finding the records, and doing something with many of them.

- `Table` is what a developer describes. `Columns/` and `Filters/` are what it is made of.
- `WithTables` is the trait for a Livewire component, and the only way in from the browser.
- `State` is what someone chose: the search, the filters, the page. It cleans up whatever the browser sends.
- `Sources/` finds the records, in a database or in an array. `CursorPages` is for very long tables.
- `Tables` decides what is drawn again. [Why it works like this](../../docs/decisions/0008-tables.md).
- `Views/` is what the Blade files in `resources/views/tables`, and those of an app, get.

How to use it: [docs/tables](../../docs/tables/tables.md).

Which modules it may use: [tests/Architecture/modules.php](../../tests/Architecture/modules.php).
