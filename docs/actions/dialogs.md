# Dialogs of actions

[Actions](actions.md)

An action opens a dialog as soon as there is something to ask. You don't write the dialog itself.

If you'd rather write one yourself, use [`<x-duo::dialog>`](../components/dialogs.md). They look the same.

## Are you sure?

```php
$action->requiresConfirmation()->dialogTitle('Send all invoices?')->dialogText('42 clients get an email.')->submitLabel('Send them');
```

Without your own words it asks "Are you sure you want to do this?", and takes its title and button from the label. To ask only sometimes: `requiresConfirmation(fn (Client $record): bool => $record->is_active)`.

## Something to fill in

`schema()` takes everything a [form](../forms/forms.md) can have. `action()` gets the checked values as `$data`.

```php
Action::make('message')->icon(Symbol::Mail)
    ->schema([
        TextInput::make('subject')->required()->maxLength(80),
        Textarea::make('text')->required(),
    ])
    ->action(fn (array $data) => logger($data['subject'])),
```

Mistakes appear below their field and the dialog stays open. While it is open, only the dialog is sent and drawn again, not the page behind it.

The fields start with the values of the record, if there is one. For others: `fillUsing(['subject' => 'Your appointment'])`, or a closure.

| Method | |
|---|---|
| `schema([...])` | The fields. Or a closure that returns them |
| `columns(2)` | As in a [form](../forms/layouts.md) |
| `fillUsing([...])` | The first values |
| `readOnly()` | Shows the fields, but nothing can be changed |
| `operation('...')` | What [`visibleOn()` and `disabledOn()`](../forms/reacting.md) of the fields compare with |

Only fields that this person can see and change are in `$data`, whatever the browser sends.

### In steps

Put a [wizard](../forms/layouts.md) in the schema. The button of the dialog then appears at its last step.

```php
Action::make('book')->schema([
    Wizard::make('Booking')->schema([
        Step::make('Who')->schema([TextInput::make('name')->required()]),
        Step::make('When')->schema([DatePicker::make('day')->required()]),
    ]),
])->submitLabel('Book')->action(fn (array $data) => logger($data['day'])),
```

### Around the check

`beforeFill()`, `afterFill()`, `beforeValidate()` and `afterValidate()` run at those moments. Return an array from `beforeFill()` or `afterValidate()` to change `$data`:

```php
$action->afterValidate(fn (array $data): array => [...$data, 'phone' => preg_replace('/\D/', '', $data['phone'])]);
```

Around the work itself there are [`before()` and `after()`](actions.md#before-after-and-stopping).

## Something to look at

`dialogContent()` shows a view or other HTML, above the fields if there are any. `submitLabel(false)` leaves out the button that does something:

```php
$action->dialogContent(fn (Client $record) => view('clients.history', ['client' => $record]))->submitLabel(false)->cancelLabel('Close');
```

## Where and how big

| Method | |
|---|---|
| `dialogSize('lg')` | `sm`, `md`, `lg` or `full`. A question is small by itself |
| `sheet()` | From the side of the screen. `sheet('start')` and `sheet('bottom')` choose another side |
| `dismissible()` | Whether a click outside closes it. It does, unless there is something to fill in |

On a phone, all but questions fill the screen.

## More buttons

```php
$action
    ->submitLabel('Send')
    ->cancelLabel('Not now')
    ->extraSubmit('draft', 'Save as draft')
    ->action(fn (array $data, ?string $button) => logger($button === 'draft' ? 'Kept' : 'Sent'));
```

`extraSubmit()` adds a button that does the same with a small difference. Closures get its name as `$button`, which is `null` for the normal one.

`dialogActions([...])` adds other actions at the bottom.

## A dialog from a dialog

Actions in a dialog can open one of their own, as deep as you like. Each dialog keeps its own values and mistakes, and Escape closes only the one on top.

```php
Action::make('invoice')->schema([TextInput::make('amount')->required()])->dialogActions([
    Action::make('refuse')->danger()
        ->schema([Textarea::make('reason')->required()])
        ->closesParents()
        ->action(fn (array $data, Action $parent) => logger($data['reason'].' '.$parent->getRecord()?->getKey())),
])->action(fn (array $data) => logger($data['amount'])),
```

Closures in it get `$parent`, the action of the dialog below. `$parent->getRecord()` is its record, and `$parent->getParent()` goes one further. A record is passed on by itself: without `record()`, the action in a dialog is about the record of that dialog.

Buttons in the fields of a dialog can also read and change them, with [`$get` and `$set`](actions.md#in-a-form). `closesParents()` closes the dialogs below as well when it is done.

## A link that opens a dialog

```text
https://example.com/clients?action=create
https://example.com/clients?action=edit&record=5
```

`action` is the name, and `record` the key of a record, for an action with `model()` and [`authorize()`](actions.md#who-may-use-it). Nothing runs by itself: a link only opens the dialog, if this person may use the action. When the dialog closes, both disappear from the address.

An action without a dialog does nothing here.
