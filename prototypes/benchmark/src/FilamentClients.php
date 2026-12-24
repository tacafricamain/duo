<?php

declare(strict_types=1);

namespace Duo\Benchmark;

use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Demo\Doctor;
use Duo\Prototypes\Demo\Speciality;
use Duo\Prototypes\Demo\User;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The same table as Duo\Prototypes\Demo\ClientsTable, written the way Filament's docs show. */
#[Layout('duo-prototypes::layout')]
final class FilamentClients extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public static int $perPage = 50;

    public function table(Table $table): Table
    {
        $user = Auth::user();
        assert($user instanceof User);

        return $table
            ->heading('Clients')
            ->query(fn () => Client::query()->where('clinic_id', $user->clinic_id))
            ->paginated([self::$perPage])
            ->defaultPaginationPageOption(self::$perPage)
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('city')->sortable(),
                TextColumn::make('doctor.name')->label('Doctor')->searchable()->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state))->color(fn (string $state) => match ($state) {
                    'active' => 'success',
                    'pending' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('visits')->sortable(),
                TextColumn::make('balance')->sortable()->formatStateUsing(fn (int $state) => '₦'.number_format($state))->visible(fn () => $user->role === 'admin'),
                TextColumn::make('last_visit')->sortable()->date('j M Y'),
                TextColumn::make('created_at')->label('Added')->since(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'pending' => 'Pending', 'archived' => 'Archived']),
            ])
            // Filter as soon as a value is picked, like the Duo table.
            ->deferFilters(false)
            ->headerActions([
                CreateAction::make()->model(Client::class)->authorize('create', Client::class)->schema($this->fields($user))
                    ->mutateDataUsing(fn (array $data) => [...$data, 'clinic_id' => $user->clinic_id]),
            ])
            ->recordActions([
                EditAction::make()->authorize('update')->schema($this->fields($user)),
                DeleteAction::make()->authorize('delete'),
            ]);
    }

    /** @return list<TextInput|Select> */
    private function fields(User $user): array
    {
        return [
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('phone')->tel()->maxLength(20),
            TextInput::make('email')->email(),
            Select::make('status')->options(['active' => 'Active', 'pending' => 'Pending', 'archived' => 'Archived'])->required(),
            Select::make('doctor_id')->label('Doctor')
                ->options(fn () => Doctor::query()->where('clinic_id', $user->clinic_id)->orderBy('name')->pluck('name', 'id')->all())
                ->createOptionAction(fn (Action $action) => $action->authorize('create', Doctor::class))
                ->createOptionForm([
                    TextInput::make('name')->label('Doctor\'s name')->required()->maxLength(120),
                    Select::make('speciality_id')->required()
                        ->options(fn () => Speciality::query()->orderBy('name')->pluck('name', 'id')->all()),
                ])
                ->createOptionUsing(fn (array $data) => Doctor::create([...$data, 'clinic_id' => $user->clinic_id])->getKey()),
        ];
    }

    public function render(): View
    {
        return view('duo-benchmark::filament');
    }
}
