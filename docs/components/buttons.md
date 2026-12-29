# Buttons

[All components](../README.md)

### `<x-duo::button>`

```blade
<x-duo::button icon="add">Add client</x-duo::button>
<x-duo::button variant="tonal">Edit</x-duo::button>
<x-duo::button variant="outlined">Print</x-duo::button>
<x-duo::button variant="text">Cancel</x-duo::button>
<x-duo::button variant="danger">Delete client</x-duo::button>
<x-duo::button href="/clients" icon-end="chevron_right">All clients</x-duo::button>
```

Use one `filled` button per screen, for the main thing to do there.

| Setting | Default | |
|---|---|---|
| `variant` | `filled` | `filled`, `tonal`, `outlined`, `text` or `danger` |
| `size` | `md` | `sm`, `md` or `lg` |
| `icon`, `icon-end` | | An [icon](../icons.md) before or after the text |
| `href` | | Makes it a link |
| `type` | `button` | Use `submit` to send a form |
| `opens` | | The `id` of a [dialog or sheet](dialogs.md) to open |
| `closes` | `false` | Closes the dialog that the button is in |
| `disabled` | `false` | Works for links too |
| `busy` | `false` | Shows a spinner. With Livewire this happens by itself |
| `badge`, `badge-tone` | | A small number or word after the text, and its colour: `error`, `success`, `warning`, `primary` or `neutral` |
| `pressed-icon` | | The icon while `aria-pressed` is `true`, for a button that is on or off |

A button that needs a permission, a question first or a dialog is easier as an [action](../actions/actions.md).

### `<x-duo::icon-button>`

A round button with only an icon. The `label` is required: it is read aloud, and shown when you point at the button.

```blade
<x-duo::icon-button icon="edit" label="Edit" />
<x-duo::icon-button icon="delete" label="Delete" variant="danger" />
```

`variant` is `tonal`, `danger` or left out. `size`, `href`, `type`, `opens`, `closes`, `disabled`, `badge`, `badge-tone` and `pressed-icon` work as for a button. The badge is in the corner, and read aloud after the label. `badge-label` says it better than only a number:

```blade
<x-duo::icon-button icon="mail" label="Messages" badge="3" badge-label="3 unread" />
```

### `<x-duo::fab>`

The floating button in the corner, for the main action on phones.

```blade
<x-duo::fab label="Add client" opens="add-client" />
<x-duo::fab label="New message" icon="edit" extended :fixed="false" />
```

| Setting | Default | |
|---|---|---|
| `label` | | Required |
| `icon` | `add` | |
| `extended` | `false` | Shows the label as well |
| `fixed` | `true` | Whether it floats. It stays above the bottom bar |
| `href`, `opens` | | As for a button |

### `<x-duo::link>`

```blade
<x-duo::link href="/terms" icon="open_in_new">Terms</x-duo::link>
```

### `<x-duo::button-group>`

Buttons that belong together. The `label` is read aloud.

```blade
<x-duo::button-group label="Text size">
    <x-duo::button variant="outlined">Small</x-duo::button>
    <x-duo::button variant="outlined">Large</x-duo::button>
</x-duo::button-group>
```

To choose one of a few values in a form, use [segmented](forms.md#choosing-one).
