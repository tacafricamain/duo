# Layouts

[Forms in PHP](forms.md)

What goes around the fields. All of these are in `Duo\Schemas\Components`, and can be inside each other.

## Columns

```php
Grid::make(3)->schema([
    TextInput::make('street')->columnSpan(2),
    TextInput::make('number'),
    Textarea::make('directions')->columnSpanFull(),
]),
```

**On a phone there is always one column.** The number is for wider screens. To decide it for every width:

```php
Grid::make(['default' => 2, 'md' => 3, 'xl' => 4])->schema([
    TextInput::make('code'),
    TextInput::make('town')->columnSpan(['default' => 1, 'xl' => 2]),
    TextInput::make('zone')->columnStart(['default' => 1, 'md' => 2]),
]),
```

`default` is for phones, and the others start at 640, 768, 1024 and 1280 pixels: `sm`, `md`, `lg` and `xl`. `columnStart()` leaves room before a field.

The form itself, and every layout below, has `columns()` too. Layouts are as wide as the form unless you give them a `columnSpan()`.

| Layout | |
|---|---|
| `Grid::make(2)` | Only columns |
| `Group::make()` | Nothing you can see. To hide several fields together, or for a [related record](#a-related-record) |
| `Fieldset::make('Address')` | A small title above a few fields |
| `Flex::make()` | Next to each other, each as wide as it needs. `grow()` on one of them gives it the rest. `align('center')`, `'start'` or `'end'` |
| `FusedGroup::make('Price')` | Fields joined into one, with one label. `hint()` goes below |

```php
FusedGroup::make('Price')->columns(2)->schema([
    Select::make('currency')->options(['ngn' => 'NGN', 'eur' => 'EUR']),
    TextInput::make('amount')->numeric(),
]),
Flex::make()->align('center')->schema([
    Text::make('Send a reminder the day before')->grow(),
    Toggle::make('reminds')->label('On'),
]),
```

## Section

```php
Section::make('Address')->description('Where we send the bill.')->icon(Symbol::Home)->columns(2)->collapsible()->schema([
    TextInput::make('street'),
    TextInput::make('city'),
]),
```

`collapsible()` lets people close it, and `collapsed()` starts closed. If a field inside is wrong, it opens. `end()` puts something at the end of the title: a link, or an [action](../actions/actions.md#in-a-form).

## Tabs

```php
Tabs::make('Client')->persistInUrl()->schema([
    Tab::make('Person')->icon(Symbol::Person)->schema([TextInput::make('name')]),
    Tab::make('Notes')->badge(3, 'warning')->schema([Textarea::make('notes')]),
]),
```

The text in `Tabs::make()` isn't shown. It is read aloud to people who can't see the tabs.

- `persistInUrl()` puts the open tab in the address, so that it is still open after a reload. `persistInUrl('part')` uses another name than `tab`.
- `active(2)` starts with the second one.
- `badge()` can be a closure, and its second argument is the tone: `neutral`, `primary`, `success`, `warning` or `error`.

A tab with a mistake in it gets a red dot, and the first one opens by itself.

## Steps

```php
Wizard::make('New client')->submitLabel('Add client')->schema([
    Step::make('Person')->description('Who comes in?')->schema([TextInput::make('name')->required()]),
    Step::make('Company')->visibleWhen('kind', 'company')->schema([TextInput::make('company')->required()]),
    Step::make('Check')->summary(),
]),
```

Each step is checked before the next one opens. The last has the button that saves, so `<x-duo::form>` doesn't add its own. A step that is hidden by a condition is skipped and not counted.

- `summary()` lists what was filled in, with a button to change each step. `Summary::make()->without('password')` does the same between other things, and leaves out what you name. Passwords are never shown.
- `icon()` replaces the number of a step.
- `skippable()` on the wizard lets people open the steps in any order. Everything is still checked at the end.

## A related record

A layout can save its fields in another record. This works with `hasOne`, `morphOne` and `belongsTo`:

```php
Fieldset::make('Address')->relationship('address')->columns(2)->schema([
    TextInput::make('street'),
    TextInput::make('city')->required(),
]),
```

It is made with the client and changed with it. If there shouldn't always be one, say when:

```php
Group::make()->relationship('warning', fn (array $state) => filled($state['text'] ?? null))->schema([
    TextInput::make('text')->label('Warning'),
]),
```

An empty warning isn't saved then, and one that existed is **deleted**.

To save fields in an array inside a column, use `statePath('settings')` on the layout. For several related records, see [choosing from another table](fields.md#from-another-table). Rows that people add and remove come with [Phase 7](../../ROADMAP.md).

## Things that aren't fields

```php
Text::make('We never share this.')->tone('muted'),
Text::make('Not paid yet')->tone('error')->icon(Symbol::Warning)->strong(),
Icon::make(Symbol::CheckCircle)->label('Checked')->tone('success'),
Image::make('https://example.com/map.png', alt: 'Map of the clinic')->size(320, 180),
UnorderedList::make(['Bring your card', 'Come ten minutes early']),
Callout::make('Prices change on 1 April.')->title('Good to know')->tone('warning'),
EmptyState::make('No visits yet')->description('They appear here once there are some.')->picture('search'),
```

- `Text` can be a closure: `Text::make(fn (Get $get) => 'Hello '.$get('name'))`. Its tone is `muted`, `primary`, `success`, `warning` or `error`.
- The second argument of `Image` is read aloud. Leave it empty for a picture that says nothing.
- `Callout` picks an icon that fits its tone, unless you give it an `icon()`.
- `picture()` is `nothing`, `search` or `done`.

Your own HTML, Blade and Livewire:

```php
Html::make('<strong>Careful:</strong> this can\'t be undone.'),
View::make('partials.map', ['zoom' => 12]),
Livewire::make(VisitList::class, ['limit' => 5]),
```

**`Html` isn't made safe.** Never put something in it that people typed. `Text` is always safe.

A `View` can have a `schema()` as well. Its Blade file draws what is inside with `{{ $inside() }}`. The Livewire component is separate: it has its own values and isn't saved with the form.
