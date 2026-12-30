<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Resources;

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Pages\ManageRecords;
use Duo\Panels\Resources\Resource;
use Duo\Support\Symbol;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Workbench\App\Models\Program;

/** One page, and dialogs to add and change a record. */
class ProgramResource extends Resource
{
    protected static string $model = Program::class;

    protected static Symbol $icon = Symbol::Assignment;

    protected static string $navigationGroup = 'Clinic';

    public static function form(Form $form): Form
    {
        return $form->schema([TextInput::make('name')->required()->maxLength(60)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('name')->searchable()->sortable()])
            ->rowActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['list' => ManageRecords::class];
    }
}
