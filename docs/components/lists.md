# Lists and tables

[All components](../README.md)

### `<x-duo::list>` and `<x-duo::list-row>`

The usual way to show records. It works on every width, so prefer it to a table unless people compare numbers.

```blade
<x-duo::list>
    @foreach ($clients as $client)
        <x-duo::list-row href="/clients/{{ $client->id }}" :name="$client->name" :avatar="$client->photo">
            {{ $client->name }}
            <x-slot:secondary>{{ $client->phone }}</x-slot:secondary>
            <x-slot:status>
                <x-duo::chip tone="success" size="sm">Active</x-duo::chip>
            </x-slot:status>
            <x-slot:end>
                <x-duo::menu label="Actions for {{ $client->name }}">
                    <x-duo::menu-item icon="edit">Edit</x-duo::menu-item>
                </x-duo::menu>
            </x-slot:end>
        </x-duo::list-row>
    @endforeach
</x-duo::list>
```

| Setting | |
|---|---|
| `href` | Makes the whole row a link. Buttons in `end` still work |
| `name` | Shows an avatar with the first letters |
| `avatar` | Address of a photo for it |
| `icon` | An icon in place of the avatar |

| Slot | |
|---|---|
| `secondary` | The second line |
| `status` | A chip. On a phone it moves below the text |
| `end` | Buttons or a menu |
| `start` | Your own content in place of the avatar, such as a [date badge](status.md#x-duodate-badge) |

With Livewire, give each row a `wire:key`.

### `<x-duo::table>`

```blade
<x-duo::card flush>
    <x-duo::table label="Invoices">
        <x-slot:head>
            <th>Number</th>
            <th>Client</th>
            <th class="is-number">Amount</th>
        </x-slot:head>

        <tr>
            <td>1042</td>
            <td>Ngozi Okafor</td>
            <td class="is-number">₦25,000</td>
        </tr>
    </x-duo::table>
</x-duo::card>
```

`label` is required and read aloud. A column with only buttons needs a heading too: hide it from view with `<th><span class="duo-sr">Actions</span></th>`. `is-number` lines numbers up at the end. If the table is too wide, it scrolls inside itself. This is only the look. For search, sorting, filters and selecting many, [describe the table in PHP](../tables/tables.md).

### `<x-duo::pagination>`

```blade
<x-duo::pagination :pages="$clients" />
```

`pages` is what `paginate()`, `simplePaginate()` or `cursorPaginate()` gives you. In a Livewire component with `WithPagination` it changes the page without reloading.

### `<x-duo::details>` and `<x-duo::detail>`

What is known about one thing.

```blade
<x-duo::details>
    <x-duo::detail label="Phone">0803 555 1200</x-duo::detail>
    <x-duo::detail label="Address">14 Example Close, Lekki</x-duo::detail>
    <x-duo::detail label="Middle name"></x-duo::detail>
</x-duo::details>
```

An empty one shows a dash.

### `<x-duo::stat>`

One important number.

```blade
<x-duo::stat label="Balance" value="₦25,000" icon="payments" tone="warning" note="Due 30 June" />
```

`label` and `value` are required. `icon`, its `tone` and a `note` are optional. Put several in a `duo-grid`.

### `<x-duo::tabs>`, `<x-duo::tab>` and `<x-duo::tab-panel>`

**To switch parts of a page**, add `panels` and give each tab the name of its panel. One is `active` at the start.

```blade
<x-duo::tabs label="Client" panels>
    <x-duo::tab panel="overview" active>Overview</x-duo::tab>
    <x-duo::tab panel="notes" icon="edit">Notes</x-duo::tab>
</x-duo::tabs>

<x-duo::tab-panel name="overview" active>The overview.</x-duo::tab-panel>
<x-duo::tab-panel name="notes">The notes.</x-duo::tab-panel>
```

**To go to other pages**, use `href`. The current page is marked by itself, or set `active`.

```blade
<x-duo::tabs label="Settings">
    <x-duo::tab href="/settings/general">General</x-duo::tab>
    <x-duo::tab href="/settings/team">Team</x-duo::tab>
</x-duo::tabs>
```

### `<x-duo::stepper>`

Where someone is in a process. `current` counts from 1.

```blade
<x-duo::stepper :steps="['Details', 'Plan', 'Payment']" :current="2" label="Progress" />
```

### `<x-duo::accordion>`

```blade
<x-duo::accordion title="Can I change the plan later?" group="faq" open>Yes, at any time.</x-duo::accordion>
<x-duo::accordion title="Do you give refunds?" group="faq">Within 14 days.</x-duo::accordion>
```

`open` starts it open. Of those with the same `group`, one is open at a time.

### `<x-duo::breadcrumbs>`

`items` are names with their address, or `null` for one that isn't a link. The last one is the current page. To show them above a page's title, give them to [page](layout.md#x-duopage) as `breadcrumbs`.

```blade
<x-duo::breadcrumbs :items="['Clients' => '/clients', 'Ngozi Okafor' => null]" />
```
