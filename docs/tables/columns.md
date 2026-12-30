# Columns

[Tables](tables.md)

`TextColumn::make('name')` shows `$client->name`. With a dot it goes through a relationship: `TextColumn::make('doctor.name')`. Inside JSON works too: `TextColumn::make('settings.city')`.

Everything from a record is escaped. Only `html()` changes that.

## Text

```php
TextColumn::make('name')->strong(),
TextColumn::make('phone')->icon(Symbol::Call)->copyable(),
TextColumn::make('company')->prefix('at ')->muted()->placeholder('Nowhere'),
TextColumn::make('notes')->limit(40),
```

| Method | |
|---|---|
| `label('...')` | Without it: the name. "born_on" becomes "Born on", and "doctor.name" becomes "Doctor" |
| `placeholder('...')` | What to show, a little lighter, if there is nothing. Without it: "–" |
| `default(...)` | The value if there is none |
| `description('...')` | Smaller text below. `above: true` puts it above |
| `prefix('...')`, `suffix('...')` | Before and after the value |
| `icon(...)`, `tone('success')` | An [icon](../icons.md) and a colour: `primary`, `success`, `warning`, `error` or `neutral` |
| `chip()` | In a small box, for a status |
| `strong()`, `muted()`, `mono()` | Bold, lighter, or letters of equal width for codes |
| `copyable()` | A button that copies the value. `copyable('...')` copies something else |
| `limit(40)`, `words(10)` | Shorter. The whole text is in a tooltip |
| `wrap()`, `lines(2)` | Long text goes on on the next line, for as many lines as you say |
| `markdown()` | Shows Markdown. HTML in it is taken out |
| `html()` | Shows HTML as it is. **Only for text that you cleaned before you saved it** |
| `format(fn ($state) => ...)` | Writes it in your own way |
| `state(fn ($record) => ...)` | Works out the value. Then it can't be searched or sorted, unless you say how |
| `tooltip('...')`, `headerTooltip('...')` | A few words when someone points at the cell, or at the heading |
| `url('...', newTab: true)` | Makes the value a link |

Almost all of these can be a closure. It can ask for `$state`, `$record`, `$column`, `$table` and `$livewire`:

```php
TextColumn::make('name')->description(fn (Client $record): ?string => $record->email),
TextColumn::make('email')->url(fn (?string $state): ?string => $state ? "mailto:{$state}" : null),
TextColumn::make('age')->state(fn (Client $record): ?int => $record->born_on?->age)->sortable('born_on'),
```

### Dates, numbers and money

```php
TextColumn::make('born_on')->date(),
TextColumn::make('visits_at')->dateTime('j M Y, H:i', timezone: 'Africa/Lagos'),
TextColumn::make('call_at')->time(),
TextColumn::make('created_at')->since(),
TextColumn::make('balance')->money('NGN', locale: 'en_NG'),
TextColumn::make('visits_count')->counts('programs')->number(),
```

`since()` writes "2 days ago", with the date in a tooltip. `number(2)` has two decimals.

`money()` writes an amount as people do in the language of the app. In English that is "NGN 1,500.00". With `locale: 'en_NG'` it is "₦1,500.00". If you keep amounts in kobo or cents, add `divideBy: 100`. The currency can come from the record: `money(fn (Order $record) => $record->currency)`.

### A status

```php
TextColumn::make('kind')->chip(),
TextColumn::make('is_active')->label('State')->chip()
    ->format(fn (bool $state): string => $state ? 'Active' : 'Archived')
    ->tone(fn (bool $state): string => $state ? 'success' : 'neutral'),
TextColumn::make('company')->chip()->tone(['Acme' => 'primary', 'Globex' => 'warning']),
```

An enum says it itself, with the methods `getLabel()`, `getTone()` and `getIcon()`. Then `chip()` is all you need.

### Lists

```php
TextColumn::make('programs.name')->chip()->limitList(3),
TextColumn::make('languages')->separator(' / '),
TextColumn::make('tags.name')->bulleted(),
TextColumn::make('notes')->splitAt(',')->chip(),
```

An array, or the values of many related records. `limitList(3)` shows three, and "+2". `splitAt(',')` makes a list of text with commas.

## Icons, pictures and colours

```php
IconColumn::make('is_active'),
IconColumn::make('kind')
    ->icon(['person' => Symbol::Person, 'company' => Symbol::Group])
    ->tone(['company' => 'primary'])
    ->labels(['person' => 'A person', 'company' => 'A company']),
IconColumn::make('notes')->boolean(yes: Symbol::Check, no: Symbol::Close, noTone: 'neutral'),
```

True and false are a tick and a cross. `boolean()` does that for any value: is there something or not? A screen reader says `labels()`.

```php
ImageColumn::make('photo')->disk('public')->round()->size(40)->fallback('/images/nobody.png'),
ImageColumn::make('photos')->stacked()->limit(3)->alt('Photos of the visit'),
ColorColumn::make('colour')->code(false),
```

The value is an address, or a path on a disk. `disk('s3', private: true)` makes addresses that work for a short time. `code(false)` shows a colour without its code beside it.

## From related records

```php
TextColumn::make('programs_count')->counts('programs')->sortable(),
IconColumn::make('address_exists')->exists('address'),
TextColumn::make('programs_max_sort')->highest('programs', 'sort'),
```

`counts()`, `exists()`, `sums()`, `averages()`, `lowest()` and `highest()`. The name is that of Laravel's `withCount()` and `withSum()`: `programs_count`, `invoices_sum_total`. A second or third argument changes the query: `counts('visits', fn (Builder $query) => $query->whereNull('cancelled_at'))`.

They are part of the one query for the records. **No column asks the database once per row**, however many rows there are.

## Several in one cell

```php
Stack::make([
    TextColumn::make('name')->strong(),
    TextColumn::make('email')->muted(),
])->label('Client'),
Stack::make([
    IconColumn::make('is_active'),
    TextColumn::make('phone'),
])->beside(),
ColumnGroup::make('Contact', [
    TextColumn::make('company'),
    TextColumn::make('call_at')->time(),
]),
```

A `Stack` is one cell. To search and sort in it, make its columns `searchable()` and `sortable()`. A `ColumnGroup` is one heading above several columns.

## Searching and sorting

```php
TextColumn::make('name')->searchable()->sortable(),
TextColumn::make('company')->searchable(['company', 'notes']),
TextColumn::make('email')->searchable(ownField: true),
TextColumn::make('doctor.name')->searchable()->sortable(),
TextColumn::make('phone')->searchable(fn (Builder $query, string $search) => $query->where('phone', 'like', "%{$search}")),
TextColumn::make('kind')->sortable(fn (Builder $query, string $direction) => $query->orderBy('kind', $direction)->orderBy('company')),
```

| | |
|---|---|
| `searchable([...])` | Looks in other columns of the database |
| `searchable(ownField: true)` | A search field of its own below the heading. On a phone it is with the filters |
| `searchable(fn ...)` | Your own query. `$search` is one word. Duo puts "or" between the columns |
| `sortable('born_on')` | Sorts by another column |
| `sortable(fn ...)` | Your own query |

A column that someone may not see can't be searched or sorted either, not even from the address.

## Who sees it

```php
TextColumn::make('balance')->money('NGN')->visible(fn (): bool => (bool) auth()->user()?->can('see balances')),
TextColumn::make('email')->toggleable(),
TextColumn::make('created_at')->dateTime()->toggleable(hidden: true),
```

`visible()` and `hidden()` are about permission. What is hidden never reaches the browser, and isn't fetched.

`toggleable()` lets people hide and show it themselves, from a button above the table. `toggleable(hidden: true)` starts hidden. With `$table->movableColumns()` they can also put columns in another order.

Their choice is kept for people who signed in, in your app's cache, and in the session for others. If you empty your cache with every release, keep it in your own table: bind a class to `Duo\Tables\Contracts\ColumnChoices` in a service provider.

## Width and place

```php
TextColumn::make('name')->width('40%'),
TextColumn::make('balance')->number()->align('end'),
```

`align()` is `start`, `center` or `end`. Numbers and money are at the end by themselves.

## On a phone

```php
TextColumn::make('name')->avatar()->primary(),
TextColumn::make('phone')->secondary(),
TextColumn::make('visits_at')->dateTime()->onPhone(),
TextColumn::make('company'),
```

| | |
|---|---|
| `primary()` | The main line. Without one: the first column with text |
| `secondary()` | Below it. Without one: the second column with text |
| `onPhone()` | Also there, with its label |
| `avatar()` | A round picture at the start, on every width. `avatar('photo')` is a column with an address. Without a photo, the first letters |

A chip is below the two lines. All others, such as `company` here, are behind an arrow.

## More behind an arrow

```php
$table->details([
    TextColumn::make('notes')->placeholder('Nothing written down'),
    TextColumn::make('created_at')->dateTime(),
]);
```

Each row gets an arrow that opens these below it, on every width.

## Cells that can be changed

```php
TextInputColumn::make('phone')->tel()->maxLength(20),
TextInputColumn::make('balance')->numeric()->minValue(0)->required(),
SelectColumn::make('kind')->options(ClientKind::class),
ToggleColumn::make('is_active'),
CheckboxColumn::make('wants_mail'),
```

Text is saved when someone leaves the cell or presses <kbd>Enter</kbd>, which goes to the next row, as in a spreadsheet. <kbd>Esc</kbd> brings back what was there. The others are saved at once. If something is wrong, it says so below the cell, and nothing is saved.

- **Who may do it:** your policy is asked for `update`, when the cell is drawn and again when it is saved. Others see only the value. Without a policy, say who may: `authorize(fn (Client $record): bool => ...)`, or `authorize(true)` for everyone who sees the table. `disabled()` shows the cell, but nobody can change it.
- **What is allowed:** all [rules of a field](../forms/validation.md), such as `required()`, `unique()` and `rule('...')`. `TextInputColumn` also has `email()`, `tel()`, `numeric()` and `integer()`.

```php
ToggleColumn::make('is_active')
    ->beforeSave(fn (Client $record) => Log::info("{$record->name} is about to change"))
    ->saveUsing(fn (Client $record, bool $state) => $record->forceFill(['is_active' => $state])->save())
    ->afterSave(fn (Client $record) => $record->touch()),
```
