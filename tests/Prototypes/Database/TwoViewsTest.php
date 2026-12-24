<?php

declare(strict_types=1);

use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Demo\DefaultClients;
use Duo\Prototypes\Tables\Column;
use Duo\Prototypes\Tables\HasTable;
use Duo\Prototypes\Tables\Table;
use Duo\Prototypes\Tables\TableState;
use Duo\Prototypes\Testing\WireClient;
use Livewire\Component;

// Prototype 0.9: one table, drawn by Duo and by hand, from the same view model.

const SCREENS = ['default' => '/', 'by hand' => '/by-hand'];

it('shows the same records in the same order on both screens', function (array $updates, array $calls, int $expected) {
    $results = array_map(function (string $uri) use ($updates, $calls) {
        $client = (new WireClient)->open($uri);
        $first = [$client->rows(), $client->actions()];

        if ($updates !== [] || $calls !== []) {
            $client->send($updates, $calls, 'table');
        }

        return [$first, $client->rows(), array_values(array_filter($client->actions(), fn ($action) => ! str_starts_with($action, 'create')))];
    }, SCREENS);

    expect($results['default'][1])->toHaveCount($expected)
        ->and($results['by hand'])->toBe($results['default']);
})->with([
    'as opened' => [[], [], 50],
    'searched' => [['search' => 'Okoro'], [], 10],
    'searched by doctor' => [['search' => 'mensah'], [], 15],
    'filtered' => [['filters.status' => 'pending'], [], 40],
    'searched and filtered' => [['search' => 'bakare', 'filters.status' => 'active'], [], 3],
    'sorted' => [[], [['sortBy', ['city']]], 50],
    'sorted by relation' => [[], [['sortBy', ['doctor.name']]], 50],
    'last page' => [[], [['goToPage', [3]]], 20],
    'page that does not exist' => [[], [['goToPage', [99]]], 20],
]);

it('offers the same actions per record on both screens, following the policies', function (string $role, int $edits, int $deletes) {
    foreach (SCREENS as $uri) {
        $actions = collect((new WireClient)->open("{$uri}?as={$role}")->actions())->countBy(fn ($action) => str($action)->before(':')->toString());

        expect($actions->get('edit', 0))->toBe($edits)->and($actions->get('delete', 0))->toBe($deletes)
            ->and($actions->get('create', 0))->toBe($edits > 0 ? 1 : 0);
    }
})->with([
    'admin' => ['admin', 50, 34],
    'staff' => ['staff', 50, 0],
    'viewer' => ['viewer', 0, 0],
]);

it('refuses an action that was not offered, whatever the screen', function (string $uri, string $role, string $action, int $record, int $status) {
    $before = Client::query()->count();
    $client = (new WireClient)->open("{$uri}?as={$role}")->send(calls: [['openDialog', [$action, (string) $record]]], island: 'dialogs');

    expect($client->status)->toBe($status)->and(Client::query()->count())->toBe($before);
})->with(SCREENS)->with([
    'viewer edits' => ['viewer', 'edit', 1, 403],
    'staff deletes' => ['staff', 'delete', 1, 403],
    'admin deletes an active client' => ['admin', 'delete', 3, 403],
    'another clinic\'s client' => ['admin', 'edit', 121, 404],
    'an action that does not exist' => ['admin', 'explode', 1, 404],
]);

it('never sends what a user may not see', function (string $uri) {
    $admin = (new WireClient)->open($uri);
    $staff = (new WireClient)->open("{$uri}?as=staff");

    expect($admin->html)->toContain('₦')
        ->and($staff->html)->not->toContain('₦')->not->toContain('Owes')
        ->and($admin->html)->not->toContain('Hidden');
})->with(SCREENS);

it('gives hidden columns to nobody through search or sort', function () {
    $table = fn (bool $visible) => Table::make('Clients', fn () => Client::query())->columns([
        Column::make('name'),
        Column::make('email')->searchable()->sortable()->visibleWhen(fn () => $visible),
        Column::make('phone')->searchable(),
    ]);

    expect($table(true)->view(new TableState(search: 'client7@'))->total)->toBe(1)
        ->and($table(false)->view(new TableState(search: 'client7@'))->total)->toBe(0)
        ->and($table(false)->canSortBy('email'))->toBeFalse()
        ->and($table(false)->view(new TableState)->rows[0]->cell('email')->toHtml())->toBe('')
        ->and($table(false)->view(new TableState)->rows[0]->record)->toBeNull();
});

it('says so when a hand-written view asks for a column that does not exist', function () {
    Table::make('Clients', fn () => Client::query())->columns([Column::make('name')])->view(new TableState)->rows[0]->cell('nmae');
})->throws(LogicException::class, 'nmae');

it('escapes values and treats search wildcards as plain text', function () {
    Client::query()->whereKey(1)->update(['name' => '<script>alert(1)</script> 100%_sure']);

    foreach (SCREENS as $uri) {
        expect((new WireClient)->open($uri)->html)->not->toContain('<script>alert(1)')->toContain('&lt;script&gt;alert(1)');
        expect((new WireClient)->open($uri)->send(['search' => '100%_s'], island: 'table')->rows())->toBe(['1']);
        expect((new WireClient)->open($uri)->send(['search' => '%'], island: 'table')->rows())->toBe(['1']);
    }
});

it('ignores filters and sorts the developer did not offer', function () {
    $client = (new WireClient)->open('/')->send(['filters' => ['clinic_id' => '2', 'status' => 'nonsense']], [['sortBy', ['clinic_id']]], 'table');

    expect($client->status)->toBe(200)->and($client->rows())->toHaveCount(50)->and($client->get('sort'))->toBe('');
});

it('does not let the browser call the engine', function (string $method) {
    expect((new WireClient)->open('/')->send(calls: [[$method, []]])->status)->not->toBe(200);
})->with(['table', 'tableView', 'getTable', 'dialogViews', 'dialogsFinished', 'findDialogRecord']);

it('works in any Livewire component, without a panel', function () {
    expect(class_uses_recursive(DefaultClients::class))->toHaveKey(HasTable::class)
        ->and(get_parent_class(DefaultClients::class))->toBe(Component::class);
});
