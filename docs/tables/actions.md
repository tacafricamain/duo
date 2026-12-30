# Buttons, selecting many and moving records

[Tables](tables.md)

Everything here is an [action](../actions/actions.md): it can ask first, open a form, and ask your policy.

## For one record

```php
$table->rowActions([
    EditAction::make()->schema([TextInput::make('name')->required()]),
    Action::make('archive')->icon(Symbol::Archive)->authorize('update')
        ->action(fn (Client $record) => $record->forceFill(['is_active' => false])->save())
        ->successMessage('Archived'),
    DeleteAction::make(),
]);
```

One or two are icons at the end of the row. Three or more are in a menu. `rowActions([...], inline: true)` never makes a menu.

[Edit, view, copy, delete and restore](../actions/built-in.md) are ready to use. Buttons that someone may not use aren't sent to the browser. When one is pressed, the record is looked up again in the query of your table, and your policy is asked again.

### A click on the row

```php
$table->rowUrl(fn (Client $record): string => "/clients/{$record->id}");
```

```php
$table->rowActions([ViewAction::make()->schema([TextInput::make('name')])])->rowAction('view');
```

The whole row is a link, or starts one of its actions. With the keyboard and for a screen reader, the main column is the link. A real link opens in a new tab with the middle button of the mouse.

## Above the table

```php
$table->topActions([
    CreateAction::make()->schema([TextInput::make('name')->required()]),
]);
```

## Many at once

```php
$table->bulkActions([
    BulkAction::make('archive')
        ->icon(Symbol::Archive)
        ->authorize('update')
        ->requiresConfirmation()
        ->each(fn (Client $record) => $record->forceFill(['is_active' => false])->save()),
    DeleteBulkAction::make(),
]);
```

As soon as there is a bulk action, people can select:

- **One by one**, or a range with <kbd>Shift</kbd>
- **This page**, with the box in the heading
- **Everything that matches** the search and the filters, also on other pages
- **On a phone** by holding a record, and then tapping others

`each()` runs for every record. They are fetched 200 at a time, so it works for 100,000 as well. `each(..., chunk: 50)` changes that. For so many, a [queued job](https://laravel.com/docs/queues) is better: people don't have to wait for it.

**Your policy is asked about every single record.** Those that someone may not change are left out, and the message says how many. If the policy has a method for all of them, such as `deleteAny()`, that decides who sees the button.

For something with all of them together, use `action()`:

```php
BulkAction::make('mail')->icon(Symbol::Mail)->authorize(true)
    ->schema([TextInput::make('subject')->required()])
    ->action(fn (Collection $records, array $data) => Log::info($data['subject'], $records->pluck('email')->all()))
    ->successMessage('On its way'),
```

It can ask for `$records` and `$count`.

`DeleteBulkAction` has an "Undo" button if the model has `SoftDeletes`. `RestoreBulkAction` and `ForceDeleteBulkAction` are there while the table shows [deleted records](filters.md#what-was-deleted).

### Who can be selected

```php
$table->selectable(fn (Client $record): bool => ! $record->is_active)->selectsAtMost(500);
```

This also counts for "everything that matches". `selectable(false)` takes the boxes away.

## Moving records

```php
$table->reorderable('sort');
```

`sort` is a column with a whole number. People press a button above the table and then drag records, or use the arrow keys. For a many-to-many relationship, the column can be in the table between the two.

Who may do this: `reorder()` of your policy, or else `update()` for the record that is moved. `reorderable('sort', authorize: fn (): bool => ...)` decides it here.

To save the order in another way:

```php
$table->reorderable(using: fn (array $keys) => cache()->put('order', $keys), authorize: true);
```

While moving, the table shows at least 200 records on a page, because a record can only be moved among those it shows.
