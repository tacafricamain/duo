<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\RestoreAction;
use Duo\Forms\Components\TextInput;
use Duo\Tables\Actions\BulkAction;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Actions\ForceDeleteBulkAction;
use Duo\Tables\Actions\RestoreBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\Models\Client;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['Chidi', 'Amaka', 'Bola', 'Dayo'] as $name) {
        client($name);
    }
});

$table = fn (Table $table): Table => $table->query(Client::class)->columns([TextColumn::make('name')->searchable()]);

/** Selects the first, third and so on, and presses a button for all of them, as the browser does: both in one request. */
function pressFor(Testable $page, string $name, array|string $places, array $except = []): Testable
{
    preg_match('/<button[^>]*wire:key="action-'.$name.'"[^>]*>/', $page->html(), $button) || throw new LogicException("There is no button \"{$name}\".");
    preg_match('/callDuoAction\(([^"]*)\)"/', $button[0], $found);
    $selected = $places === 'all' ? ['all' => true, 'keys' => array_map(keyOf(...), $except)] : ['all' => false, 'keys' => array_map(keyOf(...), $places)];

    return $page->update(
        calls: [['method' => 'callDuoAction', 'params' => array_map(fn (string $value): string => trim($value, "' "), explode(',', html_entity_decode($found[1], ENT_QUOTES))), 'path' => '']],
        updates: ['duoTables.table.selected' => $selected],
    );
}

// --- One record

it('has buttons in every row, that know their record', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->rowActions([
        Action::make('shout')->action(fn (Client $record) => $record->forceFill(['name' => strtoupper($record->name)])->save())->successMessage('Loud'),
    ]));

    expect(buttons($page, 'shout'))->toHaveCount(4)
        ->and(said(press($page, 'shout', 1)))->toBe(['Loud'])
        ->and(Client::orderBy('id')->pluck('name')->all())->toBe(['Chidi', 'AMAKA', 'Bola', 'Dayo'])
        ->and(column($page)[1])->toBe('AMAKA')
        ->and(rows($page))->toHaveCount(4);
});

it('edits and deletes a record in a dialog', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->rowActions([
        EditAction::make()->schema([TextInput::make('name')->required()]),
        DeleteAction::make(),
    ]));
    press($page, 'edit', 0);
    expect(html($page))->toContain('Edit client');
    submit($page->set('duoDialogs.0.name', 'Chidi O.'));

    expect(Client::orderBy('id')->first()->name)->toBe('Chidi O.')
        ->and(column($page)[0])->toBe('Chidi O.');

    press($page, 'delete', 3);
    submit($page);

    expect(column($page))->toBe(['Chidi O.', 'Amaka', 'Bola'])->and(Client::count())->toBe(3);
});

it('opens a dialog without asking for the whole list again', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->rowActions([DeleteAction::make()]));
    $asked = [];
    Client::resolveConnection()->listen(function ($query) use (&$asked): void {
        $asked[] = $query->sql;
    });
    press($page, 'delete', 2);

    expect($asked)->toHaveCount(1)->and($asked[0])->toContain('limit 1')
        ->and(strlen(html($page)))->toBeLessThan(15_000);
});

it('puts three or more in a menu', function () use ($table): void {
    $actions = [EditAction::make()->schema([]), RestoreAction::make(), DeleteAction::make()];

    expect(shown(table(fn (Table $one) => $table($one)->rowActions($actions))))->toContain('Actions for Chidi', 'role="menu"')
        ->and(html(table(fn (Table $one) => $table($one)->rowActions($actions, inline: true))))->not->toContain('role="menu"');
});

it('doesn\'t send a button that someone may not use, and doesn\'t do it either', function () use ($table): void {
    Gate::before(fn (?User $user, string $ability, array $arguments): ?bool => $ability === 'delete' && ($arguments[0] ?? null) instanceof Client && $arguments[0]->name === 'Bola' ? false : null);
    $page = table(fn (Table $one) => $table($one)->rowActions([DeleteAction::make()->requiresConfirmation(false)]));
    $buttons = buttons($page, 'delete');

    expect($buttons)->toHaveCount(3)->and(array_filter($buttons, fn (string $button): bool => str_contains($button, "'".keyOf(3)."'")))->toBe([]);

    // Someone else took the permission away after the page was drawn.
    Gate::before(fn (?User $user, string $ability): ?bool => $ability === 'delete' ? false : null);
    press($page, 'delete');

    expect(Client::count())->toBe(4);
});

it('makes the whole row a link or a button', function () use ($table): void {
    expect(shown(table(fn (Table $one) => $table($one)->rowUrl(fn (Client $record): string => "/clients/{$record->id}"))))->toContain('<a class="duo-row-link" href="/clients/'.keyOf(1).'">Chidi</a>')
        ->and(shown(table(fn (Table $one) => $table($one)->rowActions([EditAction::make()->schema([])])->rowAction('edit'))))->toContain('<button type="button" class="duo-row-link" wire:click="callDuoAction(');
});

it('has buttons above the table, and when there is nothing yet', function () use ($table): void {
    $make = fn (): Action => Action::make('add')->action(fn () => client('Efe'));
    $page = table(fn (Table $one) => $table($one)->topActions([$make()])->emptyState(actions: [Action::make('first')->action(fn () => client('First'))]));

    expect(column(press($page, 'add')))->toContain('Efe')->and(buttons($page, 'first'))->toBe([]);
    Client::query()->forceDelete();
    $page->call('loadDuoTable', 'table');

    expect(column(press($page, 'first')))->toBe(['First']);
});

it('finds actions again after someone searched for something else', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->rowActions([DeleteAction::make()]));
    press($page, 'delete', 0);
    choose($page, 'search', 'nobody');
    submit($page);

    expect(Client::where('name', 'Chidi')->exists())->toBeFalse();
});

it('restores and deletes for good', function () use ($table): void {
    Client::orderBy('id')->first()->delete();
    $page = table(fn (Table $one) => $table($one)->filters([TrashedFilter::make()])->rowActions([RestoreAction::make(), ForceDeleteAction::make()]));

    expect(buttons($page, 'restore'))->toBe([]);
    choose($page, 'filters.deleted', 'only');
    // A visitor may not delete for good.
    expect(buttons($page, 'forceDelete'))->toBe([]);
    press($page, 'restore');

    expect(Client::count())->toBe(4)->and(column($page))->toBe([]);
});

// --- Many records

it('does something with everything that is selected', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->bulkActions([
        BulkAction::make('shout')->each(fn (Client $record) => $record->forceFill(['name' => strtoupper($record->name)])->save()),
        BulkAction::make('count')->action(fn (Collection $records, $livewire) => $livewire->title = $records->pluck('name')->join(' ')),
    ]));

    expect(html($page))->toContain('data-duo-pick value="'.keyOf(1).'"', 'data-duo-selection')
        ->and(said(pressFor($page, 'shout', [1, 3])))->toBe(['Done for 2 clients'])
        ->and(Client::orderBy('id')->pluck('name')->all())->toBe(['CHIDI', 'Amaka', 'BOLA', 'Dayo'])
        ->and(collect($page->effects['dispatches'])->firstWhere('name', 'duo-table-done')['params'])->toBe(['table' => 'table'])
        ->and(pressFor($page, 'count', [2, 4])->get('title'))->toBe('Amaka Dayo')
        // Which records are selected isn't kept.
        ->and($page->get('duoTables.table'))->not->toHaveKey('selected');
});

it('selects everything that matches, without some', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->perPage(1, [1])->bulkActions([BulkAction::make('shout')->each(fn (Client $record) => $record->forceFill(['name' => strtoupper($record->name)])->save())]));
    choose($page, 'search', 'a');

    expect(said(pressFor($page, 'shout', 'all', [3])))->toBe(['Done for 2 clients'])
        ->and(Client::orderBy('id')->pluck('name')->all())->toBe(['Chidi', 'AMAKA', 'Bola', 'DAYO']);
});

it('deletes many after asking, and can undo that', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->bulkActions([DeleteBulkAction::make()]));
    pressFor($page, 'deleteBulk', [1, 2, 4]);

    expect(shown($page))->toContain('Delete 3 clients?')->and(Client::count())->toBe(4);
    submit($page);

    expect(said($page))->toBe(['3 clients deleted'])->and(column($page))->toBe(['Bola']);

    $page->call('undoDuoDelete', collect($page->effects['dispatches'])->firstWhere('name', 'duo-snackbar')['params']['action'][0]['undo']);

    expect(Client::count())->toBe(4);
});

it('keeps what was selected when the dialog was opened', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->bulkActions([DeleteBulkAction::make()]));
    choose($page, 'search', 'a');
    pressFor($page, 'deleteBulk', 'all');
    expect(shown($page))->toContain('Delete 3 clients?');
    choose($page, 'search', '');
    submit($page);

    expect(Client::orderBy('id')->pluck('name')->all())->toBe(['Chidi']);
});

it('leaves out records that someone may not change, and says so', function () use ($table): void {
    Gate::before(fn (?User $user, string $ability, array $arguments): ?bool => $ability === 'delete' && ($arguments[0] ?? null) instanceof Client && $arguments[0]->name === 'Bola' ? false : null);
    $page = table(fn (Table $one) => $table($one)->bulkActions([DeleteBulkAction::make()]));
    pressFor($page, 'deleteBulk', [1, 3]);
    submit($page);
    $event = collect($page->effects['dispatches'])->firstWhere('name', 'duo-snackbar')['params'];

    expect($event['message'])->toBe('1 client deleted')->and(json_encode($event))->toContain('Not for 1 of them')
        ->and(Client::orderBy('id')->pluck('name')->all())->toBe(['Amaka', 'Bola', 'Dayo']);

    pressFor($page, 'deleteBulk', [3]);
    submit($page);
    expect(said($page)[0] ?? '')->toContain('any of the selected clients')->and(Client::count())->toBe(3);
});

it('doesn\'t select what can\'t be selected, or too much', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->selectable(fn (Client $record): bool => $record->name !== 'Bola')->selectsAtMost(2)->bulkActions([BulkAction::make('shout')->each(fn (Client $record) => $record->forceFill(['name' => strtoupper($record->name)])->save())]));

    expect(html($page))->toMatch('/value="'.keyOf(3).'"[^>]* disabled/')
        ->and(said(pressFor($page, 'shout', 'all')))->toBe(['Select at most 2 at a time.'])
        ->and(said(pressFor($page, 'shout', [1, 3])))->toBe(['Done for 1 client'])
        ->and(said(pressFor($page, 'shout', [])))->toBe(['Nothing is selected.'])
        ->and(Client::orderBy('id')->pluck('name')->all())->toBe(['CHIDI', 'Amaka', 'Bola', 'Dayo']);
});

it('restores many, and deletes many for good', function () use ($table): void {
    Client::whereIn('name', ['Chidi', 'Amaka'])->delete();
    Gate::before(fn (?User $user): bool => true);
    $page = table(fn (Table $one) => $table($one)->filters([TrashedFilter::make()->default('with')])->bulkActions([RestoreBulkAction::make(), ForceDeleteBulkAction::make()]));

    expect(said(pressFor($page, 'restoreBulk', [1, 3]))[0])->toBe('1 client restored');
    pressFor($page, 'forceDeleteBulk', [2, 4]);
    submit($page);

    expect(Client::withTrashed()->orderBy('id')->pluck('name')->all())->toBe(['Chidi', 'Bola', 'Dayo']);
});

it('has nothing to select for someone who may do nothing with it', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->bulkActions([BulkAction::make('shout')->hidden()->each(fn () => null)]));

    expect(html($page))->not->toContain('data-duo-pick', 'data-duo-selection');
});

it('only looks when it is read only', function () use ($table): void {
    $page = table(fn (Table $one) => $table($one)->readOnly()->rowActions([DeleteAction::make()])->bulkActions([DeleteBulkAction::make()])->topActions([Action::make('add')->action(fn () => null)]));

    expect(buttons($page, 'delete'))->toBe([])->and(html($page))->not->toContain('data-duo-pick')
        // Such as a button that exports the list.
        ->and(buttons($page, 'add'))->toHaveCount(1);
});

it('offers to restore only while deleted records are in the table', function (): void {
    client('Ada');
    client('Gone')->delete();
    $table = fn (Table $table) => $table->query(Client::class)->columns([TextColumn::make('name')])->filters([TrashedFilter::make()])
        ->bulkActions([DeleteBulkAction::make(), RestoreBulkAction::make(), ForceDeleteBulkAction::make()]);
    // Two of them for "Delete" and "Restore", because deleting for good is only for the owner here.
    $names = fn (Testable $page): array => array_values(array_filter(['deleteBulk', 'restoreBulk'], fn (string $name): bool => str_contains(html($page), "table:bulk:{$name}")));

    expect($names(table($table)))->toBe(['deleteBulk'])
        ->and($names(table($table, ['filters' => ['deleted' => 'with']])))->toBe(['deleteBulk', 'restoreBulk'])
        ->and($names(table($table, ['filters' => ['deleted' => 'only']])))->toBe(['restoreBulk']);
});
