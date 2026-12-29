<?php

declare(strict_types=1);

namespace Workbench\App;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\CreateAction;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\ReplicateAction;
use Duo\Actions\ViewAction;
use Duo\Actions\WithActions;
use Duo\Forms\Components\Radio;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Schemas\Get;
use Duo\Schemas\Set;
use Duo\Support\Symbol;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use RuntimeException;
use Workbench\App\Models\Client;

/**
 * A list of clients with everything that can be done to them, for a page in a panel and for one without.
 *
 * @property-read ViewAction $viewClient
 * @property-read EditAction $editClient
 * @property-read ReplicateAction $copyClient
 * @property-read DeleteAction $deleteClient
 * @property-read ForceDeleteAction $eraseClient
 */
trait ManagesClients
{
    use WithActions;

    #[Url]
    public string $search = '';

    /** @return array<array-key, Action|ActionGroup|null|false> */
    protected function getActions(): array
    {
        return [
            CreateAction::make()->model(Client::class)->schema($this->clientFields())->createAnother(keeping: ['doctor'])->shortcut('n'),
        ];
    }

    /** @return array<int, mixed> Three dialogs deep: a client, their new doctor, and that doctor's title */
    private function clientFields(): array
    {
        return [
            TextInput::make('name')->required()->minLength(3),
            Select::make('doctor')->relationship()->searchable()
                ->createOption([
                    TextInput::make('name')->label('Name of the doctor')->required()->actions([
                        Action::make('title')->label('Add a title')->icon(Symbol::Badge)->submitLabel('Use this title')
                            ->schema([Radio::make('title')->options(['Dr' => 'Dr', 'Prof' => 'Prof', 'Nurse' => 'Nurse'])->required()])
                            ->action(fn (array $data, Get $get, Set $set) => $set('name', trim("{$data['title']} {$get('name')}"))),
                    ]),
                ])
                ->editOption([TextInput::make('name')->label('Name of the doctor')->required()]),
            Textarea::make('notes'),
        ];
    }

    protected function star(Action $action): Action
    {
        return $action->model(Client::class)->label('Star')->icon(Symbol::Star)->iconButton()->optimistic()
            ->authorize('update')
            ->pressed(fn (Client $record): bool => (bool) ($record->settings['star'] ?? false))
            ->action(function (Client $record): void {
                // So that the browser tests can see what happens if the server fails.
                str_contains($record->name, 'Broken') && throw new RuntimeException('This one always fails.');
                $record->forceFill(['settings' => [...(array) $record->settings, 'star' => ! ($record->settings['star'] ?? false)]])->save();
            });
    }

    protected function archive(Action $action): Action
    {
        return $action->model(Client::class)->icon(Symbol::Archive)->iconButton()->optimistic('.duo-list-row')->authorize('update')
            ->action(function (Client $record): void {
                str_contains($record->name, 'Broken') && throw new RuntimeException('This one always fails.');
                $record->forceFill(['is_active' => false])->save();
            })
            ->successMessage(fn (Client $record): string => "{$record->name} archived");
    }

    protected function viewClient(ViewAction $action): ViewAction
    {
        return $action->model(Client::class)->schema($this->clientFields())->sheet();
    }

    protected function editClient(EditAction $action): EditAction
    {
        return $action->model(Client::class)->schema($this->clientFields());
    }

    protected function copyClient(ReplicateAction $action): ReplicateAction
    {
        return $action->model(Client::class)->schema([TextInput::make('name')->required()]);
    }

    protected function deleteClient(DeleteAction $action): DeleteAction
    {
        return $action->model(Client::class);
    }

    protected function eraseClient(ForceDeleteAction $action): ForceDeleteAction
    {
        return $action->model(Client::class)->explainRefusal();
    }

    /** What is behind the three dots of a client. */
    protected function more(Client $client): ActionGroup
    {
        return ActionGroup::make([$this->viewClient, $this->editClient, $this->copyClient, $this->deleteClient, $this->eraseClient])->label("Actions for {$client->name}")->for($client);
    }

    /** @return Collection<int, Client> */
    private function clients(): Collection
    {
        return Client::query()->with('doctor')->where('is_active', true)
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($this->search, '%_\\').'%'))
            ->latest('id')->limit(8)->get();
    }
}
