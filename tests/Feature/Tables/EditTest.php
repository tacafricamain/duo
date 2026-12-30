<?php

declare(strict_types=1);

use Duo\Tables\Columns\CheckboxColumn;
use Duo\Tables\Columns\SelectColumn;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Columns\TextInputColumn;
use Duo\Tables\Columns\ToggleColumn;
use Duo\Tables\Contracts\ColumnChoices;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\Program;
use Workbench\App\Models\Tag;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['Chidi', 'Amaka', 'Bola', 'Dayo'] as $at => $name) {
        client($name, ['balance' => $at * 10]);
        (new Program)->forceFill(['name' => "Program {$name}", 'sort' => $at + 1])->save();
    }
});

$table = fn (Table $table): Table => $table->query(Client::class)->columns([
    TextColumn::make('name'),
    TextInputColumn::make('phone')->maxLength(5)->required(),
    SelectColumn::make('kind')->options(ClientKind::class),
    ToggleColumn::make('is_active')->label('Active'),
    CheckboxColumn::make('wants_mail'),
]);

/** Changes a cell of the first, second … record as the browser does, and returns what is wrong with it. */
function save(Testable $page, int $place, string $column, mixed $value, string $table = 'table'): ?string
{
    return $page->call('saveDuoCell', $table, keyOf($place), $column, $value)->effects['returns'][0] ?? null;
}

// --- Cells that can be changed

it('changes a cell at once', function () use ($table): void {
    $page = table($table);

    expect(html($page))->toContain('data-duo-cell="phone"', 'aria-label="Phone of Chidi"')
        ->and(save($page, 1, 'phone', '0803'))->toBeNull()
        ->and(save($page, 1, 'kind', 'company'))->toBeNull()
        ->and(save($page, 1, 'is_active', false))->toBeNull()
        ->and(save($page, 1, 'wants_mail', true))->toBeNull()
        ->and(Client::orderBy('id')->first()->only(['phone', 'is_active', 'wants_mail']))->toBe(['phone' => '0803', 'is_active' => false, 'wants_mail' => true])
        ->and(Client::orderBy('id')->first()->kind)->toBe(ClientKind::Company)
        // The rest of the list may depend on it.
        ->and(rows($page))->toHaveCount(4);
});

it('checks what someone fills in', function () use ($table): void {
    $page = table($table);

    expect(save($page, 1, 'phone', '123456'))->toContain('5')
        ->and(save($page, 1, 'phone', ''))->toContain('required')
        ->and(save($page, 1, 'phone', ['x']))->not->toBeNull()
        ->and(save($page, 1, 'kind', 'robot'))->not->toBeNull()
        ->and(Client::orderBy('id')->first()->phone)->toBeNull()
        ->and($page->effects['islandFragments'] ?? [])->toBe([])
        ->and($page->effects)->not->toHaveKey('html');
});

it('only changes what is a column that can be changed, of a record in the table', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->modifyQuery(fn ($query) => $query->where('name', '!=', 'Dayo')));

    expect(save($page, 1, 'name', 'x'))->not->toBeNull()
        ->and(save($page, 1, 'balance', 5))->not->toBeNull()
        ->and(save($page, 4, 'phone', '1'))->not->toBeNull()
        ->and(save($page, 99, 'phone', '1'))->not->toBeNull()
        ->and(save($page, 1, 'phone', '1', 'other'))->not->toBeNull()
        ->and(Client::where('name', 'Dayo')->value('phone'))->toBeNull();
});

it('asks the policy, and shows only the value if the answer is no', function () use ($table): void {
    Gate::before(fn (?User $user, string $ability, array $arguments): ?bool => $ability === 'update' && $arguments[0]->name === 'Chidi' ? false : null);
    $page = table($table);

    expect(substr_count(html($page), 'data-duo-cell="phone"'))->toBe(3)
        ->and(save($page, 1, 'phone', '1'))->not->toBeNull()
        ->and(Client::orderBy('id')->first()->phone)->toBeNull();
});

it('can\'t be changed when the table is read only', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->readOnly());

    expect(html($page))->not->toContain('data-duo-cell')->and(save($page, 1, 'phone', '1'))->not->toBeNull();
});

it('saves in your own way, with something before and after', function (): void {
    $done = [];
    $page = table(function (Table $table) use (&$done): Table {
        return $table->query(Client::class)->columns([
            TextColumn::make('name'),
            TextInputColumn::make('phone')
                ->beforeSave(function (string $state) use (&$done): void {
                    $done[] = "before {$state}";
                })
                ->saveUsing(fn (Client $record, string $state) => $record->forceFill(['phone' => "+{$state}"])->save())
                ->afterSave(function (Client $record) use (&$done): void {
                    $done[] = "after {$record->phone}";
                }),
        ]);
    });
    save($page, 1, 'phone', '1');

    expect($done)->toBe(['before 1', 'after +1'])->and(Client::orderBy('id')->first()->phone)->toBe('+1');
});

it('says which column wants to know, if there is no policy', function (): void {
    Tag::query()->create(['name' => 'New']);
    table(fn (Table $table) => $table->query(Tag::class)->columns([TextInputColumn::make('name')]));
})->throws(Exception::class, "TextInputColumn::make('name') asks who may \"update\"");

// --- Moving records

$programs = fn (Table $table): Table => $table->query(Program::class)->columns([TextColumn::make('name')->sortable()])->reorderable(authorize: true)->perPage(2, [2]);

it('moves a record to another place', function () use ($programs): void {
    $page = table($programs);
    expect(html($page))->not->toContain('wire:sort');
    choose($page, 'reorders', 1);

    // With more on the page than before, because a record can only be moved among those.
    expect(column($page))->toHaveCount(4)->and(html($page))->toContain('wire:sort="moveDuoRecord" wire:sort:group-id="table"', 'wire:sort:item="'.keyOf(1, Program::class).'"')
        ->and(column($page->call('moveDuoRecord', keyOf(4, Program::class), 1, 'table')))->toBe(['Program Chidi', 'Program Dayo', 'Program Amaka', 'Program Bola'])
        ->and(Program::orderBy('sort')->pluck('sort')->all())->toBe([1, 2, 3, 4])
        ->and(column($page->call('moveDuoRecord', keyOf(1, Program::class), 99, 'table')))->toBe(['Program Dayo', 'Program Amaka', 'Program Bola', 'Program Chidi']);
});

it('gives records a number if they have none yet', function () use ($programs): void {
    Program::query()->update(['sort' => 0]);
    $page = choose(table($programs), 'reorders', 1);

    expect(column($page->call('moveDuoRecord', keyOf(3, Program::class), 0, 'table')))->toBe(['Program Bola', 'Program Chidi', 'Program Amaka', 'Program Dayo'])
        ->and(Program::orderBy('sort')->pluck('sort')->all())->toBe([1, 2, 3, 4]);
});

it('keeps the order in the table between two records', function (): void {
    $client = Client::orderBy('id')->first();
    $client->programs()->attach(Program::orderBy('id')->limit(3)->pluck('id'));
    $page = table(fn (Table $table) => $table->query(fn () => $client->programs())->columns([TextColumn::make('name')])->reorderable('place', authorize: true));
    choose($page, 'reorders', 1);

    expect(column($page->call('moveDuoRecord', keyOf(3, Program::class), 0, 'table')))->toBe(['Program Bola', 'Program Chidi', 'Program Amaka'])
        ->and(Program::orderBy('sort')->pluck('sort')->all())->toBe([1, 2, 3, 4]);
});

it('doesn\'t move anything for someone who may not, or when nobody asked for it', function () use ($programs): void {
    $page = table(fn (Table $table) => $programs($table)->reorderable(authorize: false));
    choose($page, 'reorders', 1);
    $page->call('moveDuoRecord', keyOf(4, Program::class), 0, 'table');
    expect(html($page))->not->toContain('wire:sort')->and(Program::orderBy('sort')->first()->name)->toBe('Program Chidi');

    table(fn (Table $table) => $table->query(Program::class)->columns([TextColumn::make('name')]))->call('moveDuoRecord', keyOf(4, Program::class), 0, 'table');
    expect(Program::orderBy('sort')->first()->name)->toBe('Program Chidi');
});

// --- Columns people choose

it('hides columns, and remembers that', function (): void {
    $table = fn (Table $table): Table => $table->query(Client::class)->columns([
        TextColumn::make('name'), TextColumn::make('phone')->toggleable(), TextColumn::make('email')->toggleable(hidden: true),
    ]);
    $page = table($table);

    expect(rows($page)[0]['cells'])->toHaveCount(2)->and(html($page))->toContain('duo-column-choices');
    choose($page, 'shown', ['email']);
    expect(html($page))->toContain('>Email')->and(app(ColumnChoices::class)->get(TablePage::class.':table')['shown'] ?? null)->toBe(['email'])
        ->and(rows(table($table))[0]['cells'])->toHaveCount(2);
});

it('moves columns', function (): void {
    $table = fn (Table $table): Table => $table->query(Client::class)->movableColumns()->columns([TextColumn::make('id'), TextColumn::make('name')->primary(), TextColumn::make('phone')]);
    $page = table($table);
    $page->call('moveDuoColumn', 'name', 0, 'table');

    expect(rows($page)[0]['cells'])->toBe(['Chidi', keyOf(1), '–'])->and(rows(table($table))[0]['cells'])->toBe(['Chidi', keyOf(1), '–']);
});

it('doesn\'t show or fetch a column that someone may not see', function (): void {
    $page = table(fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name'), TextColumn::make('balance')->searchable()->sortable()->hidden()]));

    expect($page->html())->not->toContain('Balance', 'balance')
        ->and(column(choose($page, 'sort', '-balance')))->toBe(['Chidi', 'Amaka', 'Bola', 'Dayo'])
        ->and(column(choose($page, 'search', '30')))->toHaveCount(4);
});
