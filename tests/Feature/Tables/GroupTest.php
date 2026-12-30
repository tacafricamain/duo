<?php

declare(strict_types=1);

use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Group;
use Duo\Tables\PageMode;
use Duo\Tables\Summary;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $ada = doctor('Ada Obi', 'Eyes');
    $tunde = doctor('Tunde Bello', 'Heart');
    client('Chidi', ['doctor_id' => $tunde->id, 'balance' => 100, 'visits_at' => '2026-03-02 10:00']);
    client('Amaka', ['doctor_id' => $ada->id, 'balance' => 20, 'visits_at' => '2026-03-01 09:00']);
    client('Bola', ['doctor_id' => $ada->id, 'balance' => 60, 'visits_at' => '2026-03-01 17:00']);
    client('Dayo', ['balance' => null]);
});

/** @return list<string> */
function headings(Testable $page): array
{
    preg_match_all('/<tr class="duo-row-group".*?<\/tr>/s', html($page), $found);

    return array_map(fn (string $row): string => trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($row)))), $found[0]);
}

/** What is below the table, without the names of the columns. */
function totals(Testable $page): string
{
    preg_match('/<tfoot>.*<\/tfoot>/s', html($page), $found);

    return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<b>', ' ', $found[0] ?? '')))));
}

$table = fn (Table $table): Table => $table->query(Client::class)->groups([Group::make('doctor.name')->label('Doctor'), Group::make('visits_at')->date()->collapsible()])->columns([
    TextColumn::make('name')->sortable(),
    TextColumn::make('balance')->money('USD')->sortable()->summary(Summary::sum(), Summary::average()->label('Usually')),
]);

it('groups the records by what someone chooses', function () use ($table): void {
    $page = table($table);

    expect(headings($page))->toBe([])
        ->and(column(choose($page, 'group', 'doctor.name')))->toBe(inOrder(['Dayo'], ['Amaka', 'Bola', 'Chidi']))
        ->and(headings($page))->toBe(inOrder(['None'], ['Ada Obi Total $80.00 Usually $40.00', 'Tunde Bello Total $100.00 Usually $100.00']))
        ->and(column(choose($page, 'sort', '-name')))->toBe(inOrder(['Dayo'], ['Bola', 'Amaka', 'Chidi']))
        ->and(column(choose($page, 'group', 'balance')))->toBe(['Dayo', 'Chidi', 'Bola', 'Amaka']);
});

it('groups by day, and folds groups away', function () use ($table): void {
    $page = table($table);
    choose($page, 'group', 'visits_at');

    expect(array_values(array_diff(headings($page), ['None'])))->toBe(['Sunday 1 March 2026 Total $80.00 Usually $40.00', 'Monday 2 March 2026 Total $100.00 Usually $100.00'])
        ->and(html($page))->toContain('data-duo-fold aria-expanded="true"');
});

it('is always grouped if you say so', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->groupBy(Group::make('kind')->title(fn ($record): string => "Kind {$record->name}")->description(fn (): string => 'All of them')));

    expect(headings($page)[0])->toContain('Kind Chidi All of them');
});

it('adds up all pages, and only what matches', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->perPage(2)->modifyQuery(fn ($query) => $query->where('name', '!=', 'Chidi')));

    expect(totals($page))->toBe('Total $80.00Usually $40.00');
});

it('has more summaries, and your own', function (): void {
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([
        TextColumn::make('name')->summary(Summary::count()->label('Clients')),
        TextColumn::make('visits_at')->date('j M')->summary(Summary::range()),
        TextColumn::make('doctor.name')->summary(Summary::values()),
        TextColumn::make('balance')->summary(Summary::make(fn ($query): string => 'Highest '.(int) $query->max('balance'))->label('')),
    ]));

    expect(totals($page))->toContain('Clients 4', '1 Mar – 2 Mar', 'Ada Obi', 'Tunde Bello', 'Highest 100');
});

it('counts and adds up related records', function (): void {
    foreach (['Eyes', 'Teeth'] as $name) {
        Client::orderBy('id')->first()->programs()->create(['name' => $name]);
    }

    $page = table(fn (Table $table) => $table->query(Client::class)->columns([
        TextColumn::make('name'),
        TextColumn::make('programs_count')->label('Programs')->counts('programs')->sortable()->summary(Summary::sum()),
    ]));

    expect(column($page, 1))->toBe(['2', '0', '0', '0'])
        ->and(totals($page))->toBe('Total 2')
        ->and(column(choose($page, 'sort', 'programs_count')))->toBe(['Amaka', 'Bola', 'Dayo', 'Chidi']);
});

it('adds up records that don\'t come from a database', function (): void {
    $page = table(fn (Table $table) => $table->records([['id' => 1, 'name' => 'A', 'team' => 'Red', 'points' => 3], ['id' => 2, 'name' => 'B', 'team' => 'Blue', 'points' => 4], ['id' => 3, 'name' => 'C', 'team' => 'Red', 'points' => 5]])
        ->pages(PageMode::None)->groupBy('team')->columns([TextColumn::make('name'), TextColumn::make('points')->summary(Summary::sum())]));

    expect(headings($page))->toBe(['Blue Total 4', 'Red Total 8'])->and(totals($page))->toBe('Total 12');
});

it('says why it can\'t add up something that PHP works out', function (): void {
    table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name')->state(fn (): int => 1)->summary(Summary::sum())]));
})->throws(Exception::class, 'works out its value in PHP');
