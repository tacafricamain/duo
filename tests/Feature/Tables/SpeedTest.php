<?php

declare(strict_types=1);

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\ToggleColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\PageMode;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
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

it('starts each page of a very long table at the right place in the index', function (): void {
    manyClients(30);
    $page = table(fn (Table $table) => $table->query(Client::class)->pages(PageMode::Cursor)->perPage(10)->columns([TextColumn::make('name')->sortable(), TextColumn::make('doctor.name')]));
    choose($page, 'sort', 'name');
    $last = Client::query()->where('name', 'Client 15')->sole();
    $asked = [];
    DB::listen(function ($query) use (&$asked): void {
        $asked[] = $query->sql;
    });
    choose($page, 'page', (new Cursor(['clients.name' => $last->name, 'clients.id' => $last->id]))->encode());
    $clients = array_filter($asked, fn (string $sql): bool => str_contains($sql, 'limit'));

    // Those with the same name, and those after it. An "or" would make the database read everything before them.
    expect($clients)->toHaveCount(2)->and(implode($clients))->not->toContain(' or ')
        ->and(array_filter($asked, fn (string $sql): bool => str_contains($sql, 'doctors')))->toHaveCount(1)
        ->and(column($page)[0])->toBe('Client 16');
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
