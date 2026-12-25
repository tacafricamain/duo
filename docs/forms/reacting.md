# Fields that react to each other

[Forms in PHP](forms.md)

There are three ways. Take the first that does what you need:

| You want to | Use | Asks the server |
|---|---|---|
| Show a field when another one has some value | `visibleWhen()` | No |
| Decide it once, by who it is or what the form is for | `visible()` | Only when the page opens |
| Work something out from what was typed | `live()` | After every change |

## Decided in the browser

```php
Select::make('kind')->options(['person' => 'A person', 'company' => 'A company']),
TextInput::make('company')->visibleWhen('kind', 'company')->requiredWhen('kind', 'company'),
```

This happens at once, also without a connection. When the form is saved, the server asks the same question again. What isn't on the screen then is neither checked nor saved.

| | |
|---|---|
| `visibleWhen()`, `hiddenWhen()` | Also for layouts, tabs and steps |
| `disabledWhen()` | |
| `requiredWhen()` | Fields only |

What you can ask:

```php
TextInput::make('a')->visibleWhen('kind', 'company'),
TextInput::make('b')->visibleWhen('kind', ['company', 'charity']),
TextInput::make('c')->visibleWhen('kind', '!=', 'person'),
TextInput::make('d')->visibleWhen('amount', '>', 1000),
TextInput::make('e')->visibleWhen('has_car'),
```

The last one means "is filled in", or "is on". Two conditions on one field both have to be true. For a list of values, one that matches is enough.

> **Not for secrets.** The browser has the field from the start and only hides it. If someone isn't allowed to know that it exists, use `visible()`.

## Decided by PHP

```php
TextInput::make('salary')->numeric()->visible(fn () => auth()->user()?->role === 'owner'),
TextInput::make('code')->disabledOn('edit'),
```

What this hides **never reaches the browser**: not its name, not its value. The same goes for what someone sends: a value for a hidden or disabled field is ignored.

| | |
|---|---|
| `visible()`, `hidden()` | `true`, `false` or a closure |
| `disabled()`, `readOnly()`, `required()` | The same |
| `visibleOn('create')`, `hiddenOn('edit')`, `disabledOn('edit')` | By what the form is for: `create`, `edit`, or [your own](forms.md#other-settings) |

## Live fields

A `live()` field tells the server about every change. Closures that depend on it get the new value:

```php
TextInput::make('title')->live()->afterStateUpdated(fn (?string $state, Set $set) => $set('slug', Str::slug($state ?? ''))),
TextInput::make('slug'),
Text::make(fn (Get $get) => 'example.com/'.$get('slug')),
```

**Only what looks different is sent back and drawn again.** The other fields aren't touched, so the cursor stays where it is and nothing flickers, also in a long form.

| | |
|---|---|
| `live()` | While typing, 300 ms after the last letter. A choice is sent at once |
| `live(debounce: 800)` | Waits longer |
| `live(onBlur: true)` | When someone leaves the field |
| `live(validate: true)` | Also checks this field at once. Good with `onBlur`, for an email address that has to be new |

Without `live()`, `afterStateUpdated()` still runs, but only with the next click that goes to the server.

A list that depends on another:

```php
Select::make('state')->options(['lagos' => 'Lagos', 'kano' => 'Kano'])->live()->afterStateUpdated(fn (Set $set) => $set('town', null)),
Select::make('town')->options(fn (Get $get) => match ($get('state')) {
    'lagos' => ['ikeja' => 'Ikeja', 'epe' => 'Epe'],
    'kano' => ['wudil' => 'Wudil'],
    default => [],
}),
```

## What a closure can ask for

Almost every setting can be a closure. Name what you need and you get it, in any order:

| | |
|---|---|
| `$get` | Reads another field: `$get('kind')` |
| `$set` | Changes one: `$set('town', null)` |
| `$state` | The value of this field. In a layout, all values inside |
| `$old` | The value before this change. Only in `afterStateUpdated()` |
| `$record` | The record, or `null` if there isn't one yet |
| `$operation` | `create`, `edit`, or your own |
| `$component`, `$schema`, `$livewire` | The field, the form, and your Livewire component |

Anything else is taken from Laravel by its type, as in a controller: `fn (CurrentClinic $clinic) => …`. For `$record` you can use the type of your model: `fn (?Client $record) => …`.

**Names with `$get` and `$set`** are looked up beside the field that asks. Inside a layout with a relationship or `statePath()`, use `../` to go one level up, and `/` to start at the top: `$get('../kind')`, `$get('/kind')`. Conditions such as `visibleWhen('../kind', 'company')` work the same way.
