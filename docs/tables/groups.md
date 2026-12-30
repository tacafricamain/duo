# Groups and totals

[Tables](tables.md)

## Groups

```php
$table->groups([
    Group::make('doctor.name')->label('Doctor'),
    Group::make('visits_at')->label('Day')->date()->collapsible(),
    'kind',
]);
```

People choose one of these from a button above the table. Records with the same value are together, below a heading.

```php
$table->groupBy('doctor.name');
```

This groups them from the start.

| | |
|---|---|
| `label('...')` | What it is called in the menu |
| `date()` | One group for each day, for a column that also has a time |
| `title(fn ($record) => ...)` | The heading. It gets the first record of the group |
| `description(fn ($record) => ...)` | A line below it |
| `collapsible()` | People can fold it. `collapsible(collapsed: true)` starts folded |

A group can go on on the next page. Its heading is there again.

## Totals

```php
TextColumn::make('balance')->money('NGN')->summary(Summary::sum(), Summary::average()),
TextColumn::make('visits_at')->date()->summary(Summary::range()),
TextColumn::make('kind')->summary(Summary::count()->label('Known')),
TextColumn::make('company')->summary(Summary::values(limit: 3)),
```

They are in the last row, and count **all records that match**, not only those on this page. With groups, each heading has its own.

| | |
|---|---|
| `Summary::sum()`, `Summary::average()` | |
| `Summary::count()` | How many have something in this column |
| `Summary::range()` | The lowest and the highest |
| `Summary::values()` | The different values in it |
| `Summary::make(fn ($query) => ...)` | Your own |

A total is written as the column is: with `money()`, it is money. `format()` changes that:

```php
TextColumn::make('balance')->summary(
    Summary::make(fn ($query) => $query->where('is_active', true)->count())->label('Active'),
    Summary::sum()->label('Total')->format(fn (mixed $state): string => round((float) $state / 1000).'k'),
),
```

`$query` has all matching records, with the columns of your table.

All totals together take one query, except your own, which take one each.
