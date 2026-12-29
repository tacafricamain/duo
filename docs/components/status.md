# Status

[All components](../README.md)

Many of these have a `tone`: `primary`, `success`, `warning` or `error`.

### `<x-duo::chip>`

A word or two about something.

```blade
<x-duo::chip>Draft</x-duo::chip>
<x-duo::chip tone="success" icon="check">Paid</x-duo::chip>
<x-duo::chip tone="error" size="sm">Overdue</x-duo::chip>
```

| Setting | Default | |
|---|---|---|
| `tone` | | Without one it has a thin outline |
| `size` | `md` | `sm` or `md` |
| `icon` | | |
| `href` | | Makes it a link |
| `button` | `false` | Makes it a button |
| `disabled` | `false` | For a button |

To let people remove it, for example a filter, add the `remove` slot. Its attributes go to the button with the cross. `remove-label` changes what is read aloud, "Remove Lagos" by default.

```blade
<x-duo::chip>
    Lagos
    <x-slot:remove wire:click="clearState"></x-slot:remove>
</x-duo::chip>
```

For chips to choose from, see [choice-chips](forms.md#choosing-one).

### `<x-duo::badge>`

A small count. `label` adds words for screen readers.

```blade
<x-duo::badge label="unread messages">12</x-duo::badge>
```

`tone` is `error` by default.

### `<x-duo::avatar>`

A picture, or the first letters of a name.

```blade
<x-duo::avatar name="Ngozi Okafor" />
<x-duo::avatar name="Tunde Bakare" src="/photos/tunde.jpg" size="lg" />
```

`size` is `sm`, `md` or `lg`. It is hidden from screen readers, so show the name as text beside it.

### `<x-duo::date-badge>`

A month and a day in a small square, for lists of events. `date` can be text or a date object.

```blade
<x-duo::date-badge date="2026-03-14" />
```

### `<x-duo::meter>`

How much of something is used or done.

```blade
<x-duo::meter label="Storage" :value="64" />
<x-duo::meter label="Sessions used" :value="9" :max="10" text="9 of 10" tone="warning" />
```

| Setting | Default | |
|---|---|---|
| `label`, `value` | | Required |
| `min`, `max` | 0, 100 | |
| `text` | The percentage | What to show at the end |
| `tone` | | |

### `<x-duo::callout>`

Something to know, inside the page.

```blade
<x-duo::callout tone="warning" title="Your plan ends soon">
    Renew before 30 June to keep your data. <a href="/plan">Renew</a>
</x-duo::callout>
```

The `icon` follows the `tone` unless you set it. An `error` is read aloud at once.

### `<x-duo::banner>`

The same across the full width, for the `banner` slot of the [shell](layout.md#the-app-shell).

```blade
<x-duo::banner tone="warning" label="Maintenance">
    Maintenance tonight from 22:00.
    <x-slot:actions>
        <x-duo::button variant="text" size="sm">Details</x-duo::button>
    </x-slot:actions>
</x-duo::banner>
```

`label` names the banner for screen readers. `icon` is a megaphone unless you set it.

### `<x-duo::empty>`

What to show when a list has nothing in it.

```blade
<x-duo::empty title="No clients yet">
    Add your first client to start booking.
    <x-slot:actions>
        <x-duo::button icon="add">Add client</x-duo::button>
    </x-slot:actions>
</x-duo::empty>
```

`picture` is `nothing` (a tray), `search` (a magnifying glass) or `done` (a tick).

### `<x-duo::spinner>` and `<x-duo::skeleton>`

While something loads.

```blade
<x-duo::spinner />
<x-duo::skeleton :lines="3" />
<x-duo::skeleton circle />
```

The spinner has a `size` (`sm` or `md`) and a `label` that is read aloud, "Loading" by default. A skeleton is `lines` long, or a `circle`. Inside a lazy Livewire component, put it in `placeholder()`.
