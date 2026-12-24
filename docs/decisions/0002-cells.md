# 2. Views get cells, not records

*December 2026*

**Decision.** A hand-written view gets a read-only view model. It asks for `$row->cell('phone')`, which returns escaped HTML. It doesn't get the Eloquent record unless the table opts in with `exposeRecords()`.

**Why.** The record holds everything, including what hidden columns hide from this user. With cells, a custom view can't leak it by accident: a hidden column's cell is empty, and a misspelt name is an error.

**What it costs.** Showing something that isn't a column means adding it to the definition first.
