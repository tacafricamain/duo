# Your own columns and views, and very long tables

[Tables](tables.md)

## A column of your own

For one table, a view is enough:

```php
ViewColumn::make('balance')->view('clients.balance', ['most' => 5000]),
```

The view gets `$state`, `$record`, `$column` and what you add. It is drawn once for every row, so keep it small.

For several tables, make a class:

```bash
php artisan make:duo-column StarRating
```

```php
// app/Duo/Columns/StarRating.php
namespace App\Duo\Columns;

use Duo\Tables\Columns\Column;
use Illuminate\Database\Eloquent\Model;

class StarRating extends Column
{
    private int $most = 5;

    public function most(int $most): static
    {
        $this->most = $most;

        return $this;
    }

    protected function draw(mixed $state, Model $record): string
    {
        $full = max(0, min($this->most, (int) $state));

        return '<span role="img" aria-label="'.$full.' / '.$this->most.'">'.str_repeat('★', $full).str_repeat('☆', $this->most - $full).'</span>';
    }
}
```

```php
StarRating::make('stars')->most(3)->sortable()->placeholder('Not rated'),
```

It has everything that other columns have: label, tooltip, sorting, totals. `draw()` returns HTML, so **escape what comes from the record**: `e($state)`. It isn't called when there is no value.

The command makes a view as well. Without one, as here, a long table is a little faster. Put `column.stub`, `column.blade.stub` or `table.stub` in `stubs/duo`, and the commands use those.

## A view of your own

You can draw the whole table yourself. Duo keeps doing the rest: the query, searching, permissions. For the list of a resource, [a command writes the first version](../resources/own-view.md).

```php
$table->customView('clients.table');
```

```blade
{{-- resources/views/clients/table.blade.php --}}
<section id="{{ $table->id }}" wire:key="{{ $table->id }}">
    <x-duo::search :label="$table->placeholder()" wire:model.live.debounce.300ms="{{ $table->path('search') }}" />

    @forelse ($table->rows() as $row)
        <article wire:key="{{ $row->key }}">
            <h3>{{ $row->cell('name') }}</h3>
            <p>{{ $row->cell('phone') }}</p>
            {{ $row->actions() }}
        </article>
    @empty
        <p>Nobody found.</p>
    @endforelse

    @if ($table->next())
        <x-duo::button variant="text" wire:click="{{ $table->next() }}">Next</x-duo::button>
    @endif
</section>
```

| `$table->` | |
|---|---|
| `rows()`, `sections()` | The records of this page, or in groups |
| `columns()` | With `label`, `sorted` and `sortClick` |
| `path('search')`, `value('search')` | For `wire:model`, and what is in it now. Also `sort`, `page`, `perPage`, `group` and `filters` |
| `change('sort', '-name')` | For `wire:click` |
| `previous()`, `next()`, `pageNumbers()`, `total()` | `previous()` and `next()` are for `wire:click`, and `null` if there is no such page |
| `filters()`, `chips()` | The form with the filters, and what is on |
| `pagination()` | Duo's own page numbers |
| `tabs()` | With `name`, `label`, `icon`, `badge`, `badgeTone`, `isOpen` and `click` |
| `actions()`, `bulkActions()`, `emptyState()` | |

`{{ $body }}` prints Duo's own rows and pages. With that, you only write what is around them.

| `$row->` | |
|---|---|
| `cell('name')` | What is in a cell, as HTML that is safe to print |
| `actions()`, `details()`, `avatar()` | |
| `url()` | Where a click on the row leads, or `null` |
| `key`, `title()`, `tone()`, `isSelectable()` | |

A row gives you **cells and not the record**, so that nothing gets into the page by accident that this person may not see. If you need the record, say so with `$table->exposeRecords()`, and use `$row->record`.

## Very long tables

Duo is made for them. With a million records in SQLite on a laptop, a page took 95 ms with page numbers, 42 ms without counting, and 56 ms with a cursor on page 19,800. A page of 50 records takes three queries: how many there are, the records, and the related ones. It is the same number for 10 rows and for 100.

For hundreds of thousands of records or more:

1. **Give the database an index** for what you sort by: `$table->index(['created_at', 'id'])` in a migration.
2. **Don't count.** `PageMode::Simple` leaves out "of 1,204,331", which takes longest.
3. **Use a cursor.** With `PageMode::Cursor` the last page is as fast as the first. The database starts after the last record it showed, and doesn't walk past all others.

```php
$table->pages(PageMode::Cursor)->defaultSort('id', 'desc');
```

With a cursor people can sort only by columns of the table itself, and not by those of a relationship or by a count.

4. **Search less.** Finding text in the middle of a word has to look at every record. Search in one or two columns, or give one your own query: `searchable(fn (Builder $query, string $search) => $query->whereFullText('notes', $search))`.
5. **`deferred()`** shows the page while the records are still on their way.
