<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Duo\Actions\Action;
use Duo\Support\Symbol;
use Duo\Tables\Columns\CheckboxColumn;
use Duo\Tables\Columns\ColorColumn;
use Duo\Tables\Columns\ColumnGroup;
use Duo\Tables\Columns\IconColumn;
use Duo\Tables\Columns\ImageColumn;
use Duo\Tables\Columns\SelectColumn;
use Duo\Tables\Columns\Stack;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\TextInputColumn;
use Duo\Tables\Columns\ToggleColumn;
use Duo\Tables\Columns\ViewColumn;
use Duo\Tables\Filters\Filter;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Group;
use Duo\Tables\PageMode;
use Duo\Tables\Summary;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\Models\Visit;
use Workbench\App\VisitStatus;

/** Every kind of column, and every way a table can look. */
#[Layout('workbench::components.live')]
final class EveryTable extends Component
{
    use WithTables;

    protected function shown(Table $table): Table
    {
        return $table->query(Visit::query()->whereNotNull('colour'))->heading('Columns that show something')
            ->columns([
                TextColumn::make('client')->avatar()->description(fn (Visit $record): ?string => $record->phone),
                TextColumn::make('needs')->chip()->limitList(2),
                ImageColumn::make('picture')->state(fn (): array => ['/examples/logo.svg', '/examples/logo-dark.svg'])->round()->stacked()->alt('Logo'),
                IconColumn::make('is_paid')->label('Paid')->boolean(),
                ColorColumn::make('colour')->code(),
                TextColumn::make('email')->copyable()->icon(Symbol::Mail)->url(fn (Visit $record): string => "mailto:{$record->email}"),
                TextColumn::make('note')->lines(2)->wrap(),
                ViewColumn::make('fee')->view('workbench::tables.fee'),
            ])
            ->rowTone(fn (Visit $record): ?string => $record->status === VisitStatus::Missed ? 'error' : null)
            ->defaultSort('id')->perPage(5, []);
    }

    protected function changed(Table $table): Table
    {
        return $table->query(Visit::query()->whereNotNull('colour'))->heading('Columns that can be changed', 'What you type is saved when you leave the cell.')
            ->columns([
                TextColumn::make('client'),
                ColumnGroup::make('In the clinic', [
                    TextInputColumn::make('room')->required()->maxLength(8),
                    SelectColumn::make('status')->options(VisitStatus::class)->required(),
                ]),
                ColumnGroup::make('Money', [
                    TextInputColumn::make('fee')->numeric()->minValue(0),
                    ToggleColumn::make('is_paid')->label('Paid'),
                    CheckboxColumn::make('has_room')->state(fn (Visit $record): bool => $record->room !== '-')->saveUsing(fn (Visit $record, bool $state) => $record->update(['room' => $state ? 'Room 1' : '-'])),
                ]),
            ])
            ->defaultSort('id')->perPage(5, [])->compact();
    }

    protected function cards(Table $table): Table
    {
        return $table->query(Visit::class)->heading('Cards')->cards()->pages(PageMode::Simple)
            ->columns([
                TextColumn::make('client')->avatar()->searchable()->sortable(),
                Stack::make([TextColumn::make('doctor.name'), TextColumn::make('starts_at')->dateTime()]),
                TextColumn::make('status')->chip(),
                TextColumn::make('fee')->money('NGN', locale: 'en_NG')->onPhone(),
            ])
            ->rowActions([Action::make('call')->icon(Symbol::Call)->iconButton()->url(fn (Visit $record): string => "tel:{$record->phone}")])
            ->filters([SelectFilter::make('status')->options(VisitStatus::class), Filter::make('unpaid')->query(fn ($query) => $query->where('is_paid', false))])
            ->filtersIn('menu')
            ->defaultSort('client')->perPage(6, []);
    }

    protected function grouped(Table $table): Table
    {
        return $table->query(Visit::class)->label('visit')->heading('Groups and totals')->striped()
            ->columns([
                TextColumn::make('client'),
                TextColumn::make('starts_at')->dateTime(),
                TextColumn::make('fee')->money('NGN', locale: 'en_NG')->summary(Summary::sum(), Summary::average()),
            ])
            ->filters([SelectFilter::make('doctor')->relationship(), SelectFilter::make('status')->options(VisitStatus::class)])
            ->filtersIn('above')->filtersOnButton()
            ->groupBy(Group::make('status'))->defaultSort('starts_at')->perPage(12, []);
    }

    protected function line(Table $table): Table
    {
        return $table->query(Visit::query()->where('room', 'Line'))->label('person', 'people')->heading('The waiting line', 'Drag them, or use the arrow keys.')
            ->columns([TextColumn::make('client'), TextColumn::make('phone')])
            ->reorderable('place')->perPage(10, []);
    }

    protected function rooms(Table $table): Table
    {
        return $table->records([
            ['id' => 1, 'name' => 'Baobab', 'seats' => 4, 'free' => true],
            ['id' => 2, 'name' => 'Iroko', 'seats' => 12, 'free' => false],
            ['id' => 3, 'name' => 'Mahogany', 'seats' => 2, 'free' => true],
        ])->label('room')->heading('From an array')
            ->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('seats')->number()->sortable(), IconColumn::make('free')->boolean()]);
    }

    protected function later(Table $table): Table
    {
        return $table->query(Visit::query()->whereNotNull('colour'))->heading('Loaded after the page')->deferred()
            ->columns([TextColumn::make('client')->avatar(), TextColumn::make('status')->chip(), TextColumn::make('fee')->money('NGN', locale: 'en_NG')])->perPage(5, []);
    }

    protected function nothing(Table $table): Table
    {
        return $table->query(Visit::query()->whereKey(0))->heading('Nothing yet')->columns([TextColumn::make('client')])
            ->emptyState('No visits yet', 'Plan the first one, and it will be here.', actions: [Action::make('plan')->label('Plan a visit')->url('/tables/visits')]);
    }

    public function render(): string
    {
        return <<<'BLADE'
            <x-duo::page title="Every table">
                @foreach ([$this->shown, $this->changed, $this->cards, $this->grouped, $this->line, $this->rooms, $this->later, $this->nothing] as $table)
                    <x-duo::card wire:key="card-{{ $loop->index }}">{{ $table }}</x-duo::card>
                @endforeach
            </x-duo::page>
            BLADE;
    }
}
