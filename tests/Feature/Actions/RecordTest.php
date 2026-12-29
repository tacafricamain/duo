<?php

declare(strict_types=1);

use Duo\Actions\CreateAction;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\ReplicateAction;
use Duo\Actions\RestoreAction;
use Duo\Actions\Undo;
use Duo\Actions\ViewAction;
use Duo\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    Gate::before(fn (?User $user) => true);
});

/** @return array{undo: string, component: string}|null */
function undoOf(Testable $page): ?array
{
    return collect($page->effects['dispatches'] ?? [])->firstWhere('name', 'duo-snackbar')['params']['action'][0] ?? null;
}

it('creates a record', function () {
    $page = press(page([CreateAction::make()->model(Client::class)->schema([TextInput::make('name')->required(), TextInput::make('phone')->default('1')])]), 'create')->assertSee('New client');

    expect(html($page))->toContain('Create and start another')->and($page->get('duoDialogs.0'))->toBe(['name' => null, 'phone' => '1']);
    submit($page->set('duoDialogs.0.name', 'Ada'));

    expect(Client::query()->sole()->only('name', 'phone'))->toBe(['name' => 'Ada', 'phone' => '1'])->and(said($page))->toBe(['Client created'])->and(dialogs($page))->toBe([]);
});

it('creates one after the other, and keeps some of the values', function () {
    $page = press(page([CreateAction::make()->model(Client::class)->createAnother(keeping: ['phone'])->schema([TextInput::make('name')->required(), TextInput::make('phone'), TextInput::make('email')])]), 'create');
    $first = dialogs($page);
    submit($page->set('duoDialogs.0', ['name' => 'Ada', 'phone' => '12', 'email' => 'a@example.com']), 'another');

    expect(dialogs($page))->toHaveCount(1)->not->toBe($first)
        ->and($page->get('duoDialogs.0'))->toBe(['name' => null, 'phone' => '12', 'email' => null]);

    submit($page->set('duoDialogs.0.name', 'Bo'), 'another');
    expect(Client::query()->pluck('phone', 'name')->all())->toBe(['Ada' => '12', 'Bo' => '12']);
});

it('can do without a second button', function () {
    expect(html(press(page([CreateAction::make()->model(Client::class)->createAnother(false)->schema([TextInput::make('name')])]), 'create')))->not->toContain('another');
});

it('says what it needs to create something', function () {
    $create = CreateAction::make()->schema([TextInput::make('name')]);

    submit(press(page([$create]), 'create'));
})->throws(LogicException::class, '->model(Client::class)');

it('edits a record', function () {
    $page = press(page([EditAction::make()->record(client('Ada'))->schema([TextInput::make('name')->required()])]), 'edit');
    expect(html($page))->toContain('Edit client');
    submit($page->set('duoDialogs.0.name', 'Grace'));

    expect(Client::query()->sole()->name)->toBe('Grace')->and(said($page))->toBe(['Changes saved']);
});

it('shows a record, without a way to change it', function () {
    $page = press(page([ViewAction::make()->record(client('Ada'))->schema([TextInput::make('name')])]), 'view');
    $page->set('duoDialogs.0.name', 'Grace');

    expect($page->get('duoDialogs.0.name'))->toBe('Ada')->and(html($page->call('closeDuoDialog', 'x')))->not->toContain('type="submit"');
    submit($page);
    expect(Client::query()->sole()->name)->toBe('Ada')->and(dialogs($page))->toHaveCount(1);
});

it('deletes a record, and brings it back with Undo', function () {
    $ada = client('Ada');
    $page = press(page([DeleteAction::make()->record(fn () => $ada->fresh() ?? $ada)]), 'delete');
    expect(html($page))->toContain('Delete client?')->toContain('is-danger');
    submit($page);

    $undo = undoOf($page);
    expect($ada->fresh()->trashed())->toBeTrue()->and(said($page))->toBe(['Client deleted'])->and($undo['component'])->toBe($page->id());

    $page->call('undoDuoDelete', $undo['undo']);
    expect($ada->fresh()->trashed())->toBeFalse()->and(said($page))->toBe(['Restored']);

    // Only once.
    expect(said($page->call('undoDuoDelete', $undo['undo'])))->toBe(["It's too late to undo this."]);
});

it('only lets the person who deleted it undo that, and not for ever', function () {
    $ada = client('Ada');
    $ada->delete();
    $token = Undo::for($ada);
    $page = page([]);

    $page->call('undoDuoDelete', 'nonsense');
    expect(said($page))->toBe([]);

    $this->travel(11)->minutes();
    expect(said($page->call('undoDuoDelete', $token)))->toBe(["It's too late to undo this."]);
    $this->travelBack();

    $this->actingAs(tap((new User)->forceFill(['name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'x']))->save());
    page([])->call('undoDuoDelete', $token);
    expect($ada->fresh()->trashed())->toBeTrue();
});

it('has no Undo without soft deletes', function () {
    $doctor = tap((new Doctor)->forceFill(['name' => 'Dr Bello']))->save();
    $page = press(page([DeleteAction::make()->record($doctor)]), 'delete');
    expect(html($page))->toContain('This can&#039;t be undone.');
    submit($page);

    expect(Doctor::query()->count())->toBe(0)->and(undoOf($page))->toBeNull();
});

it('says so if the model refuses to be deleted', function () {
    Client::deleting(fn () => false);
    $page = submit(press(page([DeleteAction::make()->record(client('Ada'))]), 'delete'));

    expect(Client::query()->count())->toBe(1)->and(said($page))->toBe(["The client couldn't be deleted."]);
    Client::flushEventListeners();
});

it('restores a record or deletes it for good, only if it was deleted', function () {
    $ada = client('Ada');
    $actions = fn () => [DeleteAction::make()->record($ada), RestoreAction::make()->record($ada), ForceDeleteAction::make()->record($ada)];
    $page = page($actions);
    expect(buttons($page, 'restore'))->toBe([])->and(buttons($page, 'forceDelete'))->toBe([])->and(buttons($page, 'delete'))->not->toBe([]);

    $ada->delete();
    $page = page($actions);
    expect(buttons($page, 'delete'))->toBe([]);
    press($page, 'restore');
    expect($ada->fresh()->trashed())->toBeFalse()->and(said($page))->toBe(['Client restored']);

    $ada->delete();
    submit(press(page($actions), 'forceDelete'));
    expect(Client::withTrashed()->count())->toBe(0);
});

it('finds a deleted record of a list', function () {
    client('Ada')->delete();
    $page = page([RestoreAction::make()->model(Client::class)], '{{ $this->getAction("restore")->for(Workbench\App\Models\Client::withTrashed()->first()) }}');

    press($page, 'restore');
    expect(Client::query()->count())->toBe(1);
});

it('copies a record', function () {
    $ada = client('Ada', ['email' => 'ada@example.com', 'phone' => '1']);
    $page = press(page([ReplicateAction::make()->record($ada)->except(['email'])->beforeReplicaSaved(fn (Client $replica) => $replica->name .= ' (copy)')->successRedirect(fn (Client $result) => "/clients/{$result->getKey()}")]), 'replicate');
    $copy = Client::query()->latest('id')->first();

    expect($copy->only('name', 'email', 'phone'))->toBe(['name' => 'Ada (copy)', 'email' => null, 'phone' => '1']);
    $page->assertRedirect("/clients/{$copy->getKey()}");
});

it('can change the values of a copy first', function () {
    $page = press(page([ReplicateAction::make()->record(client('Ada'))->schema([TextInput::make('name')])]), 'replicate');
    expect($page->get('duoDialogs.0.name'))->toBe('Ada');
    submit($page->set('duoDialogs.0.name', 'Bo'));

    expect(Client::query()->pluck('name')->all())->toBe(['Ada', 'Bo']);
});

it('can do something else than usual', function () {
    submit(press(page([DeleteAction::make()->record(client('Ada'))->modelLabel('person')->action(fn (Client $record) => $record->forceFill(['is_active' => false])->save())]), 'delete')->assertSee('Page'));

    expect(Client::query()->sole()->is_active)->toBeFalse();
});
