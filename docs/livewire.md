# Livewire and JavaScript

Every component works in plain Blade, and in Livewire without extra steps. Attributes that Duo doesn't know, such as `wire:click`, `x-on:click` or `data-*`, go to the element you would expect: the `<button>`, the `<input>`.

## Fields

Use `wire:model` as always:

```blade
<x-duo::input label="Name" wire:model="name" />
<x-duo::select label="State" searchable wire:model.live="state" :options="['lagos' => 'Lagos', 'kano' => 'Kano']" />
<x-duo::date label="Starts at" type="datetime-local" wire:model="starts_at" />
<x-duo::switch label="Reminders" wire:model="reminders" />
```

The validation error for that property appears under the field and is read aloud with it.

What your property receives:

| Component | Value |
|---|---|
| `date` | `2026-03-14` |
| `date` with `type="datetime-local"` | `2026-03-14T14:30` |
| `date` with `type="time"` | `14:30` |
| `select multiple`, `checkboxes`, `choice-chips multiple` | An array |
| `checkbox`, `switch` | `true` or `false` |

If you'd rather not write the fields, rules and saving yourself, [describe the form in PHP](forms/forms.md).

## Loading

A button that calls the server shows a spinner until the answer is back, and can't be pressed twice. So does the submit button of a form with `wire:submit`. You don't have to do anything. To show it yourself, use `busy`.

## Dialogs

The quickest way is an [action](actions/actions.md): it has the button, the dialog, the fields and the permissions in one place. To write a dialog yourself:

**Opened by PHP.** Tie `open` to a property, and use `wire:close` to hear when someone closes it with Escape, Cancel or the cross:

```blade
<x-duo::dialog title="Add client" :open="true" wire:submit="save" wire:close="$set('adding', false)">
    <x-duo::input label="Name" wire:model="name" />

    <x-slot:actions>
        <x-duo::button variant="text" closes>Cancel</x-duo::button>
        <x-duo::button type="submit">Save client</x-duo::button>
    </x-slot:actions>
</x-duo::dialog>
```

In your component it would be `:open="$adding"`. Closing is instant and `wire:close` isn't sent when PHP itself closes the dialog.

**Opened on the page.** If PHP has nothing to do, use an `id`. This needs no request:

```blade
<x-duo::button opens="terms">Read the terms</x-duo::button>

<x-duo::dialog id="terms" title="Terms">
    <p>Be kind.</p>
</x-duo::dialog>
```

Focus goes into the dialog, stays there, and returns to the button afterwards. If that button is gone, for example because its row was deleted, focus goes to the page title.

## Messages

From PHP, also before a redirect:

```php
Notification::make('Client saved')->success()->send();
```

That is `Duo\Notifications\Notification`. [It can do more](notifications/notifications.md): text, buttons, and a list behind a bell.

The same without that class, as an event from a Livewire component:

```php
$this->dispatch('duo-snackbar', message: 'Client saved', tone: 'success');

$this->dispatch('duo-snackbar', message: 'Client deleted', action: [
    'label' => 'Undo',
    'event' => 'undo-delete', // listen with #[On('undo-delete')]
    'detail' => ['id' => 5],
]);
```

Or in the session:

```php
return redirect('/clients')->with('duo.snackbar', 'Client saved');

return redirect('/clients')->with('duo.snackbar', ['message' => 'That did not work', 'tone' => 'error']);
```

`tone` is `success`, `warning`, `error` or left out. `text` is a line below it. `action` is one button or a list of them, with an `event` or a `url`. `seconds` sets how long it stays: 6 by default, 10 with a button, and 0 until someone closes it. It waits while someone points at it.

## Moving between pages without reloading

`wire:navigate` works, on `nav-item` too. The theme and the collapsed navigation are kept.

## JavaScript

```js
Duo.snackbar('Copied');
Duo.snackbar({ message: 'Deleted', action: { label: 'Undo', run: () => restore() } });
Duo.open('terms');   // opens the dialog with that id
Duo.version;
```

There is nothing to start or register. The script listens on the whole page, so it also works for HTML you add later.

To hear when a dialog closes without Livewire, use the browser's own event:

```js
document.getElementById('terms').addEventListener('close', () => { /* … */ });
```
