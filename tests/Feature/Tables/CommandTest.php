<?php

declare(strict_types=1);

use App\Duo\Tables\ClientsTable;
use Duo\Tables\Columns\Column;
use Duo\Tables\Table;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    // An empty app of its own, so that nothing is written into the demo app.
    $this->base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'duo-'.bin2hex(random_bytes(6));
    mkdir("{$this->base}/app", 0755, true);
    file_put_contents("{$this->base}/composer.json", '{"autoload": {"psr-4": {"App\\\\": "app/"}}}');
    $this->app->setBasePath($this->base);
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->base));

function make(string $command, array $options): string
{
    Artisan::call($command, [...$options, '--no-interaction' => true]);

    return Artisan::output();
}

it('makes a table from what is in the database', function () {
    make('make:duo-table', ['name' => 'Shop/clients', '--model' => Client::class, '--generate' => true]);
    $code = file_get_contents($file = "{$this->base}/app/Duo/Tables/Shop/ClientsTable.php");

    expect($code)->toContain('namespace App\Duo\Tables\Shop;')
        ->toContain('->query(Client::class)')
        ->toContain("TextColumn::make('doctor.name')->searchable()->sortable(),")
        ->toContain("TextColumn::make('name')->searchable()->sortable(),")
        ->toContain("TextColumn::make('kind')->chip()->sortable(),")
        ->toContain("TextColumn::make('born_on')->date()->sortable(),")
        ->toContain("TextColumn::make('visits_at')->dateTime()->sortable(),")
        ->toContain("TextColumn::make('call_at')->time()->sortable(),")
        ->toContain("TextColumn::make('balance')->number()->sortable(),")
        ->toContain("IconColumn::make('is_active')->boolean(),")
        ->toContain("TextColumn::make('created_at')->dateTime()->sortable()->toggleable(hidden: true),")
        ->toContain("SelectFilter::make('doctor')->relationship(title: 'name')->searchable(),")
        ->toContain("SelectFilter::make('kind')->options(ClientKind::class),")
        ->toContain("YesNoFilter::make('is_active'),")
        ->toContain('TrashedFilter::make(),')
        ->toContain('use '.ClientKind::class.';')
        // On a phone the first column is the heading.
        ->toMatch("/columns\(\[\s+TextColumn::make\('name'\)/")
        // A number that means nothing, and JSON that nobody can read.
        ->not->toContain('doctor_id')->not->toContain("'id'")->not->toContain('settings');

    require $file;
    client('Ada', ['balance' => 5, 'kind' => 'person']);
    client('Bola', ['kind' => 'company']);

    table(fn (Table $table): Table => App\Duo\Tables\Shop\ClientsTable::configure($table))
        ->assertSee('Ada')->assertSee('Bola')
        ->set('duoTables.table.search', 'ada')->assertSee('Ada')->assertDontSee('Bola')
        ->set('duoTables.table.search', '')->set('duoTables.table.filters.kind', 'company')->assertSee('Bola')->assertDontSee('Ada');
});

it('leaves out what is secret', function () {
    make('make:duo-table', ['name' => 'UsersTable', '--model' => User::class, '--generate' => true]);

    expect(file_get_contents("{$this->base}/app/Duo/Tables/UsersTable.php"))->toContain('class UsersTable')->toContain("'email'")
        ->not->toContain('password')->not->toContain('token')->not->toContain('secret');
});

it('makes a table without looking in the database', function () {
    make('make:duo-table', ['name' => 'Clients', '--model' => Client::class]);
    $code = file_get_contents($file = "{$this->base}/app/Duo/Tables/ClientsTable.php");
    require $file;

    expect($code)->toContain("TextColumn::make('id'),")->and((string) shell_exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file)))->toContain('No syntax errors');
    client('Ada');
    table(fn (Table $table): Table => ClientsTable::configure($table))->assertOk();
});

it('says what is wrong', function () {
    expect(make('make:duo-table', ['name' => 'Horses']))->toContain('no model called "Horse"')->toContain('--model=')
        ->and(make('make:duo-table', ['name' => 'Horses', '--model' => 'Pony']))->toContain('make:model Pony')
        ->and(make('make:duo-table', ['name' => 'Table']))->toContain('needs a name')
        ->and(make('make:duo-table', ['name' => 'Clients', '--model' => Client::class]))->toContain('created')
        ->and(make('make:duo-table', ['name' => 'Clients', '--model' => Client::class]))->toContain('exists already')
        ->and(make('make:duo-column', ['name' => 'Column']))->toContain('can\'t be the name');
});

it('makes a column that works', function () {
    make('make:duo-column', ['name' => 'Star rating']);
    require "{$this->base}/app/Duo/Columns/StarRating.php";
    app('view')->addLocation("{$this->base}/resources/views");
    $class = 'App\Duo\Columns\StarRating';
    client('Ada', ['balance' => 2]);
    client('Bola', ['balance' => null]);

    expect(is_subclass_of($class, Column::class))->toBeTrue();
    table(fn (Table $table): Table => $table->query(Client::class)->columns([$class::make('balance')->most(3)]))
        ->assertSee('★★☆')->assertSeeHtml('aria-label="2 / 3"')->assertSee('–');
});
