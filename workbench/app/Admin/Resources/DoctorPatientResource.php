<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Resources;

use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Resource;
use Duo\Support\Symbol;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Workbench\App\Models\Client;

/** The patients of one doctor: /admin/doctors/1/patients. */
class DoctorPatientResource extends Resource
{
    protected static string $model = Client::class;

    protected static string $label = 'patient';

    protected static string $slug = 'patients';

    protected static Symbol $icon = Symbol::Group;

    protected static string $parent = DoctorResource::class;

    protected static string $relationship = 'clients';

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            TextInput::make('name')->required(),
            TextInput::make('phone')->tel(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('phone')->placeholder('–')])
            ->rowActions([EditAction::make()]);
    }
}
