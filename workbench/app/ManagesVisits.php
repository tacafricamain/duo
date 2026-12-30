<?php

declare(strict_types=1);

namespace Workbench\App;

use Duo\Actions\CreateAction;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\ViewAction;
use Duo\Forms\Components\DateTimePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Support\Symbol;
use Duo\Tables\Actions\BulkAction;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Actions\RestoreBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\ToggleColumn;
use Duo\Tables\Filters\DateFilter;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Filters\YesNoFilter;
use Duo\Tables\Group;
use Duo\Tables\Summary;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Workbench\App\Models\Visit;

/** The visits to an invented clinic with most of what a table can do, for a page in a panel and for one without. */
trait ManagesVisits
{
    use WithTables;

    protected function table(Table $table): Table
    {
        return $table
            ->query(Visit::class)
            ->columns([
                TextColumn::make('client')->avatar()->searchable()->sortable()->description(fn (Visit $record): ?string => $record->email),
                TextColumn::make('doctor.name')->searchable()->sortable()->placeholder('Nobody yet'),
                TextColumn::make('starts_at')->label('Starts')->dateTime()->sortable(),
                TextColumn::make('status')->chip()->sortable(),
                TextColumn::make('fee')->money('NGN', locale: 'en_NG')->sortable()->summary(Summary::sum()),
                ToggleColumn::make('is_paid')->label('Paid'),
                TextColumn::make('phone')->copyable()->toggleable(hidden: true)->searchable(),
                TextColumn::make('room')->toggleable(hidden: true),
            ])
            ->movableColumns()
            ->details([TextColumn::make('phone')->copyable(), TextColumn::make('note')->placeholder('Nothing written down')])
            ->filters([
                SelectFilter::make('status')->options(VisitStatus::class)->multiple(),
                SelectFilter::make('doctor')->relationship()->searchable(),
                YesNoFilter::make('is_paid')->label('Paid'),
                DateFilter::make('starts_at')->label('Starts'),
                TrashedFilter::make(),
            ])
            ->groups([Group::make('doctor.name')->label('Doctor'), Group::make('status'), Group::make('starts_at')->label('Day')->date()])
            ->topActions([CreateAction::make()->schema($this->visitFields())])
            ->rowActions([
                ViewAction::make()->schema($this->visitFields())->sheet(),
                EditAction::make()->schema($this->visitFields()),
                DeleteAction::make(),
            ])
            ->rowAction('view')
            ->bulkActions([
                BulkAction::make('arrived')->icon(Symbol::Check)->authorize('update')->each(fn (Visit $record) => $record->update(['status' => VisitStatus::Arrived])),
                RestoreBulkAction::make(),
                DeleteBulkAction::make(),
            ])
            ->defaultSort('starts_at')
            ->perPage(10, [10, 25, 50]);
    }

    /** @return array<int, mixed> */
    private function visitFields(): array
    {
        return [
            TextInput::make('client')->required(),
            Select::make('doctor')->relationship()->searchable(),
            DateTimePicker::make('starts_at')->label('Starts')->default(fn () => today()->addWeek()->setTime(9, 0)),
            Select::make('status')->options(VisitStatus::class)->required()->default('planned'),
            TextInput::make('fee')->numeric()->minValue(0)->default(0),
            Textarea::make('note'),
        ];
    }
}
