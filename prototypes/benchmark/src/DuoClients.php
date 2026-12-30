<?php

declare(strict_types=1);

namespace Duo\Benchmark;

use Duo\Actions\Action;
use Duo\Actions\CreateAction;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Demo\Doctor;
use Duo\Prototypes\Demo\Speciality;
use Duo\Prototypes\Demo\User;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\PageMode;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The same table as FilamentClients, setting for setting. */
#[Layout('duo-prototypes::layout')]
final class DuoClients extends Component
{
    use WithTables;

    public static int $perPage = 50;

    public static PageMode $pages = PageMode::Numbered;

    protected function table(Table $table): Table
    {
        $user = Auth::user();
        assert($user instanceof User);

        return $table
            ->heading('Clients')
            ->query(fn () => Client::query()->where('clinic_id', $user->clinic_id))
            ->perPage(self::$perPage, [self::$perPage])
            ->pages(self::$pages)
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('city')->sortable(),
                TextColumn::make('doctor.name')->label('Doctor')->searchable()->sortable(),
                TextColumn::make('status')->chip()->format(fn (string $state) => ucfirst($state))->tone(fn (string $state) => match ($state) {
                    'active' => 'success',
                    'pending' => 'warning',
                    default => null,
                }),
                TextColumn::make('visits')->sortable(),
                TextColumn::make('balance')->sortable()->format(fn (int $state) => '₦'.number_format($state))->visible(fn () => $user->role === 'admin'),
                TextColumn::make('last_visit')->sortable()->date(),
                TextColumn::make('created_at')->label('Added')->since(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'pending' => 'Pending', 'archived' => 'Archived']),
            ])
            ->topActions([
                CreateAction::make()->model(Client::class)->schema($this->fields($user))
                    ->action(fn (array $data) => Client::create([...$data, 'clinic_id' => $user->clinic_id])),
            ])
            ->rowActions([
                EditAction::make()->schema($this->fields($user)),
                DeleteAction::make(),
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
                ->createOption([
                    TextInput::make('name')->label('Doctor\'s name')->required()->maxLength(120),
                    Select::make('speciality_id')->required()
                        ->options(fn () => Speciality::query()->orderBy('name')->pluck('name', 'id')->all()),
                ], fn (Action $action) => $action->authorize('create', Doctor::class)
                    ->action(fn (array $data) => Doctor::create([...$data, 'clinic_id' => $user->clinic_id])->getKey())),
        ];
    }

    public function render(): View
    {
        return view('duo-benchmark::duo');
    }
}
