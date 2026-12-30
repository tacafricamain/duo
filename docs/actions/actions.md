# Actions

[All pages](../README.md)

An action is a button and what it does, described in PHP: how it looks, who may use it, what it asks first, what happens, and what it says afterwards.

It works in **any Livewire component**. You don't need a panel for it.

- [Dialogs](dialogs.md): asking for confirmation, or for something to fill in
- [Create, edit, delete and others](built-in.md) that are ready to use
- [Notifications](../notifications/notifications.md): messages, and a bell with what someone missed

## Your first action

Add the trait `WithActions` and a method for each action. The method gets an action with its own name, and returns it.

```php
// app/Livewire/ShowClient.php
namespace App\Livewire;

use App\Models\Client;
use Duo\Actions\Action;
use Duo\Actions\WithActions;
use Duo\Support\Symbol;
use Livewire\Component;

class ShowClient extends Component
{
    use WithActions;

    public Client $client;

    protected function archive(Action $action): Action
    {
        return $action
            ->icon(Symbol::Archive)
            ->record($this->client)
            ->authorize('update')
            ->requiresConfirmation()
            ->action(fn (Client $record) => $record->forceFill(['is_active' => false])->save())
            ->successMessage('Client archived');
    }

    public function render()
    {
        return view('livewire.show-client');
    }
}
```

```blade
{{-- resources/views/livewire/show-client.blade.php --}}
<x-duo::page :title="$client->name">
    <x-slot:actions>{{ $this->archive }}</x-slot:actions>

    <p>{{ $client->is_active ? 'Active' : 'Archived' }}</p>
</x-duo::page>
```

`{{ $this->archive }}` draws the button. The dialog comes by itself. You don't put it anywhere.

**Keep the method `protected`**, as here. The browser can call every public method of a Livewire component. Duo refuses these even when they are public, but protected says so more clearly.

A name that is also a property of the component doesn't work. Duo says so when it happens.

### Several at once

`getActions()` returns the actions of the page as a whole. In a [panel page](../panels/pages.md) they appear beside the title.

```php
protected function getActions(): array
{
    return [
        Action::make('print')->icon(Symbol::Print)->button('outlined')->url(route('clients.print', $this->client)),
        Action::make('send')->icon(Symbol::Mail)->action(fn () => $this->client->sendInvoice()),
    ];
}
```

In a view of your own, draw them with `drawActions()`:

```blade
<x-duo::actions :actions="$this->drawActions()" />
```

### `<x-duo::actions>`

A row of actions. Those that someone may not see are left out, and a row without any draws nothing.

```blade
<x-duo::actions :actions="[$this->edit, $this->archive]" align="end" />
```

`align` is `start`, `center` or `end`.

### An action in a class of its own

For something you need in several places:

```php
// app/Actions/SendInvoice.php
namespace App\Actions;

use App\Models\Client;
use Duo\Actions\Action;
use Duo\Support\Symbol;

class SendInvoice extends Action
{
    protected function setUp(): void
    {
        $this->icon(Symbol::Mail)
            ->authorize('update')
            ->action(fn (Client $record) => $record->sendInvoice())
            ->successMessage('Invoice sent');
    }
}
```

`SendInvoice::make()->record($this->client)` is an action called `sendInvoice`.

## How it looks

```php
Action::make('save')->label('Save client')->icon(Symbol::Check),
Action::make('print')->icon(Symbol::Print)->button('outlined')->size('sm'),
Action::make('star')->icon(Symbol::Star)->iconButton(),
Action::make('terms')->link()->iconEnd(Symbol::ChevronRight),
Action::make('orders')->button('tonal')->badge(3, 'primary')->tooltip('Waiting for you'),
Action::make('remove')->icon(Symbol::Delete)->danger(),
```

| Method | |
|---|---|
| `label('...')` | Without it: the name. "sendInvoice" becomes "Send invoice" |
| `icon(...)`, `iconEnd(...)` | An [icon](../icons.md) before or after the label |
| `button('outlined')` | How much it stands out: `filled`, `tonal`, `outlined` or `text` |
| `iconButton()` | Only the icon. The label is its tooltip, and what a screen reader says |
| `link()`, `chip()` | Like a link in a text, or like a [chip](../components/status.md) |
| `danger()` | Red, for something that can't be undone easily |
| `size('sm')` | `sm`, `md` or `lg` |
| `badge(3, 'primary')` | A small number or word. `null` shows none. The colour is `error`, `success`, `warning`, `primary` or `neutral` |
| `tooltip('...')` | A few words when someone points at it |
| `extraAttributes([...])` | More HTML attributes |

Without a choice, Duo picks a look that suits the place: a filled button beside the title, a tonal one in a row inside a form, only an icon in a field.

Most of these can be a closure as well: `->label(fn (Client $record) => "Call {$record->name}")`.

### A menu, or buttons joined together

```php
ActionGroup::make([
    Action::make('call')->icon(Symbol::Call)->url('tel:08035551200'),
    Action::make('print')->icon(Symbol::Print)->action(fn () => null),
    Action::make('remove')->icon(Symbol::Delete)->danger()->action(fn () => null),
]),
ActionGroup::make([
    Action::make('excel')->action(fn () => null),
    Action::make('pdf')->label('PDF')->action(fn () => null),
])->label('Export')->button('outlined'),
ActionGroup::make([
    Action::make('day')->button('outlined')->action(fn () => null),
    Action::make('week')->button('outlined')->action(fn () => null),
])->label('Period')->joined(),
```

The first is a menu behind three dots, or behind another `icon()`. With `button()` it shows its label. `joined()` shows the buttons themselves, side by side.

A menu in which nothing is left for this person isn't shown.

### On or off

```php
Action::make('star')->icon(Symbol::Star)->iconButton()
    ->pressed(fn (Client $record): bool => $record->is_starred)
    ->action(fn (Client $record) => $record->forceFill(['is_starred' => ! $record->is_starred])->save()),
```

`pressed()` makes it a switch, and screen readers say so. While it is on, it has a colour. `pressed(..., icon: Symbol::Check)` also gives it another icon then.

## What it does

| Method | |
|---|---|
| `action(fn () => ...)` | Runs on the server |
| `url('...', newTab: true)` | Makes it a real link. It can be opened in a new tab, and needs no request |
| `dispatch('name', ['id' => 5])` | Sends an event in the browser, without a request. Livewire hears it with `#[On('name')]` |

A closure is evaluated when it is needed, and can ask for:

| | |
|---|---|
| `$record` | The record. You can use its type too: `fn (Client $client) => ...` |
| `$data` | What was filled in in the [dialog](dialogs.md#something-to-fill-in) |
| `$arguments` | What the button got from [`with()`](#one-action-many-buttons) |
| `$result` | What `action()` returned. In `after()`, `successMessage()` and `successRedirect()` |
| `$parent` | The action whose dialog this button is in |
| `$action`, `$livewire` | The action itself, and your component |
| `$get`, `$set`, `$state` | In a form: [other fields](../forms/reacting.md#what-a-closure-can-ask-for), and the one it is in |

Anything else is taken from Laravel by its type, as in a controller.

### Afterwards

```php
$action
    ->action(fn (Client $record) => $record->duplicate())
    ->successMessage(fn (Client $record): string => "{$record->name} copied")
    ->successRedirect(fn (Client $result): string => route('clients.show', $result));
```

The message is still there after the redirect. For one with a button in it, give a [notification](../notifications/notifications.md) in place of the text.

### Before, after, and stopping

```php
$action
    ->before(fn (Client $record) => $record->lock())
    ->action(function (Client $record, Action $action): void {
        if ($record->invoices()->exists()) {
            $action->fail('There are invoices for this client.');
        }

        $record->delete();
    })
    ->after(fn () => Log::info('A client was deleted.'));
```

`before()`, `action()` and `after()` run in one database transaction. If one of them goes wrong, nothing is saved. `databaseTransaction(false)`, or `withoutTransaction()`, turns that off for work that can't be taken back anyway. `databaseTransaction()` turns it on for one action in a panel that [does without](../panels/panels.md#resources).

| Inside a closure | |
|---|---|
| `$action->fail('...')` | Stops and says why. A dialog stays open, so that people can change something |
| `$action->halt()` | Stops, and says nothing |
| `$action->cancel()` | Stops, and closes the dialog |

None of the three saves anything.

## The record

Say which record it is about with `record($this->client)`. Then closures get it, the policy is asked about it, and a dialog is filled with it.

Only its key travels to the browser, and it is looked up again for each request. If someone else has deleted it by then, people see a message instead of an error.

### One action, many buttons

In a list, describe the action once and make a button for each record with `for()`:

```php
protected function edit(EditAction $action): EditAction
{
    return $action->model(Client::class)->schema([TextInput::make('name')->required()]);
}
```

```blade
@foreach ($clients as $client)
    <x-duo::list-row wire:key="{{ $client->id }}">
        {{ $client->name }}
        <x-slot:end>{{ $this->edit->for($client) }}</x-slot:end>
    </x-duo::list-row>
@endforeach
```

`model()` says what kind of record it is. An `ActionGroup` has `for()` too.

For something other than a record, use `with()`: `$this->move->with(['to' => 'archive'])`. Closures get it as `$arguments`. It is signed, so the browser can't change it.

`modelLabel('patient')` changes what people call it, in texts such as "Delete patient?".

## Who may use it

```php
$action->authorize('update');
```

This asks the [policy](https://laravel.com/docs/authorization#creating-policies) of the record: when the button is drawn, when it is pressed, and again when a dialog is submitted. Someone who may not doesn't get the button at all.

| Method | |
|---|---|
| `authorize('update')` | The name of a method of the policy, or of a gate |
| `authorize('refund', $this->order)` | About something other than the record |
| `authorize(fn (Client $record): bool => ...)` | Your own rule |
| `explainRefusal()` | Shows the button, but disabled. The reason is what the policy says with `Response::deny('...')` |
| `visible(...)`, `hidden(...)` | When it makes sense, apart from permissions |
| `disabled(...)` | Shown, but it can't be pressed. Say why with `tooltip()` |

If the policy has no such method, Duo tells you with an error while you are developing. On a live site the answer is then no. `authorize(true)` says that everyone who sees the page may.

An action **without** `authorize()` can be used by everyone who sees the page. The ones that are [ready to use](built-in.md) always ask.

### Not too often

```php
$action->rateLimit(3, seconds: 60);
```

Three times a minute for one person. After that they read how long to wait.

## Quicker

### Before the server answers

```php
Action::make('star')->icon(Symbol::Star)->iconButton()->pressed(fn (Client $record): bool => $record->is_starred)
    ->optimistic()
    ->action(fn (Client $record) => $record->toggleStar()),
Action::make('archive')->icon(Symbol::Archive)->iconButton()
    ->optimistic(hides: '.duo-list-row')
    ->action(fn (Client $record) => $record->archive()),
```

With `optimistic()` the switch turns at once. With `hides` something around the button disappears at once: the nearest element with that CSS selector. If the server refuses or can't be reached, the page goes back to what it was, with a message.

Use it for small things that nearly always work, and not together with a dialog.

### With the keyboard

```php
$action->shortcut('mod+s');
```

`mod` is Ctrl, or Command on a Mac. `alt` and `shift` work too, and a key alone, such as `n`. Give several to allow each of them.

A shortcut presses a button that is on the page, also if it is in a menu that is closed. While a dialog is open, only its own work. A key without `mod` or `alt` does nothing while someone types in a field.

## In a form

A form can have actions in three places. They can read and change its fields.

```php
Section::make('Discount')->end(Action::make('clear')->action(fn (Set $set) => $set('code', null)))->schema([
    TextInput::make('code')->actions([
        Action::make('generate')->icon(Symbol::Refresh)->action(fn (Set $set) => $set('code', Str::random(8))),
    ]),
    Actions::make([
        Action::make('check')->action(fn (Get $get) => logger($get('code'))),
        Action::make('copy')->action(fn () => null),
    ])->align('end'),
]),
```

- In a field, with `actions([...])` on a text field or a select
- At the end of a section, with `end(...)`
- In a row between the fields, with `Actions::make([...])` from `Duo\Actions\Components`

The component needs both traits: `WithForms` and `WithActions`.

## Things to know

- The scripts for actions and for shortcuts are small, and only loaded by pages that use them.
- Pressing a button twice quickly runs it once.
- `getActions()` runs for nearly every request, so keep queries out of it. Put those in closures.
