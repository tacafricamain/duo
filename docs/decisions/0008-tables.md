# 8. A table is drawn in two parts, and rows without Blade components

*December 2026*

**Decision.**

- What someone chose in a table is in one public array of the component. All of it is cleaned up in one place: a column that can't be sorted, a page size that isn't offered or a filter that this person may not see counts as not chosen.
- Searching, sorting and turning the page send only the records. A filter sends the whole table, because its chips are outside of the records. Nothing sends the rest of the page.
- The rows are put together in PHP, not by a Blade component for each cell. The buttons in a row are drawn once by Blade for each look, and filled in for every record after that.
- On a phone the same HTML is a list, by CSS alone. There is no second version of the records in the page.
- What is selected is kept in the browser. The server hears about it when someone does something with it. "All that match" is sent as the search and the filters, not as a list of keys. Whoever may not change one of the records doesn't change that one.
- With a cursor, each page asks for "the same value and a higher key" and then for "a higher value", as separate questions.

**Why.**

- Most of the time that a list takes is drawing it. A Blade component for each of 500 cells takes longer than everything else together.
- Two versions of each record, one for a phone and one for a desk, double what is sent, and only one of them is ever seen.
- A checkbox that asks the server is slow on a phone, and selecting 5,000 records would send 5,000 keys back and forth.
- One question with "or" makes a database read all records from the first on, even with an index. That made page 19,800 of a million records four times slower than the first. Two questions take the same time on every page.

**What it costs.** A column draws HTML by hand, so it has to escape what comes from a record itself. A view of your own is always sent as a whole, because Duo doesn't know where it has the records. A page with a cursor asks the database one or two more things. The order of records without a value is that of the database: first in MySQL and SQLite, and last in PostgreSQL when sorted from low to high.

**How fast it is.** `composer bench` compares a table with the same one in Filament, and `composer bench:million` goes through a million records. GitHub runs both for every change. [The results](../PROTOTYPE-FINDINGS.md#the-real-tables-after-phase-5).
