# A screen as your own Blade file

[Resources](resources.md)

You like how it works, and want it to look different. Then take the screen over:

```bash
php artisan duo:eject Client table
```

That writes `resources/views/duo/admin/client/table.blade.php`, with your columns in it. It is in use at once. **Duo keeps doing the rest**: searching, filters, sorting, pages, permissions, dialogs. You only decide what it looks like.

| | |
|---|---|
| `table` | The list. The file has a card for each record. The title above it stays Duo's |
| `form` | The pages to add and to change a record |
| `view` | The page to look at one |

**Delete the file to get Duo's own screen back.** There is nothing else to undo. `--force` writes it again, for example after you added columns.

## The list

For the resource in [the first example](resources.md#your-first-resource) you get this:

```blade
{{-- The list of clients. Duo still searches, filters, sorts and asks the policy: here you only say how it looks. --}}
{{-- Delete this file to get Duo's own table back. All you can ask of $table and $row: docs/tables/custom.md --}}
<section id="{{ $table->id }}" wire:key="{{ $table->id }}" class="duo-stack">
    <div class="duo-row">
        @if ($table->isSearchable())<x-duo::search :label="$table->placeholder()" wire:model.live.debounce.300ms="{{ $table->path('search') }}" />@endif
        {{ $table->actions() }}
    </div>

    <div class="duo-grid">
        @foreach ($table->rows() as $row)
            <x-duo::card wire:key="{{ $row->key }}">
                <h2>@if ($row->url())<a class="duo-link" href="{{ $row->url() }}" wire:navigate>{{ $row->cell('name') }}</a>@else{{ $row->cell('name') }}@endif</h2>
                <x-duo::details>
                    <x-duo::detail label="Email">{{ $row->cell('email') }}</x-duo::detail>
                    <x-duo::detail label="Doctor">{{ $row->cell('doctor.name') }}</x-duo::detail>
                </x-duo::details>
                <div class="duo-row">{{ $row->actions() }}</div>
            </x-duo::card>
        @endforeach
    </div>

    @if ($table->rows() === [])
        @php($empty = $table->emptyState())
        <x-duo::empty :title="$empty['title']" :picture="$empty['picture']">{{ $empty['text'] }}</x-duo::empty>
    @endif

    {{ $table->pagination() }}
</section>
```

Change what you like. Write your own HTML around `$row->cell('name')`, or use Duo's [components](../README.md). A row gives you cells and not the record, so nothing gets into the page that this person may not see. [Everything you can ask](../tables/custom.md#a-view-of-your-own).

Selecting many records isn't in the file. `{{ $body }}` prints Duo's own rows, if you only want something else around them.

## The form

```blade
{{-- The pages to add a client and to change one. Duo still fills in, checks and saves: here you only say how it looks. --}}
{{-- Delete this file to get Duo's own page back. All you can ask of $form: docs/forms/forms.md --}}
<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    <x-duo::form :for="$form" submit="save">
        <x-duo::card>
            <x-duo::fields :columns="2">
                {{ $form->field('name') }}
                {{ $form->field('email') }}
                {{ $form->field('born_on') }}
                {{ $form->field('doctor_id') }}
                {{-- Fields that you add to the resource later. --}}
                {{ $form->except('name', 'email', 'born_on', 'doctor_id') }}
            </x-duo::fields>
        </x-duo::card>

        <x-slot:actions><x-duo::form-buttons :label="$saveLabel" :extra="$extraButtons" :cancel="$cancelUrl" /></x-slot:actions>
    </x-duo::form>

    @foreach ($tables ?? [] as $table){{ $table }}@endforeach
</x-duo::page>
```

- A field that only some people see is inside `@if ($form->has('...'))`.
- Sections and tabs of the resource aren't in the file. Now you arrange the fields.
- A form in steps stays in one piece: `{{ $form }}`.
- [More about views for a form](../forms/forms.md#your-own-design).

## For one page only

The file counts for the resource in that panel. A [page of your own](pages.md#a-page-of-your-own) can have another view:

```php
protected static string $view = 'clients.edit';
```
