# Tables

[All pages](../README.md)

A table shows records and lets people search, sort, filter and change them. You describe it in PHP: which records, which columns, and what people can do.

It works in **any Livewire component**. You don't need a panel for it. On a phone it turns into a list by itself.

- [Columns](columns.md): text, dates, money, pictures, and cells that can be changed
- [Filters and tabs](filters.md)
- [Buttons, selecting many and moving records](actions.md)
- [Groups and totals](groups.md)
- [Your own columns and views, and very long tables](custom.md)

## Your first table

Add the trait `WithTables` and a method called `table`. It gets a table, and returns it.

```php
// app/Livewire/Clients.php
namespace App\Livewire;

use App\Models\Client;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Livewire\Component;

class Clients extends Component
{
    use WithTables;

    protected function table(Table $table): Table
    {
        return $table
            ->query(Client::class)
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('doctor.name')->sortable(),
                TextColumn::make('born_on')->label('Date of birth')->date()->sortable(),
            ])
            ->defaultSort('name');
    }

    public function render()
    {
        return view('livewire.clients');
    }
}
```

```blade
{{-- resources/views/livewire/clients.blade.php --}}
<x-duo::page title="Clients">{{ $this->table }}</x-duo::page>
```

That is a search field, columns that people can sort by, 25 clients on a page, and the choice of 10, 50 or 100. What someone searched for and which page they are on is in the address, so they can share it, and the Back button works.

`doctor.name` is the name of the related doctor. Duo gets all doctors of the page in one query.

**Keep the method `protected`**, as here. The browser can call every public method of a Livewire component. Duo refuses these even when they are public, but protected says so more clearly.

### In a panel

A [page](../panels/pages.md) that only has a table needs no view. Leave `$view` out:

```php
// app/Duo/Admin/Pages/Clients.php
namespace App\Duo\Admin\Pages;

use App\Duo\Tables\ClientsTable;
use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;
use Duo\Tables\Table;
use Duo\Tables\WithTables;

class Clients extends Page
{
    use WithTables;

    protected static Symbol $icon = Symbol::Group;

    protected function table(Table $table): Table
    {
        return ClientsTable::configure($table);
    }
}
```

With a list, and pages to add and change a record as well, that is a [resource](../resources/resources.md).

### In a class of its own

```bash
php artisan make:duo-table Clients --generate
```

This makes `app/Duo/Tables/ClientsTable.php`, to use on more than one page. With `--generate` it has a column for everything in the database table that people may see, and filters that fit. Passwords, tokens and what your model hides are left out. Use `--model=` if the model has another name.

### Several on one page

Give each a method of its own: `protected function visits(Table $table): Table`, and `{{ $this->visits }}` in the view. Say what they are called in the address, or they use the same words:

```php
$table->inUrl('visits');
```

Now it is `?visits_search=ada`. `inUrl(false)` keeps the table out of the address.

### In a form, or in a tab

```php
use Duo\Tables\Components\EmbeddedTable;

Tabs::make('Doctor')->schema([
    Tab::make('Details')->schema([TextInput::make('name')]),
    Tab::make('Visits')->schema([EmbeddedTable::make('visits')]),
]);
```

`visits` is the method that describes the table. The component needs `WithForms` and `WithTables`. A table in the dialog of an action can be read and searched, but its own buttons don't work there yet.

## Which records

```php
$table->query(Client::class);
```

```php
$table->query(fn () => Client::query()->where('is_active', true));
```

```php
$table->query(fn () => Client::query()->firstOrFail()->programs());
```

A model, a query, or a relationship of one record. Use a closure if it depends on something in your component.

Only records of this query can be seen, changed or deleted in the table, whatever the browser sends. So put here what someone may not see:

```php
$table->modifyQuery(fn (Builder $query) => $query->where('kind', 'company'));
```

`modifyQuery()` changes the query wherever it came from. That is useful with a table from a class of its own.

### Records from somewhere else

```php
$table->records([
    ['id' => 1, 'name' => 'Lagos', 'visits' => 120],
    ['id' => 2, 'name' => 'Kano', 'visits' => 80],
]);
```

Duo searches, sorts, filters and pages these itself. If an API does that, ask for what it needs:

```php
use Illuminate\Pagination\LengthAwarePaginator;

$table->records(function (string $search, int $page, int $perPage): LengthAwarePaginator {
    $found = Http::get('https://example.com/clients', ['q' => $search, 'page' => $page, 'size' => $perPage])->json();

    return new LengthAwarePaginator($found['data'], $found['total'], $perPage, $page);
});
```

What a closure asks for, it does itself: `$search`, `$sort`, `$descending`, `$filters`, `$page` and `$perPage`. Duo does the others. One that asks for `$page` returns a paginator, as here. In a closure of a column, `$record` is a row: `$record->name`.

`records($rows, key: 'code')` says which value nobody else has. For actions on rows of an API, also say how to find one again: `->findRecordUsing(fn (string $key) => ...)`.

## Searching

The search field is there as soon as a column is [`searchable()`](columns.md#searching-and-sorting). Every word has to be somewhere: "ada 0803" finds Ada with that phone number. Words between quotes stay together. Capitals don't matter, on every database.

```php
$table->searchable(['notes', 'address.city'], placeholder: 'Name, phone or city');
```

This also searches in what isn't a column. `searchable(false)` takes the field away.

## The order

```php
$table->defaultSort('visits_at', 'desc');
```

```php
$table->defaultSort(fn (Builder $query) => $query->orderByDesc('is_active')->orderBy('name'));
```

A click on a heading sorts, a second one turns it around, and a third goes back to this order. Records with the same value are always in the same order, so none is on two pages.

Records without a value come first on MySQL and SQLite, and last on PostgreSQL. Duo leaves that to the database, because anything else would be slow in a long table.

## Pages

```php
$table->perPage(50, [25, 50, 100]);
```

People can only choose from this list. `'all'` can be in it as well, for up to 1,000 records. An empty list takes the choice away.

```php
use Duo\Tables\PageMode;

$table->pages(PageMode::Simple);
```

| | |
|---|---|
| `PageMode::Numbered` | "1–25 of 340", and a button for each page. The usual way |
| `PageMode::Simple` | Only "previous" and "next". Saves counting them, which is slow for a very long table |
| `PageMode::Cursor` | The same, and just as fast on the last page as on the first. [For millions of records](custom.md#very-long-tables) |
| `PageMode::None` | Everything on one page |

## How it looks

```php
$table
    ->heading('Clients', 'Everyone who was here this year')
    ->label('client', 'clients')
    ->recordTitle('name')
    ->striped()
    ->compact()
    ->rowTone(fn (Client $record): ?string => $record->balance > 0 ? 'warning' : null);
```

| | |
|---|---|
| `heading()` | A title above the table, and a line below it |
| `label()` | What people call the records, for "No clients yet" and "3 clients deleted". Without it: the name of the model |
| `recordTitle()` | What one record is called, for a dialog or a screen reader. A column or a closure. Without it: the main column |
| `striped()` | Every other row has another background |
| `compact()` | Lower rows |
| `rowTone()` | A line in a colour at the start of a row: `primary`, `success`, `warning` or `error` |
| `cards()` | Cards beside each other in place of rows |

### On a phone

Below 40 rem (640 pixels) a table is a list: the first column with text is the main line, the second is below it, and a chip below that. Everything else is behind an arrow, so nothing is lost. The space of the table counts and not that of the screen, so a table in a narrow column is a list too.

You can [choose the lines yourself](columns.md#on-a-phone). People select by holding a record, and filters come up from below.

### If there is nothing yet

```php
$table->emptyState(
    title: 'No clients yet',
    text: 'Add the first one, and it is here.',
    actions: [CreateAction::make()->schema([TextInput::make('name')->required()])],
);
```

`picture` is `nothing`, `search` or `done`. When a search or a filter finds nothing, Duo says that by itself, with a button to clear it.

## How it behaves

```php
$table->poll('30s');
```

| | |
|---|---|
| `poll('30s')` | Looks for new records every 30 seconds, while someone looks at the page |
| `deferred()` | Shows the page first and gets the records after that. For a query that takes long |
| `readOnly()` | No actions, no fields and no selecting. It can be a closure |
| `inSession()` | Remembers the search, filters and order for when someone comes back to the page |
| `customView('...')` | Draws it with [a view of your own](custom.md#a-view-of-your-own) |

To get new records from your own code, such as after an event, call `$this->loadDuoTable('table')`.

**Only what changed is sent.** After a search, a sort or another page, that is the rows. The rest of the page isn't drawn again.
