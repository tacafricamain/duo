# Filters and tabs

[Tables](tables.md)

```php
$table->filters([
    SelectFilter::make('kind')->options(ClientKind::class),
    SelectFilter::make('doctor')->relationship()->searchable(),
    YesNoFilter::make('is_active')->label('Active'),
    DateFilter::make('visits_at')->label('Next visit'),
    TrashedFilter::make(),
]);
```

They are behind a button beside the search field. What is on is above the table as well, as a chip that people can take away. Filters are in the address, so a filtered table can be shared.

## The kinds

### One of a list

```php
SelectFilter::make('kind')->options(ClientKind::class),
SelectFilter::make('company')->options(['Acme' => 'Acme Ltd', 'Globex' => 'Globex'])->multiple(),
SelectFilter::make('doctor')->relationship(title: 'name')->searchable(),
SelectFilter::make('specialism')->column('doctor.field')->options(['Eyes' => 'Eyes', 'Heart' => 'Heart'])->placeholder('Any'),
```

`relationship()` offers the related records. The name of the filter is the method of your model, or give that one: `relationship('doctor')`. With `searchable()` the server searches while someone types. `preload()` gets them all at once, for a short list. `modifyQueryUsing` leaves some out, and those can't be chosen either.

`column()` is the column in the database, if that isn't the name of the filter.

### Yes, no or either

```php
YesNoFilter::make('is_active'),
YesNoFilter::make('visits_at')->filled()->label('Has an appointment')->labels('With', 'Without', any: 'Everyone'),
YesNoFilter::make('owes')->queries(
    yes: fn (Builder $query) => $query->where('balance', '>', 0),
    no: fn (Builder $query) => $query->where('balance', '<=', 0),
),
```

`filled()` asks whether there is something in the column at all.

### Between two days

```php
DateFilter::make('visits_at'),
```

Either day can be left empty. Both days count.

### What was deleted

```php
TrashedFilter::make(),
```

For models with `SoftDeletes`: without what was deleted, together with it, or only that. The buttons for [restoring](actions.md#many-at-once) appear when deleted records do.

### Your own

```php
Filter::make('owes')->label('Owes money')->query(fn (Builder $query) => $query->where('balance', '>', 0)),
Filter::make('amount')
    ->schema([
        TextInput::make('from')->numeric(),
        TextInput::make('to')->numeric(),
    ])
    ->query(fn (Builder $query, array $data) => $query
        ->when($data['from'] ?? null, fn (Builder $query, string $from) => $query->where('balance', '>=', $from))
        ->when($data['to'] ?? null, fn (Builder $query, string $to) => $query->where('balance', '<=', $to)))
    ->indicator(fn (array $data): ?string => ($data['from'] ?? '') === '' ? null : "From {$data['from']}"),
```

By itself a filter is a switch. With `schema()` it has [fields](../forms/fields.md) of its own, and `$data` has what was filled in. What a field doesn't accept, such as letters in a `numeric()` one, counts as empty. `indicator()` is the text of the chip.

An "or" in one filter doesn't undo the others, because Duo puts each of them in brackets.

## Tabs

For the parts of a list that people open most:

```php
$table->tabs([
    TableTab::make('all'),
    TableTab::make('active')->icon(Symbol::Check)->query(fn (Builder $query) => $query->where('is_active', true))->counts(),
    TableTab::make('companies')->label('Only companies')->query(fn (Builder $query) => $query->where('kind', 'company')),
]);
```

They are above the search field, and the open one is in the address. The first tab is open at the start. A table has the tabs together with its filters and its search: those look in the open tab.

| | |
|---|---|
| `query(fn (Builder $query) => ...)` | Which records are in it. Without it: all |
| `label('...')`, `icon(...)` | Without a label: the name |
| `counts()` | How many records there are, behind the label. One more query for each tab |
| `badge('3', 'warning')` | Something else behind the label. It can be a closure. The tones are `neutral`, `primary`, `success`, `warning` and `error`, also for `counts(tone: 'warning')` |
| `visible(...)` | Who has it. For others it doesn't exist, also from the address |
| `matches(fn ($record) => ...)` | For [records that don't come from the database](tables.md#records-from-somewhere-else) |

`$table->tabs([...], default: 'active')` opens another one at the start.

## Settings of all of them

| | |
|---|---|
| `label('...')` | Without it: the name |
| `default(...)` | What it starts with. For a filter with a `schema()`, an array |
| `visible(...)`, `hidden(...)` | Who can use it. For others it does nothing, also from the address |
| `field(fn (Field $field) => ...)` | Changes the field behind it, such as its hint |
| `matches(fn ($record, $state) => ...)` | For [records that don't come from the database](tables.md#records-from-somewhere-else): whether this one stays |

## Where they are

```php
$table->filtersIn('above', columns: 3);
```

| | |
|---|---|
| `filtersIn('sheet')` | At the side of the page. The usual way |
| `filtersIn('menu')` | In a small window below the button |
| `filtersIn('above')` | Always there, above the table |

On a phone they come up from below, wherever they are elsewhere.

```php
$table->filtersOnButton();
```

This applies them when someone presses a button, and not with every choice. For a table that takes long to load.
