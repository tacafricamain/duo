<?php

declare(strict_types=1);

use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Tab;
use Duo\Schemas\Components\Tabs;
use Duo\Schemas\Get;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Components\EmbeddedTable;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** A form with a table in a tab. */
class DoctorWithClients extends Component
{
    use WithForms;
    use WithTables;

    public static string $name = 'clients';

    public array $data = [];

    protected function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            TextInput::make('title')->live(),
            Section::make('Extra')->visible(fn (Get $get): bool => $get('title') === 'more')->schema([TextInput::make('more')]),
            Tabs::make('Doctor')->schema([Tab::make('Clients')->schema([EmbeddedTable::make(self::$name)])]),
        ]);
    }

    protected function clients(Table $table): Table
    {
        return $table->query(Client::class)->searchable()->columns([TextColumn::make('name')->searchable()]);
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}

/** What the browser gets after someone changes something. */
function change(string $path, string $value): Testable
{
    return Livewire::test(DoctorWithClients::class)->update(calls: [['method' => '$commit', 'params' => [], 'path' => '']], updates: [$path => $value]);
}

beforeEach(function () {
    DoctorWithClients::$name = 'clients';
    client('Ada');
    client('Bola');
});

it('draws a table among fields', function () {
    Livewire::test(DoctorWithClients::class)->assertSee('Ada')->assertSee('Bola')->assertSeeHtml('data-duo-table="clients"');
});

it('replaces only the records when someone searches', function () {
    $page = change('duoTables.clients.search', 'ada');
    $changes = implode('', $page->effects['islandFragments'] ?? []);

    expect($page->effects['html'] ?? null)->toBeNull()
        ->and($changes)->toContain('Ada')->not->toContain('Bola')->not->toContain('data.title');
});

it('leaves the table alone when a field changes', function () {
    $page = change('data.title', 'more');
    $changes = implode('', $page->effects['islandFragments'] ?? []);

    expect($page->effects['html'] ?? null)->toBeNull()
        ->and($changes)->toContain('data.more')->not->toContain('Ada');
});

it('says so when there is no such table', function () {
    DoctorWithClients::$name = 'others';
    expect(fn () => Livewire::test(DoctorWithClients::class))->toThrow('has no table "others"');
});
