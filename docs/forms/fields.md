# Fields

[Forms in PHP](forms.md)

Every field starts with `make()` and the name of a column:

```php
TextInput::make('first_name'),
```

They are in `Duo\Forms\Components`.

| To ask for | Use |
|---|---|
| A line of text, a number, an email address, a password | [TextInput](#text) |
| More text | [Textarea](#more-text) |
| One or more from a list | [Select](#select), [Radio](#radio), [ToggleButtons](#togglebuttons), [CheckboxList](#checkboxlist) |
| Yes or no | [Checkbox and Toggle](#yes-or-no) |
| A day or a time | [DatePicker, TimePicker, DateTimePicker](#dates-and-times) |
| Nothing | [Hidden](#hidden) |

## What every field has

| | |
|---|---|
| `label('Date of birth')` | Without it, the name is used: `first_name` becomes "First name", `doctor_id` becomes "Doctor" |
| `hint('As it is on the ID card')` | Small text below it |
| `placeholder('name@example.com')` | An example inside it. It isn't a label: it disappears while typing |
| `default('person')` | The value in a new record. Can be a closure |
| `required()` | See [checking](validation.md) |
| `disabled()` | Shown, but can't be changed and **isn't saved** |
| `readOnly()` | Shown, can't be changed, and **is saved**. For a value that PHP fills in |
| `autofocus()` | Puts the cursor here when the page opens |
| `marksOptional(false)` | Doesn't say "(optional)" |
| `columnSpan(2)`, `columnSpanFull()` | [How wide it is](layouts.md#columns) |
| `extraInputAttributes(['data-x' => 1])` | More HTML attributes on the control itself |
| `extraAttributes(['class' => 'mine'])` | The same on a box around the whole field |
| `key('billing-name')` | Only needed if closures make two fields with the same name change places |

## Text

### TextInput

```php
TextInput::make('name')->maxLength(80),
TextInput::make('email')->email(),
TextInput::make('phone')->tel()->placeholder('0803 555 0100'),
TextInput::make('website')->url(),
TextInput::make('password')->password()->autocomplete('new-password'),
TextInput::make('fee')->numeric()->prefix('₦')->suffix('a session')->minValue(0),
```

**What kind of text.** Each of these also checks it, and shows the right keyboard on a phone.

| | |
|---|---|
| `email()`, `url()`, `tel()` | |
| `numeric()`, `integer()` | A number. PHP gets one too, not text. `minValue(0)`, `maxValue(100)` are its limits |
| `password()` | Hidden, with a button to show it. `password(revealable: false)` leaves out that button |
| `timezone()` | The name of a time zone, such as `Africa/Lagos` |
| `inputMode('decimal')` | Only changes the keyboard |

**Around the text**

| | |
|---|---|
| `prefix('₦')`, `suffix('kg')`, `icon(Symbol::Search)` | |
| `copyable()` | A button that copies it |
| `characterCount()` | Counts the letters, out of `maxLength()` |

**Length**: `minLength(3)`, `maxLength(80)`, or exactly `length(11)`.

**Help while typing**

| | |
|---|---|
| `datalist(['Lagos', 'Abuja'])` | Suggestions. Other text is fine too |
| `mask('9999 999 9999', strip: ' ')` | Puts the spaces in while someone types. `9` is a digit, `a` a letter and `*` either. `strip` takes them out again before saving |
| `stripCharacters([',', ' '])` | Takes out characters without a mask, from `25,000` for example |
| `autocomplete('username')` | What the browser may fill in. `autocomplete(false)` turns that off |
| `autocapitalize('words')` | Capital letters on a phone: `words`, `sentences`, `characters` or `none` |
| `trim(false)` | Keeps spaces at the start and end. They are removed otherwise, except in passwords |

An empty field is saved as `null`.

### More text

```php
Textarea::make('notes')->rows(3)->maxLength(500)->characterCount(),
```

It grows with the text. `rows()` is its height to begin with, 4 lines without it. `minLength()` works as well.

## Choosing from a list

The options are an array, a collection or an enum:

```php
Select::make('size')->options(['s' => 'Small', 'm' => 'Medium', 'l' => 'Large']),
Select::make('city')->options(['North' => ['kano' => 'Kano'], 'South' => ['lagos' => 'Lagos']]),
Radio::make('kind')->options(ClientKind::class),
```

- An array inside the array is a group. Only a select shows those.
- An enum can have the methods `label()`, `description()`, `icon()` and `tone()`. They are used where they make sense. If the column has an enum cast, so does the value you get.

**Only what is on the list is accepted**, whatever the browser sends. That is checked again when the form is saved.

| | |
|---|---|
| `descriptions(['s' => 'Up to 5 people'])` | A line below an option. For `Radio` and `CheckboxList` |
| `disableOptionWhen(fn (string $value) => $value === 'l')` | Shown, but can't be chosen |

### From another table

```php
Select::make('doctor_id')->relationship(),
```

This finds the relationship `doctor()` of the model by the name of the field, and shows the column `name`. To say it yourself:

```php
Select::make('doctor')->relationship('doctor', 'name', fn (Builder $query) => $query->where('is_working', true)),
```

What the query leaves out can't be chosen, also not by someone who changes the page. A record that was already chosen before stays valid.

| | |
|---|---|
| `optionLabelUsing(fn (Doctor $record) => "{$record->name}, {$record->field}")` | More than one column as the text |
| `pivotData(['added_by' => 1])` | Columns to fill in the table between two others. A closure gets the `$key` of the record that is added |

A relationship with **several** records, `belongsToMany` or `morphToMany`, works with `CheckboxList`, and with `Select` and `ToggleButtons` after `multiple()`. Records that this user can't see stay attached.

### Select

```php
Select::make('languages')->multiple()->searchable()->maxItems(3)->options(['en' => 'English', 'yo' => 'Yoruba', 'ig' => 'Igbo', 'ha' => 'Hausa']),
```

| | |
|---|---|
| `searchable()` | Adds a search box. With `relationship()`, the server searches while someone types, so a table can be of any size |
| `preload()` | Puts all options in the page after all. For short lists |
| `multiple()` | More than one. `minItems(1)` and `maxItems(3)` limit how many |
| `yesNo()` | Has "Yes" and "No", and saves `true` or `false`. `yesNo('On', 'Off')` changes the words |

Options from somewhere else, such as an API:

```php
Select::make('postcode')->searchUsing(
    search: fn (string $search): array => Http::get('https://example.com/postcodes', ['q' => $search])->json(),
    labels: fn (array $values): array => array_combine($values, $values),
),
```

A select from another table can also have buttons that make a new record or change the chosen one, in a dialog: [`createOption()` and `editOption()`](../actions/built-in.md#a-new-option-in-a-select).

`search` returns the options for what was typed. `labels` returns the text for values that were chosen before. It also decides what is valid: a value it doesn't return is refused.

### Radio

```php
Radio::make('plan')->options(['basic' => 'Basic', 'plus' => 'Plus'])->descriptions(['plus' => 'With text messages'])->default('basic'),
Radio::make('wants_mail')->label('Can we send you news?')->yesNo()->inline(),
```

`inline()` puts them next to each other.

### ToggleButtons

```php
ToggleButtons::make('state')->options(['open' => 'Open', 'waiting' => 'Waiting', 'closed' => 'Closed'])
    ->tones(['open' => 'success', 'waiting' => 'warning', 'closed' => 'error'])
    ->icons(['open' => Symbol::CheckCircle]),
ToggleButtons::make('period')->options(['day' => 'Day', 'week' => 'Week', 'month' => 'Month'])->grouped(),
```

For a few short options. `grouped()` joins them into one bar, `multiple()` lets people pick more than one, and `yesNo()` works too.

### CheckboxList

```php
CheckboxList::make('days')->options(['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday'])->optionColumns(3)->selectAll()->minItems(1),
```

| | |
|---|---|
| `optionColumns(3)` | On a phone there is always one |
| `searchable()` | A search box above it |
| `selectAll()` | A button that ticks everything, or everything that was found |
| `minItems(1)`, `maxItems(3)` | How many |

## Yes or no

```php
Checkbox::make('agrees')->label('They accept the terms')->accepted(),
Toggle::make('is_active')->label('Active')->default(true)->atEnd(),
```

Both save `true` or `false`. A checkbox is for something you agree to, a toggle for something that is on or off. `atEnd()` puts the switch at the end of the line. `accepted()` means it has to be ticked: `required()` is happy with "no" as well.

## Dates and times

```php
DatePicker::make('born_on')->maxDate('today'),
TimePicker::make('opens_at')->minTime('07:00')->maxTime('20:00')->minutesStep(15),
DateTimePicker::make('visits_at')->timezone('Africa/Lagos')->minDate('today'),
```

People can type or use the calendar. The order of day and month follows their browser.

| | |
|---|---|
| `minDate()`, `maxDate()`, `minTime()`, `maxTime()` | Text such as `2026-03-14` or `+3 months`, a date object or a closure |
| `disabledDates(['2026-12-25'])` | Days that can't be chosen |
| `minutesStep(15)` | The times in the list. Others can still be typed. 30 without it |
| `seconds()` | Also asks for seconds |
| `format('d-m-Y')` | How it is saved, for a column that holds text. You don't need it for a date column |
| `locale('nl')` | The language of the calendar, if it isn't that of the app |

**Time zones.** A `DateTimePicker` saves in the time zone of your app, which is usually UTC. `timezone()` is that of the person who fills it in, and can be a closure: `timezone(fn () => auth()->user()->timezone)`.

## Hidden

```php
Hidden::make('added_by')->default(fn () => auth()->id()),
```

Not on the page, but saved. The browser can't change it, so it is safe for something like this. If a script on your page has to set it, add `changeableInBrowser()`, and then check the value like any other.

## Changing a value on its way

```php
TextInput::make('fee')->numeric()
    ->formatStateUsing(fn (?int $state) => $state === null ? null : $state / 100)
    ->saveStateUsing(fn (?float $state) => $state === null ? null : (int) round($state * 100)),
```

| In this order | |
|---|---|
| `default()` | The value of a new record |
| `formatStateUsing()` | From the record to the page |
| `afterStateFilled()` | Runs when the form has its first values |
| `afterStateUpdated()` | Runs when someone changed it. See [reacting](reacting.md) |
| `saveStateUsing()` | From the page to the record |
| `saved(false)` | Checked, but not saved. For "Repeat the password" |

## Once, with your own HTML

```php
ViewField::make('stars')->view('forms.stars')->viewData(['most' => 5])->integer(),
```

```blade
{{-- resources/views/forms/stars.blade.php --}}
<x-duo::field :label="$field->label" :error="$field->error" :for="$field->attributes->get('id')">
    <input type="range" max="{{ $most }}" {{ $field->attributes }}>
</x-duo::field>
```

Add `list()` if its value is an array. If you need it more often, make [a field of your own](custom-fields.md).
