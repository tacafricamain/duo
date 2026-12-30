<?php

declare(strict_types=1);

use Duo\Support\Symbol;
use Duo\Tables\Actions\BulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Duo\Tables\TableTab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    client('Ada', ['is_active' => true]);
    client('Bola', ['is_active' => false]);
    client('Chidi', ['is_active' => false]);
});

function tabs(Table $table): Table
{
    return $table->query(Client::class)->columns([TextColumn::make('name')->searchable()])->defaultSort('name')->tabs([
        TableTab::make('all'),
        TableTab::make('active')->query(fn (Builder $query) => $query->where('is_active', true))->counts(),
        TableTab::make('left')->label('Left us')->icon(Symbol::Archive)->query(fn (Builder $query) => $query->where('is_active', false)->orWhere('name', 'nobody'))->counts(tone: 'error'),
        TableTab::make('secret')->visible(false),
    ]);
}

/** @return array<string, bool> The text of each tab, and whether it is open */
function openTabs(Testable $page): array
{
    preg_match_all('/<button type="button"([^>]*)class="duo-tab"[^>]*>(.*?)<\/button>/s', html($page), $found, PREG_SET_ORDER);

    return array_combine(array_map(fn (array $tab): string => trim((string) preg_replace('/\s+/', ' ', strip_tags(str_replace('<span', ' <span', $tab[2])))), $found), array_map(fn (array $tab): bool => str_contains($tab[1], 'aria-current'), $found));
}

test('tabs show a part of the records, and say which one is open', function () {
    $page = table(tabs(...));

    expect(openTabs($page))->toBe(['All' => true, 'Active 1' => false, 'Left us 2' => false])->and(column($page))->toBe(['Ada', 'Bola', 'Chidi']);

    choose($page, 'page', 2);
    choose($page, 'tab', 'left');
    expect(openTabs($page))->toBe(['All' => false, 'Active 1' => false, 'Left us 2' => true])->and(column($page))->toBe(['Bola', 'Chidi'])
        ->and($page->instance()->duoTables['table']['page'])->toBe(1);

    // An "or" in the query of a tab doesn't undo the search.
    choose($page, 'search', 'chi');
    expect(column($page))->toBe(['Chidi']);
});

test('the open tab is in the address, unless it is the first one', function () {
    $page = table(tabs(...), ['tab' => 'active']);
    $url = $page->effects['url']['duoTables.table.tab'];

    expect(column($page))->toBe(['Ada'])->and($url['as'])->toBe('tab')->and($url['except'])->toBe('all');
});

test('a tab that does not exist, or that someone may not see, opens the first one', function (mixed $tab) {
    expect(openTabs(table(tabs(...), ['tab' => $tab])))->toBe(['All' => true, 'Active 1' => false, 'Left us 2' => false]);
})->with(['nothing', 'secret', [['a' => 'b']]]);

test('another tab can be open at first', function () {
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name')])->tabs([
        TableTab::make('all'),
        TableTab::make('active')->query(fn (Builder $query) => $query->where('is_active', true)),
    ], default: 'active'));

    expect(column($page))->toBe(['Ada'])->and($page->effects['url']['duoTables.table.tab']['except'])->toBe('active');
});

test('an empty tab says so', function () {
    Client::query()->where('is_active', false)->delete();
    $page = table(tabs(...), ['tab' => 'left']);

    expect(shown($page))->toContain('No clients in “Left us”');
});

test('all in a tab are only those in the tab, also if someone opens another one while they are asked', function () {
    $done = new Collection;
    $page = table(fn (Table $table) => tabs($table)->bulkActions([BulkAction::make('greet')->requiresConfirmation()->authorize(true)->each(fn (Client $record) => $done->push($record->name))]), ['tab' => 'left']);

    pressFor($page, 'greet', 'all');
    choose($page, 'tab', 'active');
    submit($page);

    expect($done->all())->toBe(['Bola', 'Chidi']);
});

test('rows of an array can have tabs too', function () {
    $rows = [['id' => 1, 'name' => 'Ada', 'open' => true], ['id' => 2, 'name' => 'Bola', 'open' => false]];
    $page = table(fn (Table $table) => $table->records($rows)->columns([TextColumn::make('name')])->tabs([
        TableTab::make('all'),
        TableTab::make('open')->matches(fn ($record) => $record->open)->counts(),
    ]), ['tab' => 'open']);

    expect(column($page))->toBe(['Ada'])->and(openTabs($page))->toBe(['All' => false, 'Open 1' => true]);
});

test('mistakes in tabs are explained', function (Closure $tabs, string $says) {
    expect(fn () => (new Table(new TablePage, 'table'))->tabs(...$tabs()))->toThrow(InvalidArgumentException::class, $says);
})->with([
    [fn () => [[TableTab::make('a'), TableTab::make('a')]], 'two tabs called "a"'],
    [fn () => [[TableTab::make('a')], 'b'], 'has no tab "b". It has: a.'],
    [fn () => [[TableTab::make('two words')]], 'can\'t be the name of a tab'],
]);
