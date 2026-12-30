<?php

declare(strict_types=1);

use Duo\Forms\Components\TextInput;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\DateFilter;
use Duo\Tables\Filters\Filter;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Filters\YesNoFilter;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\Tag;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->ada = doctor('Ada Obi', 'Eyes');
    $this->tunde = doctor('Tunde Bello', 'Heart');
    client('Chidi', ['doctor_id' => $this->tunde->id, 'kind' => 'company', 'born_on' => '1980-05-01', 'phone' => '0803']);
    client('Amaka', ['doctor_id' => $this->ada->id, 'is_active' => false, 'born_on' => '1990-05-31']);
    client('Bola', ['born_on' => '1990-06-01', 'balance' => 50]);
    client('Dayo', ['deleted_at' => now()]);
});

/** @param  list<Filter>  $filters */
$with = fn (array $filters): Closure => fn (Table $table): Table => $table->query(Client::class)->columns([TextColumn::make('name')->searchable()])->filters($filters);

it('filters by one value, by several and by what an enum offers', function () use ($with): void {
    $page = table($with([
        SelectFilter::make('kind')->options(ClientKind::class),
        SelectFilter::make('doctor')->relationship(),
        SelectFilter::make('field')->column('doctor.field')->options(['Eyes' => 'Eyes', 'Heart' => 'Heart'])->multiple(),
    ]));

    expect(column(choose($page, 'filters.kind', 'company')))->toBe(['Chidi'])
        ->and(shown($page))->toContain('Kind: ', "clearDuoFilters('table', 'kind')")
        ->and(column(choose(choose($page, 'filters.kind', ''), 'filters.doctor', (string) $this->ada->id)))->toBe(['Amaka'])
        ->and(shown($page))->toContain('Doctor: Ada Obi')
        ->and(column(choose(choose($page, 'filters.doctor', ''), 'filters.field', ['Eyes', 'Heart'])))->toBe(['Chidi', 'Amaka'])
        ->and(shown($page))->toContain('Field: Eyes, Heart');
});

it('sends the whole table when a filter changes, because its chips are outside of the records', function () use ($with): void {
    $page = table($with([YesNoFilter::make('is_active')]));
    choose($page, 'filters.is_active', '1');

    expect($page->effects['islandFragments'])->toHaveCount(1)->and($page->effects['islandFragments'][0])->toContain('duo-records-chips', 'duo-records-tools');
});

it('filters by yes and no, and by whether something is filled in', function () use ($with): void {
    $page = table($with([
        YesNoFilter::make('is_active')->label('Active'),
        YesNoFilter::make('phone')->filled()->labels('With a phone', 'Without a phone'),
        YesNoFilter::make('rich')->queries(fn ($query) => $query->where('balance', '>', 10), fn ($query) => $query->whereNull('balance')),
    ]));

    expect(column(choose($page, 'filters.is_active', '0')))->toBe(['Amaka'])
        ->and(shown($page))->toContain('Active: No')
        ->and(column(choose(choose($page, 'filters.is_active', ''), 'filters.phone', '1')))->toBe(['Chidi'])
        ->and(column(choose($page, 'filters.phone', '0')))->toBe(['Amaka', 'Bola'])
        ->and(column(choose($page, 'filters.rich', '1')))->toBe(['Bola']);
});

it('filters by dates, with the last day too', function () use ($with): void {
    $page = table($with([DateFilter::make('born_on')->label('Born')]));

    expect(column(choose($page, 'filters.born_on.from', '1990-01-01')))->toBe(['Amaka', 'Bola'])
        ->and(shown($page))->toContain('Born: from 1 Jan 1990')
        ->and(column(choose($page, 'filters.born_on.until', '1990-05-31')))->toBe(['Amaka'])
        ->and(shown($page))->toContain('Born: 1 Jan 1990 – 31 May 1990')
        ->and(column($page->call('clearDuoFilters', 'table', 'born_on')))->toHaveCount(3);
});

it('shows deleted records, or only those', function () use ($with): void {
    $page = table($with([TrashedFilter::make()]));

    expect(column($page))->toHaveCount(3)
        ->and(column(choose($page, 'filters.deleted', 'with')))->toHaveCount(4)
        ->and(column(choose($page, 'filters.deleted', 'only')))->toBe(['Dayo'])
        ->and(shown($page))->toContain('Only deleted');
});

it('has filters of its own, with a query and fields', function () use ($with): void {
    $page = table($with([
        Filter::make('rich')->label('Owes money')->query(fn ($query) => $query->where('balance', '>', 10)),
        Filter::make('letters')->schema([TextInput::make('start'), TextInput::make('end')])
            ->query(fn ($query, array $data) => $query->when($data['start'] ?? null, fn ($query, string $start) => $query->where('name', 'like', "{$start}%"))->when($data['end'] ?? null, fn ($query, string $end) => $query->where('name', 'like', "%{$end}")))
            ->indicator(fn (array $data): ?string => ($data['start'] ?? '') === '' ? null : "Starts with {$data['start']}"),
    ]));

    expect(column(choose($page, 'filters.rich', true)))->toBe(['Bola'])
        ->and(shown($page))->toContain('Owes money')
        ->and(column(choose(choose($page, 'filters.rich', false), 'filters.letters.start', 'A')))->toBe(['Amaka'])
        ->and(shown($page))->toContain('Starts with A');
});

it('leaves out what a field of a filter does not accept', function () use ($with): void {
    $filled = [];
    $page = table($with([
        Filter::make('amount')->schema([TextInput::make('from')->numeric(), TextInput::make('to')->numeric()])
            ->query(function ($query, array $data) use (&$filled) {
                $filled = $data;
                $query->when($data['from'] ?? null, fn ($query, $from) => $query->where('balance', '>=', $from))->when($data['to'] ?? null, fn ($query, $to) => $query->where('balance', '<=', $to));
            }),
    ]));

    // PostgreSQL would stop at each of these.
    foreach ([['1'], '-', '2026-01-01', 'abc'] as $wrong) {
        expect(column(choose($page, 'filters.amount.from', $wrong)))->toHaveCount(3)->and($filled)->toBe([]);
    }

    expect(column(choose($page, 'filters.amount.to', '10')))->not->toContain('Bola')
        ->and($filled)->toBe(['from' => null, 'to' => 10])
        // It stays in the field, for someone who is still typing.
        ->and($page->get('duoTables.table.filters.amount.from'))->toBe('abc');
});

it('keeps an "or" in one filter apart from the others', function () use ($with): void {
    $page = table($with([
        Filter::make('either')->query(fn ($query) => $query->where('name', 'Chidi')->orWhere('name', 'Bola')),
        YesNoFilter::make('phone')->filled(),
    ]));
    choose($page, 'filters.either', true);

    expect(column(choose($page, 'filters.phone', '1')))->toBe(['Chidi'])
        ->and(column(choose($page, 'search', 'bola')))->toBe([]);
});

it('starts with a filter on, and lets someone take it off', function () use ($with): void {
    $table = $with([YesNoFilter::make('is_active')->default(true)]);
    $page = table($table);

    expect(column($page))->toBe(['Chidi', 'Bola'])
        ->and(column($page->call('clearDuoFilters', 'table', 'is_active')))->toHaveCount(3)
        ->and($page->effects['url'] ?? [])->toBe([])
        // As the address says after that.
        ->and(column(table($table, ['filters' => ['is_active' => '']])))->toHaveCount(3);
});

it('clears everything at once', function () use ($with): void {
    $page = table($with([YesNoFilter::make('is_active'), SelectFilter::make('kind')->options(ClientKind::class)]));
    choose($page, 'filters.is_active', '1');
    choose($page, 'filters.kind', 'company');
    choose($page, 'search', 'nobody');

    expect(column($page))->toBe([])
        ->and(column($page->call('clearDuoFilters', 'table')))->toHaveCount(3)
        ->and($page->get('duoTables.table.search'))->toBe('')
        ->and(shown($page))->not->toContain('duo-records-chips');
});

it('waits for the button if you want that', function () use ($with): void {
    $page = table(fn (Table $table) => $with([YesNoFilter::make('is_active')])($table)->filtersOnButton());
    choose($page, 'drafts.is_active', '0');

    expect($page->effects['islandFragments'] ?? [])->toBe([])
        ->and($page->effects)->not->toHaveKey('html')
        ->and(column($page->call('applyDuoFilters', 'table')))->toBe(['Amaka'])
        ->and(shown($page))->toContain('Show results');
});

it('reads filters from the address, and isn\'t bothered by nonsense', function () use ($with): void {
    $table = $with([SelectFilter::make('kind')->options(ClientKind::class), DateFilter::make('born_on')]);

    expect(column(table($table, ['filters' => ['kind' => 'company']])))->toBe(['Chidi'])
        ->and(column(table($table, ['filters' => ['kind' => ['robot'], 'other' => 'x', 'born_on' => 'soon']])))->toHaveCount(3)
        ->and(column(table($table, ['filters' => ['born_on' => ['from' => 'soon', 'until' => ['x']]]])))->toHaveCount(3)
        ->and(shown(table($table, ['filters' => ['kind' => 'robot']])))->toContain('Nothing found', 'Kind: robot');
});

it('doesn\'t send a filter that someone may not see, and doesn\'t use it either', function () use ($with): void {
    $page = table($with([YesNoFilter::make('is_active'), Filter::make('secret')->hidden()->query(fn ($query) => $query->where('name', 'Bola'))]), ['filters' => ['secret' => 'true']]);

    expect(column($page))->toHaveCount(3)
        ->and($page->html())->not->toContain('secret')
        ->and(column(choose($page, 'filters.secret', true)))->toHaveCount(3);
});

it('filters records that don\'t come from a database', function (): void {
    $page = table(fn (Table $table) => $table->records([
        ['id' => 1, 'name' => 'Nigeria', 'west' => true, 'since' => '1960-10-01'],
        ['id' => 2, 'name' => 'Kenya', 'west' => false, 'since' => '1963-12-12'],
    ])->columns([TextColumn::make('name')])->filters([
        YesNoFilter::make('west'),
        DateFilter::make('since'),
        Filter::make('short')->matches(fn ($record): bool => strlen($record->name) < 6),
    ]));

    expect(column(choose($page, 'filters.west', '1')))->toBe(['Nigeria'])
        ->and(column(choose(choose($page, 'filters.west', ''), 'filters.since.from', '1963-01-01')))->toBe(['Kenya'])
        ->and(column(choose(choose($page, 'filters.since.from', ''), 'filters.short', true)))->toBe(['Kenya']);
});

it('puts filters in a sheet, in a menu or above the table', function () use ($with): void {
    $filters = [YesNoFilter::make('is_active')];

    expect(html(table($with($filters))))->toContain('<dialog')->not->toContain('is-anchored')
        ->and(html(table(fn (Table $table) => $with($filters)($table)->filtersIn('menu'))))->toContain('is-anchored')
        ->and(html(table(fn (Table $table) => $with($filters)($table)->filtersIn('above', 3))))->toContain('duo-records-above')->not->toContain('<dialog');
});

it('filters by a relationship to many', function () use ($with): void {
    $tag = tap((new Tag)->forceFill(['name' => 'New']))->save();
    Client::firstWhere('name', 'Bola')->tags()->attach($tag);

    expect(column(choose(table($with([SelectFilter::make('tags')->relationship()->multiple()])), 'filters.tags', [(string) $tag->id])))->toBe(['Bola']);
});
