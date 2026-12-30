<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Resources;

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Form;
use Duo\Panels\Resources\Resource;
use Duo\Support\Symbol;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Workbench\App\Models\Doctor;

/** Fields without a section, and another resource inside it. */
class DoctorResource extends Resource
{
    protected static string $model = Doctor::class;

    protected static Symbol $icon = Symbol::Stethoscope;

    protected static string $navigationGroup = 'Clinic';

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            TextInput::make('name')->required(),
            TextInput::make('field')->label('What they treat'),
            Toggle::make('is_working')->label('Works here now')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('field')->label('Treats')->placeholder('–'),
                TextColumn::make('clients_count')->label('Patients')->counts('clients')->sortable(),
            ])
            ->defaultSort('name')
            ->rowActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getRecordPages(): array
    {
        return ['edit', DoctorPatientResource::class];
    }
}
