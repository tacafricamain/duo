<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Schemas\Components\Tab;
use Duo\Schemas\Components\Tabs;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\TextInputColumn;
use Duo\Tables\Components\EmbeddedTable;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Visit;

/** A form with a table in one of its tabs. */
#[Layout('workbench::components.live')]
final class DoctorForm extends Component
{
    use WithForms;
    use WithTables;

    public Doctor $doctor;

    /** @var array<string, mixed> */
    public array $data = [];

    public int $saved = 0;

    protected function form(Form $form): Form
    {
        return $form->model($this->doctor)->schema([
            Tabs::make('Doctor')->schema([
                Tab::make('Visits')->schema([EmbeddedTable::make('visits')]),
                Tab::make('Details')->schema([TextInput::make('name')->required(), TextInput::make('field')]),
            ]),
        ]);
    }

    protected function visits(Table $table): Table
    {
        return $table
            ->query(fn () => Visit::query()->whereBelongsTo($this->doctor))
            ->columns([
                TextColumn::make('client')->searchable()->sortable(),
                TextColumn::make('starts_at')->label('Starts')->dateTime()->sortable(),
                TextInputColumn::make('room')->maxLength(20),
            ])
            ->defaultSort('starts_at')
            ->perPage(5, [5]);
    }

    public function save(): void
    {
        $this->form->save();
        $this->saved++;
    }

    public function render(): string
    {
        return <<<'BLADE'
            <x-duo::page title="Doctor" description="Saved {{ $saved }} times"><x-duo::form :for="$this->form" /></x-duo::page>
            BLADE;
    }
}
