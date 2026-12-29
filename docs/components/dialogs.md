# Dialogs and menus

[All components](../README.md)

### `<x-duo::dialog>`

```blade
<x-duo::button opens="add-client">Add client</x-duo::button>

<x-duo::dialog id="add-client" title="Add client" method="post" action="/clients">
    <x-duo::input label="Full name" name="name" required />

    <x-slot:actions>
        <x-duo::button variant="text" closes>Cancel</x-duo::button>
        <x-duo::button type="submit">Save client</x-duo::button>
    </x-slot:actions>
</x-duo::dialog>
```

| Setting | Default | |
|---|---|---|
| `title` | | Required |
| `id` | | For opening it with `opens` |
| `open` | `false` | For opening it from PHP. See [Livewire](../livewire.md#dialogs) |
| `size` | `md` | `sm` for a question, `md`, `lg` or `full` |
| `dismissible` | `false` | Whether a click outside closes it. Leave it off for forms, so that nobody loses what they typed |

If you give it `action`, `method` or `wire:submit`, it puts a form around its fields and buttons, with the CSRF token. `PUT` and `DELETE` need `@method` inside, as always in Laravel.

A dialog can open another dialog. On a phone, all but `sm` fill the screen.

Buttons with a dialog can also be [described in PHP](../actions/dialogs.md), which is less to write if they do something.

**Asking before deleting:**

```blade
<x-duo::dialog id="delete-client" title="Delete this client?" size="sm" dismissible method="post" action="/clients/5">
    @method('DELETE')
    <p>Their notes go too.</p>

    <x-slot:actions>
        <x-duo::button variant="text" closes>Cancel</x-duo::button>
        <x-duo::button variant="danger" type="submit">Delete client</x-duo::button>
    </x-slot:actions>
</x-duo::dialog>
```

To show a dialog again after its form failed: `:open="$errors->any()"`.

### `<x-duo::sheet>`

The same, but from the side. Good for notifications and filters.

```blade
<x-duo::sheet id="notifications" title="Notifications">
    <x-duo::list>
        <x-duo::list-row icon="event">
            Booking confirmed
            <x-slot:secondary>10 minutes ago</x-slot:secondary>
        </x-duo::list-row>
    </x-duo::list>
</x-duo::sheet>
```

`side` is `end`, `start` or `bottom`. `title`, `id`, `open`, the `actions` slot and forms work as in a dialog. A click outside closes it, unless you set `:dismissible="false"`.

### `<x-duo::menu>`

```blade
<x-duo::menu label="Actions for Ngozi">
    <x-duo::menu-item icon="edit" opens="add-client">Edit</x-duo::menu-item>
    <x-duo::menu-item icon="call" href="tel:08035551200">Call</x-duo::menu-item>
    <hr>
    <x-duo::menu-item icon="delete" danger opens="delete-client">Delete</x-duo::menu-item>
</x-duo::menu>
```

`label` names the button with the three dots. `icon` changes the dots. For another button, use the `trigger` slot:

```blade
<x-duo::menu>
    <x-slot:trigger>
        <x-duo::button variant="outlined" icon-end="keyboard_arrow_down">Export</x-duo::button>
    </x-slot:trigger>
    <x-duo::menu-item>Excel</x-duo::menu-item>
    <x-duo::menu-item>PDF</x-duo::menu-item>
</x-duo::menu>
```

### `<x-duo::menu-item>`

| Setting | |
|---|---|
| `icon` | |
| `href` | Makes it a link |
| `danger` | Makes it red |
| `opens` | The `id` of a dialog to open |
| `type` | `button`, or `submit` to send the form it is in, or the one named in `form` |
| `disabled` | |
| `badge`, `badge-tone` | A small number or word at the end, and its colour, as for a [button](buttons.md) |

### `<x-duo::tooltip>`

A few words when you point at something, or reach it with the keyboard. Icon buttons have this already.

```blade
<x-duo::tooltip text="Counted every night">
    <x-duo::button variant="text">Total</x-duo::button>
</x-duo::tooltip>
```

Phones have no pointer, so don't put anything important in `text`.

### `<x-duo::snackbars>`

The place where short messages appear. The layouts have it already. How to show one is under [Messages](../livewire.md#messages).
