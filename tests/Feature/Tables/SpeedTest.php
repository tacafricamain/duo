<?php

declare(strict_types=1);

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\ToggleColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

$table = fn (Table $table): Table => $table->query(Client::class)->perPage(100, [10, 50, 100])->columns([
    TextColumn::make('name')->avatar()->searchable()->sortable(),
    TextColumn::make('doctor.name')->sortable(),
    TextColumn::make('kind')->chip(),
    TextColumn::make('programs_count')->counts('programs'),
    TextColumn::make('tags.name'),
    TextColumn::make('email')->copyable(),
    TextColumn::make('phone'),
    TextColumn::make('balance')->money('USD')->sortable(),
    TextColumn::make('born_on')->date(),
    ToggleColumn::make('is_active'),
])->filters([SelectFilter::make('kind')->options(['person' => 'Person'])])
    ->rowActions([EditAction::make()->schema([]), DeleteAction::make()])->bulkActions([DeleteBulkAction::make()]);

/** @param  int<1, max>  $count */
function manyClients(int $count): void
{
    $doctors = [doctor('Ada')->id, doctor('Tunde')->id];
    Client::insert(array_map(fn (int $number): array => ['name' => "Client {$number}", 'doctor_id' => $doctors[$number % 2], 'email' => "client{$number}@example.com", 'phone' => '0803', 'balance' => $number, 'born_on' => '1990-01-01'], range(1, $count)));
}

it('asks the database the same few things, however many records there are', function () use ($table): void {
    manyClients(10);
    $few = queries(fn () => table($table));
    manyClients(90);

    expect(queries(fn () => expect(rows(table($table)))->toHaveCount(100)))->toBe($few)
        // How many there are, the records, and their doctors and tags.
        ->and($few)->toBe(4);
});

it('needs three questions for a list with one relationship', function (): void {
    manyClients(30);

    expect(queries(fn () => table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name'), TextColumn::make('doctor.name')]))))->toBe(3);
});

it('sends a small reply when someone searches', function () use ($table): void {
    manyClients(60);
    $page = table(fn (Table $one) => $table($one)->perPage(50));
    choose($page, 'search', 'client');
    $reply = json_encode($page->effects);

    expect(rows($page))->toHaveCount(50)
        ->and(strlen($reply))->toBeLessThan(150_000)
        ->and(strlen((string) gzencode($reply)))->toBeLessThan(10_000);
});

it('doesn\'t ask for a relationship that nobody shows', function (): void {
    manyClients(5);
    Doctor::query()->update(['name' => 'Nobody']);

    expect(queries(fn () => table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name'), TextColumn::make('doctor.name')->toggleable(hidden: true)]))))->toBe(2);
});
