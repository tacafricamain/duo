<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Resources;

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\RestoreAction;
use Duo\Actions\ViewAction;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Form;
use Duo\Panels\Resources\Pages\ViewRecord;
use Duo\Panels\Resources\Resource;
use Duo\Schemas\Components\Section;
use Duo\Support\Symbol;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Actions\RestoreBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Table;
use Duo\Tables\TableTab;
use Illuminate\Database\Eloquent\Builder;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;

/** Most of what a resource can do. The clients of the clinic are called patients here. */
class PatientResource extends Resource
{
    protected static string $model = Client::class;

    protected static string $label = 'patient';

    protected static string $slug = 'patients';

    protected static Symbol $icon = Symbol::Group;

    protected static string $navigationGroup = 'Clinic';

    protected static bool $findsDeleted = true;

    protected static bool $browsesRecords = true;

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Section::make('Who it is')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120)->autofocus(),
                Select::make('kind')->options(ClientKind::class)->default(ClientKind::Person)->required()->live(),
                TextInput::make('company')->visibleWhen('kind', 'company'),
                DatePicker::make('born_on')->label('Date of birth')->visibleWhen('kind', 'person'),
            ]),
            Section::make('How to reach them')->columns(2)->schema([
                TextInput::make('email')->email()->unique(),
                TextInput::make('phone')->tel(),
            ]),
            Select::make('doctor_id')->label('Doctor')->relationship('doctor', 'name')->searchable(),
            Toggle::make('is_active')->label('Still comes here')->default(true),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->primary()->searchable()->sortable(),
                TextColumn::make('phone')->secondary()->searchable()->placeholder('–'),
                TextColumn::make('doctor.name')->label('Doctor')->sortable(),
                TextColumn::make('kind')->chip(),
            ])
            ->defaultSort('name')
            ->tabs([
                TableTab::make('all'),
                TableTab::make('people')->query(fn (Builder $query) => $query->where('kind', 'person')),
                TableTab::make('companies')->query(fn (Builder $query) => $query->where('kind', 'company'))->counts(),
            ])
            ->filters([SelectFilter::make('doctor')->relationship('doctor', 'name'), TrashedFilter::make()])
            ->rowActions([ViewAction::make(), EditAction::make(), DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()])
            ->bulkActions([DeleteBulkAction::make(), RestoreBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [...parent::getPages(), 'view' => ViewRecord::class];
    }

    public static function getRecordPages(): array
    {
        return ['view', 'edit'];
    }
}
