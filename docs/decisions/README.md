# Decisions

Short records of choices that are expensive to change later: what we decided, why, and what it costs. The general ones (Livewire, one package, supported versions) are in [ROADMAP.md, section 3](../../ROADMAP.md#3-technical-decisions).

1. [Modules depend one way only](0001-modules.md)
2. [Views get cells, not records](0002-cells.md)
3. [The palette is calculated in PHP](0003-palette.md)
4. [Built assets exist only on release tags](0004-assets.md)
5. [Page settings are static, and read only if they are there](0005-page-settings.md)
6. [Forms are drawn in parts, and simple conditions run in the browser](0006-forms.md)
7. [A button says which action it is, and never what it may do](0007-actions.md)
8. [A table is drawn in two parts, and rows without Blade components](0008-tables.md)
9. [A resource finds its records in one place, and its screens are files that may be there](0009-resources.md)

To add one, copy the shape of an existing record and use the next number. Don't rewrite a decision that changed: add a new record, and link to it from the old one.
