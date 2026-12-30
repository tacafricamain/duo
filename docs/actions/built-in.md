# Create, edit, delete and others

[Actions](actions.md)

These know what to do. You say which model, and which fields.

```php
// app/Livewire/ListClients.php
namespace App\Livewire;

use App\Models\Client;
use Duo\Actions\ActionGroup;
use Duo\Actions\CreateAction;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\WithActions;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Livewire\Component;

class ListClients extends Component
{
    use WithActions;

    private function fields(): array
    {
        return [
            TextInput::make('name')->required()->maxLength(80),
            Select::make('doctor_id')->relationship()->searchable(),
        ];
    }

    protected function create(CreateAction $action): CreateAction
    {
        return $action->model(Client::class)->schema($this->fields());
    }

    protected function edit(EditAction $action): EditAction
    {
        return $action->model(Client::class)->schema($this->fields());
    }

    protected function delete(DeleteAction $action): DeleteAction
    {
        return $action->model(Client::class);
    }

    protected function more(Client $client): ActionGroup
    {
        return ActionGroup::make([$this->edit, $this->delete])->label("Actions for {$client->name}")->for($client);
    }

    public function render()
    {
        return view('livewire.list-clients', ['clients' => Client::query()->latest('id')->limit(20)->get()]);
    }
}
```

```blade
{{-- resources/views/livewire/list-clients.blade.php --}}
<x-duo::page title="Clients">
    <x-slot:actions>{{ $this->create }}</x-slot:actions>

    <x-duo::list>
        @foreach ($clients as $client)
            <x-duo::list-row wire:key="{{ $client->id }}">
                {{ $client->name }}
                <x-slot:end>{{ $this->more($client) }}</x-slot:end>
            </x-duo::list-row>
        @endforeach
    </x-duo::list>
</x-duo::page>
```

That is a list with dialogs for making, changing and deleting a client.

## Which there are

| Action | Asks the policy | |
|---|---|---|
| `CreateAction` | `create` | Fields for a new record |
| `EditAction` | `update` | Fields with the values of a record |
| `ViewAction` | `view` | The same fields, only to read. Combine it with `sheet()` if you like |
| `DeleteAction` | `delete` | Asks first. With [undo](#undo) if the model has `SoftDeletes` |
| `RestoreAction` | `restore` | Brings back a deleted record |
| `ForceDeleteAction` | `forceDelete` | Deletes for good, after asking |
| `ReplicateAction` | `replicate` | Makes a copy |

**Each of them asks the policy of the model**, so make one: `php artisan make:policy ClientPolicy --model=Client`. If you have none, [say who may](actions.md#who-may-use-it) with `authorize()`.

`RestoreAction` and `ForceDeleteAction` are only there for a record that was deleted, and `DeleteAction` only for one that wasn't. So you can put all three in the same menu.

Everything that [other actions](actions.md) and [dialogs](dialogs.md) can do works for these too. `action()` replaces what they do:

```php
$action->action(fn (array $data) => app(RegisterClient::class)->handle($data));
```

As in a form, only the fields you show are saved. You don't need `$fillable`.

## A new record that has something already

```php
CreateAction::make()->model(Client::class)
    ->newRecordUsing(fn () => (new Client)->forceFill(['kind' => 'company']))
    ->schema([TextInput::make('name')->required()]),
```

`newRecordUsing()` returns the record that the dialog starts with. For one that belongs to something: `fn () => $doctor->clients()->make()`.

## In a resource

In the table and on the pages of a [resource](../resources/resources.md) these need no model and no fields. They go to the page for it, or open a dialog with the form of the resource if there is no such page.

## One after another

`CreateAction` has a second button that saves and starts the next one.

```php
CreateAction::make()->model(Client::class)->schema([
    Select::make('doctor_id')->relationship(),
    TextInput::make('name')->required(),
])->createAnother(keeping: ['doctor_id']),
```

`keeping` names fields that keep their value for the next one. `createAnother(false)` takes the button away.

## Undo

After deleting a record with [`SoftDeletes`](https://laravel.com/docs/eloquent#soft-deleting), the message has an "Undo" button. It brings the record back, for the person who deleted it and may restore it, for ten minutes. It also works if they went to another page of the panel in between.

If the model has no `SoftDeletes`, the dialog says that it can't be undone.

## Copies

```php
ReplicateAction::make()->record($this->client)
    ->except(['number'])
    ->beforeReplicaSaved(fn (Client $replica) => $replica->name .= ' (copy)'),
```

`except()` leaves out columns that must be unique. With a `schema()`, people can change the copy before it is saved.

## A new option in a select

A select from another table can have a button that makes a new record, and one that changes the chosen record. People don't have to leave the form they are in.

```php
Select::make('doctor_id')->relationship()->searchable()
    ->createOption([TextInput::make('name')->required()])
    ->editOption([TextInput::make('name')->required()]),
```

The new record is chosen at once. The buttons are only there for people who may `create` or `update` a doctor, says its policy. A closure as the second argument changes the action: `createOption([...], fn (Action $action) => $action->label('Add a doctor'))`.

Without a relationship, return the value of the new option:

```php
Select::make('colour')->options(fn (): array => Setting::colours())
    ->createOption([TextInput::make('name')->required()], fn (Action $action) => $action->label('Add a colour')->action(fn (array $data): string => Setting::addColour($data['name']))),
```
