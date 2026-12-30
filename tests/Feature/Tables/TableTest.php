<?php

declare(strict_types=1);

use Duo\Tables\Columns\TextColumn;
use Duo\Tables\PageMode;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Cursor;
use Livewire\Exceptions\MethodNotFoundException;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $ada = doctor('Ada Obi', 'Eyes');
    $tunde = doctor('Tunde Bello', 'Heart');
    client('Chidi Okafor', ['doctor_id' => $tunde->id, 'phone' => '0803', 'balance' => 1500, 'settings' => ['town' => 'Enugu']]);
    client('Amaka Eze', ['doctor_id' => $ada->id, 'phone' => '0901', 'balance' => 20, 'settings' => ['town' => 'Lagos']]);
    client('Bola Ade', ['doctor_id' => null, 'phone' => null, 'balance' => 300.5]);
});

$clients = fn (Table $table): Table => $table->query(Client::class)->columns([
    TextColumn::make('name')->searchable()->sortable(),
    TextColumn::make('doctor.name')->searchable()->sortable(),
    TextColumn::make('phone')->searchable(),
    TextColumn::make('balance')->money('USD')->sortable(),
]);

/** @return Closure(Table): Table */
$many = function (int $count = 60, ?PageMode $mode = null): Closure {
    Client::query()->forceDelete();
    foreach (range(1, $count) as $number) {
        client(sprintf('Client %02d', $number));
    }

    return fn (Table $table): Table => $table->query(Client::class)->columns([TextColumn::make('name')->searchable()->sortable()])->perPage(10)->pages($mode ?? PageMode::Numbered);
};

it('shows the records of a model', function () use ($clients): void {
    $page = table($clients)->assertOk();

    expect(column($page))->toBe(['Chidi Okafor', 'Amaka Eze', 'Bola Ade'])
        ->and(column($page, 1))->toBe(['Tunde Bello', 'Ada Obi', '–'])
        ->and(column($page, 3))->toBe(['$1,500.00', '$20.00', '$300.50'])
        ->and(shown($page))->toContain('wire:model.live.debounce.300ms="duoTables.table.search"', 'Search clients', '3 clients');
});

it('takes a query, a relationship or a closure too', function (): void {
    $doctor = Doctor::firstWhere('name', 'Ada Obi');
    $columns = [TextColumn::make('name')];

    expect(column(table(fn (Table $table) => $table->query(Client::where('balance', '>', 100))->columns($columns))))->toBe(['Chidi Okafor', 'Bola Ade'])
        ->and(column(table(fn (Table $table) => $table->query(fn () => $doctor->hasMany(Client::class))->columns($columns))))->toBe(['Amaka Eze'])
        ->and(column(table(fn (Table $table) => $table->query(Client::class)->modifyQuery(fn ($query) => $query->whereNull('doctor_id'))->columns($columns))))->toBe(['Bola Ade']);
});

it('needs records and says so', function (): void {
    table(fn (Table $table) => $table->columns([TextColumn::make('name')]));
})->throws(Exception::class, 'has no records');

// --- Search

it('searches in every column that is searchable, also in relationships', function () use ($clients): void {
    $page = table($clients);

    expect(column(choose($page, 'search', 'ada')))->toBe(['Amaka Eze'])
        ->and(column(choose($page, 'search', '08')))->toBe(['Chidi Okafor'])
        ->and(column(choose($page, 'search', '')))->toHaveCount(3);
});

it('needs every word to be somewhere, and keeps words between quotes together', function () use ($clients): void {
    $page = table($clients);

    expect(column(choose($page, 'search', 'eze ada')))->toBe(['Amaka Eze'])
        ->and(column(choose($page, 'search', 'eze tunde')))->toBe([])
        ->and(shown($page))->toContain('Nothing found', "clearDuoFilters('table')")
        ->and(column(choose($page, 'search', '"amaka eze"')))->toBe(['Amaka Eze'])
        ->and(column(choose($page, 'search', '"eze amaka"')))->toBe([]);
});

it('doesn\'t take signs in a search for something else', function () use ($clients): void {
    client('100% Cotton');
    $page = table($clients);

    expect(column(choose($page, 'search', '%')))->toBe(['100% Cotton'])
        ->and(column(choose($page, 'search', '_')))->toBe([])
        ->and(column(choose($page, 'search', "' or 1=1 --")))->toBe([]);
});

it('searches in json, in more columns, with a closure and in one column', function (): void {
    $page = table(fn (Table $table) => $table->query(Client::class)->searchable(['phone'])->columns([
        TextColumn::make('name')->searchable(['name', 'email'], ownField: true),
        TextColumn::make('settings.town')->searchable(),
        TextColumn::make('balance')->searchable(fn ($query, string $search) => $query->where('balance', is_numeric($search) ? $search : null)),
    ]));

    expect(column($page, 1))->toBe(['Enugu', 'Lagos', '–'])
        ->and(column(choose($page, 'search', 'enugu')))->toBe(['Chidi Okafor'])
        ->and(column(choose($page, 'search', '0901')))->toBe(['Amaka Eze'])
        ->and(column(choose($page, 'search', '1500')))->toBe(['Chidi Okafor'])
        ->and(column(choose(choose($page, 'search', ''), 'finds.name', 'bola')))->toBe(['Bola Ade'])
        ->and(shown($page))->toContain('Search in Name');
});

// --- Sorting

it('finds text in numbers, dates and lists, whatever the case', function (string $column, string $search, array $found): void {
    client('Ada', ['balance' => 1250.5, 'born_on' => '1990-04-12', 'languages' => ['Igbo', 'Hausa'], 'settings' => ['city' => 'Jos']]);
    client('Bola', ['balance' => 80, 'born_on' => '2001-12-25', 'languages' => ['Tiv'], 'settings' => ['city' => 'Lagos']]);

    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name'), TextColumn::make($column)->searchable()]));

    expect(column($page->set('duoTables.table.search', $search)))->toBe($found);
})->with([
    'a number' => ['balance', '125', ['Ada']],
    'a date' => ['born_on', '2001-12', ['Bola']],
    'a list' => ['languages', 'IGBO', ['Ada']],
    'inside json' => ['settings.city', 'lAGOS', ['Bola']],
]);

it('sorts, also by a relationship, and goes back to the first order', function () use ($clients): void {
    $page = table($clients);

    expect(shown($page))->toContain("\$set('duoTables.table.sort', 'name')")
        ->and(column(choose($page, 'sort', 'name')))->toBe(['Amaka Eze', 'Bola Ade', 'Chidi Okafor'])
        ->and(shown($page))->toContain('aria-sort="ascending"', "\$set('duoTables.table.sort', '-name')")
        ->and(column(choose($page, 'sort', '-name')))->toBe(['Chidi Okafor', 'Bola Ade', 'Amaka Eze'])
        ->and(shown($page))->toContain('aria-sort="descending"', "\$set('duoTables.table.sort', '')")
        ->and(column(choose($page, 'sort', '-doctor.name')))->toBe(inOrder(['Bola Ade'], ['Chidi Okafor', 'Amaka Eze'], isDescending: true))
        ->and(column(choose($page, 'sort', '')))->toBe(['Chidi Okafor', 'Amaka Eze', 'Bola Ade']);
});

it('only sorts by columns that allow it', function () use ($clients): void {
    $page = table($clients);

    expect(column(choose($page, 'sort', 'phone')))->toBe(['Chidi Okafor', 'Amaka Eze', 'Bola Ade'])
        ->and(column(choose($page, 'sort', 'id desc; drop table clients')))->toBe(['Chidi Okafor', 'Amaka Eze', 'Bola Ade']);
});

it('sorts by a default, by another column and with a closure', function (): void {
    $table = fn (Table $table): Table => $table->query(Client::class)->defaultSort('name', 'desc')->columns([
        TextColumn::make('name')->sortable(),
        TextColumn::make('phone')->sortable('balance'),
        TextColumn::make('email')->sortable(fn ($query, string $direction) => $query->orderBy('doctor_id', $direction === 'asc' ? 'desc' : 'asc')),
    ]);
    $page = table($table);

    expect(column($page))->toBe(['Chidi Okafor', 'Bola Ade', 'Amaka Eze'])
        ->and(shown($page))->toContain('aria-sort="descending"', "\$set('duoTables.table.sort', 'name')")
        ->and(column(choose($page, 'sort', 'phone')))->toBe(['Amaka Eze', 'Bola Ade', 'Chidi Okafor'])
        ->and(column(choose($page, 'sort', 'email')))->toBe(inOrder(['Bola Ade'], ['Chidi Okafor', 'Amaka Eze'], isDescending: true));
});

it('says why it can\'t sort by many', function (): void {
    choose(table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name'), TextColumn::make('programs.name')->sortable()])), 'sort', 'programs.name');
})->throws(Exception::class, 'more than one programs');

// --- Pages

it('shows a page at a time', function () use ($many): void {
    $page = table($many());

    expect(column($page))->toHaveCount(10)
        ->and(shown($page))->toContain('60 clients', "\$set('duoTables.table.page', 2)", 'aria-current="page"', '>6<')
        ->and(column(choose($page, 'page', 6)))->toBe(array_map(fn (int $number): string => "Client {$number}", range(51, 60)))
        ->and(column(choose($page, 'page', 99)))->toHaveCount(10)
        ->and(column(choose($page, 'page', 'x')))->toHaveCount(10);
});

it('goes back to the first page when something else is shown', function () use ($many): void {
    $page = table($many());
    choose($page, 'page', 3);

    expect(column(choose($page, 'search', 'client 1')))->toHaveCount(10)
        ->and($page->get('duoTables.table.page'))->toBe(1);
});

it('has the last page if the records of a page are gone', function () use ($many): void {
    $page = table($many(21));
    choose($page, 'page', 3);
    Client::where('name', 'Client 21')->forceDelete();

    expect(column($page->call('loadDuoTable', 'table')))->toHaveCount(10)->and(column($page)[0])->toBe('Client 11');
});

it('changes how many are on a page, but only to what is offered', function () use ($many): void {
    $page = table(fn (Table $table) => $many(30)($table)->perPage(10, [10, 25, 'all']));

    expect(column(choose($page, 'perPage', '25')))->toHaveCount(25)
        ->and(column(choose($page, 'perPage', 'all')))->toHaveCount(30)
        ->and(column(choose($page, 'perPage', 100000)))->toHaveCount(10);
});

it('can do without counting', function () use ($many): void {
    $page = table($many(25, PageMode::Simple));

    expect(shown($page))->not->toContain('25 clients')
        ->and(column(choose($page, 'page', 3)))->toHaveCount(5)
        ->and(shown($page))->toMatch('/disabled\s+aria-label="Next page"/');
});

it('can go through a very long table with a cursor', function () use ($many): void {
    $page = table($many(25, PageMode::Cursor));
    $next = function () use ($page): string {
        preg_match("/set\('duoTables\.table\.page', '([^']+)'\)\"\s+aria-label=\"Next/", shown($page), $found);

        return $found[1];
    };

    expect(column(choose($page, 'page', $next())))->toHaveCount(10)->and(column($page)[0])->toBe('Client 11')
        ->and(column(choose($page, 'page', $next())))->toHaveCount(5)
        ->and(column(choose($page, 'page', 'made up')))->toHaveCount(10);
});

it('goes through records without a value with a cursor, both ways', function (string $sort): void {
    foreach (['A' => 3, 'B' => null, 'C' => 1, 'D' => null, 'E' => 3, 'F' => null, 'G' => 2] as $name => $balance) {
        client($name, ['balance' => $balance]);
    }

    $describe = fn (PageMode $mode, int $perPage) => fn (Table $table) => $table->query(Client::class)->pages($mode)->perPage($perPage, [$perPage])->columns([TextColumn::make('name')->sortable(), TextColumn::make('balance')->sortable()]);
    $all = column(choose(table($describe(PageMode::None, 99)), 'sort', $sort));
    $page = choose(table($describe(PageMode::Cursor, 2)), 'sort', $sort);
    $turn = function (string $to) use ($page): bool {
        $isThere = preg_match("/set\('duoTables\.table\.page', '([^']+)'\)\"\s+aria-label=\"{$to}/", shown($page), $found) === 1;

        return $isThere && choose($page, 'page', $found[1]) !== null;
    };

    for ($forwards = [column($page)]; $turn('Next');) {
        $forwards[] = column($page);
    }

    for ($backwards = [column($page)]; $turn('Previous');) {
        array_unshift($backwards, column($page));
    }

    expect($all)->toHaveCount(10)->and(array_merge(...$forwards))->toBe($all)->and($backwards)->toBe($forwards);
})->with(['balance', '-balance', 'name', '-name']);

it('starts again if a cursor belongs to another order', function () use ($many): void {
    $cursor = (new Cursor(['clients.balance' => ['x'], 'clients.id' => 1]))->encode();

    expect(column(choose(table($many(25, PageMode::Cursor)), 'page', $cursor))[0])->toBe('Client 01')
        ->and(fn () => choose(table(fn (Table $table) => $table->query(Client::class)->pages(PageMode::Cursor)->columns([TextColumn::make('programs_count')->counts('programs')->sortable()])), 'sort', 'programs_count'))->toThrow('its own columns');
});

it('can show everything at once', function () use ($many): void {
    $page = table($many(25, PageMode::None));

    expect(column($page))->toHaveCount(25)->and(shown($page))->not->toContain('duo-pagination');
});

// --- The address, and coming back

it('reads and writes the address', function () use ($many): void {
    $page = table($many(), ['search' => '"client 1"', 'sort' => '-name']);

    expect(column($page))->toHaveCount(10)->and(column($page)[0])->toBe('Client 19')
        ->and($page->effects['url']['duoTables.table.search'])->toMatchArray(['as' => 'search', 'except' => '', 'use' => 'replace']);
});

it('uses other names in the address for a second table, or none', function () use ($many): void {
    $table = $many();

    expect(column(table(fn (Table $one) => $table($one)->inUrl('list'), ['search' => 'nobody', 'list_page' => '2']))[0] ?? null)->toBe('Client 11')
        ->and(table(fn (Table $one) => $table($one)->inUrl(false), ['search' => 'nobody'])->effects)->not->toHaveKey('url');
});

it('isn\'t bothered by nonsense in the address', function () use ($many): void {
    $page = table($many(), ['search' => ['a' => 'b'], 'sort' => ['x'], 'page' => '-4', 'per_page' => 'many', 'find' => 'text', 'filters' => 'text', 'group' => 'nothing']);

    expect(column($page))->toHaveCount(10);
});

it('remembers what someone chose', function () use ($many): void {
    $table = $many();
    $remembers = fn (Table $one): Table => $table($one)->inSession();
    choose(table($remembers), 'search', 'client 07');

    expect(column(table($remembers)))->toBe(['Client 07']);
});

// --- Records from elsewhere

it('shows records that don\'t come from a database', function (): void {
    $page = table(fn (Table $table) => $table->records([
        ['id' => 'ng', 'name' => 'Nigeria', 'people' => 230],
        ['id' => 'gh', 'name' => 'Ghana', 'people' => 34],
        ['id' => 'ke', 'name' => 'Kenya', 'people' => 55],
    ])->label('country', 'countries')->perPage(2)->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('people')->number()->sortable()]));

    expect(column($page))->toBe(['Nigeria', 'Ghana'])
        ->and(shown($page))->toContain('3 countries')
        ->and(column(choose($page, 'sort', '-people')))->toBe(['Nigeria', 'Kenya'])
        ->and(column(choose($page, 'page', 2)))->toBe(['Ghana'])
        ->and(column(choose($page, 'search', 'ken')))->toBe(['Kenya']);
});

// --- Its place on the page

it('only sends the records when someone searches, and the whole table for a filter', function () use ($clients): void {
    $page = table($clients);
    choose($page, 'search', 'eze');
    $parts = $page->effects['islandFragments'];

    expect($parts)->toHaveCount(1)
        ->and($parts[0])->toContain('table-table-body', 'Amaka Eze')->not->toContain('duo-records-tools', 'Chidi')
        ->and($page->effects)->not->toHaveKey('html');
});

it('says what to do if there is nothing yet', function (): void {
    Client::query()->forceDelete();
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name')->sortable()])->emptyState('No clients here', 'Add the first one.'));

    expect(shown($page))->toContain('No clients here', 'Add the first one.')->not->toContain('<table');
});

it('can get the records after the page', function () use ($clients): void {
    $page = null;
    $count = queries(function () use (&$page, $clients): void {
        $page = table(fn (Table $table) => $clients($table)->deferred());
    });

    expect($count)->toBe(0)
        ->and(shown($page))->toContain('wire:init="loadDuoTable(\'table\')"', 'duo-skeleton', 'aria-busy="true"')->not->toContain('Chidi')
        ->and(column($page->call('loadDuoTable', 'table')))->toHaveCount(3)
        ->and(shown($page))->not->toContain('wire:init');
});

it('can look for new records', function () use ($clients): void {
    expect(shown(table(fn (Table $table) => $clients($table)->poll('5s'))))->toContain('wire:poll.5s="loadDuoTable(\'table\')"');
});

it('doesn\'t let the browser reach what is only for PHP', function (string $method) use ($clients): void {
    table($clients)->call($method, 'table');
})->with(['getTable', 'table', 'callWithTables', 'getDuoTables', 'getTables'])->throws(MethodNotFoundException::class);
