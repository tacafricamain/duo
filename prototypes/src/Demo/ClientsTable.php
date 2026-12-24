<?php

declare(strict_types=1);

namespace Duo\Prototypes\Demo;

use Duo\Prototypes\Actions\Action;
use Duo\Prototypes\Fields\Field;
use Duo\Prototypes\Tables\Column;
use Duo\Prototypes\Tables\Filter;
use Duo\Prototypes\Tables\HasTable;
use Duo\Prototypes\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * One definition, used by both screens. This is what a developer would write in a resource.
 */
trait ClientsTable
{
    use HasTable;

    public static int $perPage = 50;

    /** @return Table<Client> */
    protected function table(): Table
    {
        $user = Auth::user();
        assert($user instanceof User);

        return Table::make('Clients', fn () => Client::query()->where('clinic_id', $user->clinic_id))
            ->perPage(self::$perPage)
            ->columns([
                Column::make('name')->primary()->searchable()->sortable(),
                Column::make('phone')->secondary()->searchable(),
                Column::make('email')->searchable(),
                Column::make('city')->sortable(),
                Column::make('doctor.name')->label('Doctor')->searchable()->sortable(),
                Column::make('status')->format(fn (string $state) => ucfirst($state))->chip(fn (string $state) => match ($state) {
                    'active' => 'success',
                    'pending' => 'warning',
                    default => 'neutral',
                }),
                Column::make('visits')->sortable(),
                Column::make('balance')->sortable()->format(fn (int $state) => '₦'.number_format($state))->visibleWhen(fn () => $user->role === 'admin'),
                Column::make('last_visit')->sortable()->format(fn ($state) => $state?->format('j M Y')),
                Column::make('created_at')->label('Added')->format(fn ($state) => $state?->diffForHumans()),
            ])
            ->filters([
                Filter::make('status', ['active' => 'Active', 'pending' => 'Pending', 'archived' => 'Archived']),
            ])
            ->headerActions([
                Action::make('create')->onModel('create', Client::class)
                    ->label('New client')->submitLabel('Create client')->success('Client created')
                    ->fields($this->clientFields($user))
                    ->using(fn (array $data) => Client::create([...$data, 'doctor_id' => $data['doctor_id'] ?: null, 'clinic_id' => $user->clinic_id])),
            ])
            ->rowActions([
                Action::make('edit')->onRecord('update')
                    ->title('Edit client')->submitLabel('Save client')->success('Client saved')
                    ->fields($this->clientFields($user))
                    ->using(fn (array $data, ?Client $record) => $record?->update([...$data, 'doctor_id' => $data['doctor_id'] ?: null])),
                Action::make('delete')->onRecord('delete')->danger()
                    ->title('Delete client?')->text('This can\'t be undone.')->submitLabel('Delete client')->success('Client deleted')
                    ->using(fn (array $data, ?Client $record) => $record?->delete()),
            ]);
    }

    /** @return list<Field> */
    private function clientFields(User $user): array
    {
        return [
            Field::text('name')->rules(['required', 'string', 'max:120']),
            Field::text('phone', type: 'tel')->rules(['nullable', 'string', 'max:20']),
            Field::text('email', type: 'email')->rules(['nullable', 'email']),
            Field::select('status', fn () => ['active' => 'Active', 'pending' => 'Pending', 'archived' => 'Archived'])->rules(['required']),
            Field::select('doctor_id', fn () => Doctor::query()->where('clinic_id', $user->clinic_id)->orderBy('name')->pluck('name', 'id')->all())
                ->rules(['nullable'])
                ->createWith(
                    // Second dialog.
                    Action::make('doctor')->onModel('create', Doctor::class)
                        ->label('New doctor')->submitLabel('Add doctor')
                        ->fields([
                            Field::text('name', 'Doctor\'s name')->rules(['required', 'string', 'max:120']),
                            Field::select('speciality_id', fn () => Speciality::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->rules(['required'])
                                ->createWith(
                                    // Third dialog.
                                    Action::make('speciality')->onModel('create', Speciality::class)
                                        ->label('New speciality')->submitLabel('Add speciality')
                                        ->fields([
                                            Field::text('name', 'Speciality')->rules(['required', 'string', 'max:60']),
                                        ])
                                        ->using(fn (array $data) => Speciality::create($data)->getKey()),
                                ),
                        ])
                        ->using(fn (array $data) => Doctor::create([...$data, 'clinic_id' => $user->clinic_id])->getKey()),
                ),
        ];
    }
}
