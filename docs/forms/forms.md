# Forms in PHP

[All pages](../README.md)

You say which fields there are. Duo draws them, fills them, checks what people type and saves it, relationships included.

It works in **any Livewire component**. You don't need a panel for it.

- [Fields](fields.md): text, choices, dates and the rest
- [Layouts](layouts.md): columns, sections, tabs, steps
- [Fields that react to each other](reacting.md)
- [Checking what people type](validation.md)
- [A field of your own](custom-fields.md)

If you'd rather write the HTML of a form yourself, use the [Blade components](../components/forms.md). They look the same.

## Your first form

A Livewire component needs three things: the trait `WithForms`, a public array for the values, and a method that describes the form.

```php
// app/Livewire/EditClient.php
namespace App\Livewire;

use App\Models\Client;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Livewire\Component;

class EditClient extends Component
{
    use WithForms;

    public Client $client;

    public array $data = [];

    protected function form(Form $form): Form
    {
        return $form->model($this->client)->columns(2)->schema([
            TextInput::make('name')->required()->maxLength(80),
            TextInput::make('email')->email()->unique(),
            DatePicker::make('born_on')->label('Date of birth')->maxDate('today'),
            Select::make('doctor_id')->relationship()->searchable(),
        ]);
    }

    public function save(): void
    {
        $this->form->save();

        $this->dispatch('duo-snackbar', message: 'Client saved', tone: 'success');
    }

    public function render()
    {
        return view('livewire.edit-client');
    }
}
```

Its view:

```blade
{{-- resources/views/livewire/edit-client.blade.php --}}
<x-duo::page title="Client">
    <x-duo::form :for="$this->form" label="Save client" />
</x-duo::page>
```

That is a working form. The values of the client are filled in, mistakes appear under their field, and the first one gets the cursor.

**Keep `form()` protected**, as here. The browser can call every public method of a Livewire component. Duo refuses this one even when it is public, but protected says so more clearly.

## A new record

Give the class in place of a record:

```php
$form->model(Client::class)
```

`save()` then makes one and returns it. Saving a second time changes that same record, so a double click doesn't make two.

If one component does both, give it `$this->client ?? Client::class`.

You don't need `$fillable` or `$guarded` for this. Only the fields in the form are ever saved, whatever the browser sends.

## Where the values are

In `$data`, by the name of the field. `$this->data['name']` is what was typed, not checked yet. A name with dots, such as `settings.colour`, is an array inside, and is saved like that in a column with an `array` cast.

To use another property, say so with `$form->statePath('client')`. An empty path uses the component's own properties.

## Saving in your own way

`validate()` checks everything and returns the values to save. What you do with them is up to you:

```php
public function save(): void
{
    $values = $this->form->validate();

    app(BookVisit::class)->handle($values);

    $this->form->markAsSaved();
}
```

`markAsSaved()` tells the [warning about unsaved changes](#a-warning-about-unsaved-changes) that all is well. `save()` does that by itself.

Without a check, `$this->form->getValues()` returns the same values, for a preview for example.

What isn't in the result: fields that are hidden or disabled, and those with `saved(false)`.

`save()` does everything in one database transaction. If something fails halfway, nothing is saved.

## Filling it in yourself

A form fills itself from its model, or with the `default()` of each field. To start with other values, do it in `mount()`:

```php
public function mount(): void
{
    $this->form->fill(['name' => request('name'), 'kind' => 'person']);
}
```

Fields that you leave out are empty. To change only a few first values, and leave the others to the model and the defaults:

```php
$form->startWith(['kind' => 'company'])
```

Without an argument, `fill()` starts again from the model or the defaults. Use that after saving to clear a form for the next one.

## Before and after

```php
$form
    ->beforeSave(fn (array $data): array => [...$data, 'added_by' => auth()->id()])
    ->afterSave(fn (Client $record) => $record->sendWelcome());
```

| Moment | |
|---|---|
| `beforeFill`, `afterFill` | Around filling it in |
| `beforeValidate`, `afterValidate` | Around the check. `afterValidate` only runs if all is right |
| `beforeSave`, `afterSave` | Around saving, in the same transaction |

Return an array from `beforeFill`, `afterValidate` or `beforeSave` to change `$data`. All of them can ask for [the same things](reacting.md#what-a-closure-can-ask-for) as other closures.

## Other settings

| | |
|---|---|
| `columns(2)` | [How many fields go next to each other](layouts.md#columns) |
| `disabled()` | Shows the values, but nothing can be changed. The button disappears |
| `operation('invite')` | What the form is for. By itself it is `create` or `edit`. [`visibleOn()`](reacting.md#decided-by-php) uses it |
| `marksOptional(false)` | Doesn't say "(optional)" beside fields that aren't required |
| `redrawsPage()` | Draws the whole page after a change, if the page shows values outside of the form |
| `warnsAboutUnsavedChanges()` | See below |

## A warning about unsaved changes

```php
$form->warnsAboutUnsavedChanges()
```

When someone leaves the page after changing something, they are asked first. This covers links, the back button and closing the browser tab. Changing a value and changing it back counts as nothing changed.

In a panel, [one line](../panels/panels.md#forms) turns it on for every form.

## Drawing it

### `<x-duo::form>`

| Setting | Default | |
|---|---|---|
| `for` | | The form: `$this->form` |
| `submit` | `save` | The method to call |
| `label` | "Save" | The text on the button |

For other buttons, use the slot `actions`:

```blade
<x-duo::form :for="$this->form">
    <x-slot:actions>
        <x-duo::button type="submit">Save</x-duo::button>
        <x-duo::button variant="text" href="/clients">Cancel</x-duo::button>
    </x-slot:actions>
</x-duo::form>
```

To put the fields into a form of your own, write `{{ $this->form }}`.

### Your own design

You can place every field yourself. The form still fills, checks and saves:

```blade
@php($form = $this->form->view())

<x-duo::form :for="$form">
    <div class="my-grid">
        {{ $form->field('name') }}
        {{ $form->field('email') }}
        <aside>{{ $form->except('name', 'email') }}</aside>
    </div>
</x-duo::form>
```

- `field('name')` is one field. Echo it, or read `label`, `hint`, `error`, `required`, `state` and `attributes` from it.
- `except(...)` draws all the others, so a field you add later isn't forgotten.
- `has('email')` tells you whether this user has that field. Ask that first for fields that some people don't see.

This is the only thing your view gets. A field that is hidden for someone isn't in it.

## Two forms in one component

Every method that takes and returns a `Form` is one. Give each its own property:

```php
public array $client = [];

public array $note = [];

protected function clientForm(Form $form): Form
{
    return $form->statePath('client')->model($this->record)->schema([/* … */]);
}

protected function noteForm(Form $form): Form
{
    return $form->statePath('note')->schema([/* … */]);
}
```

They are `$this->clientForm` and `$this->noteForm`.

## On a page of a panel

For pages to add and change records of a model, make a [resource](../resources/resources.md): it has the pages already, and you only write `form()`.

Any other page is a Livewire component, so there it is the same as above. Make one with `php artisan make:duo-page NewClient`, add the trait, the property and `form()`, and put `<x-duo::form :for="$this->form" />` in its view.

## In a class of its own

```bash
php artisan make:duo-form Client --generate
```

This makes `app/Duo/Forms/ClientForm.php`, to use in more than one place: `ClientForm::configure($form)`. With `--generate` it has a field for everything in the database table that people fill in, with the checks that fit. Use `--model=` if the model has another name.

## Testing

```php
Livewire::test(EditClient::class, ['client' => $client])
    ->fillForm(['name' => ''])
    ->call('save')
    ->assertHasFormErrors(['name' => 'required'])
    ->fillForm(['name' => 'Ngozi Okafor'])
    ->call('save')
    ->assertHasNoFormErrors();
```

[All methods for tests](../testing.md).
