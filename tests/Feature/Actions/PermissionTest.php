<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Forms\Components\TextInput;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Workbench\App\Models\Client;
use Workbench\App\Models\Tag;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** Only clients whose name starts with an A. */
class OnlyA
{
    public function update(?User $user, Client $client): Response
    {
        return str_starts_with($client->name, 'A') ? Response::allow() : Response::deny('Only names with an A.');
    }

    public function create(?User $user): bool
    {
        return false;
    }
}

beforeEach(fn () => Gate::policy(Client::class, OnlyA::class));

it('is hidden from people who may not use it', function () {
    expect(buttons(page([Action::make('a')->authorize('create', Client::class)->action(fn () => null)]), 'a'))->toBe([])
        ->and(buttons(page([Action::make('a')->authorize('update')->record(client('Ada'))->action(fn () => null)]), 'a'))->not->toBe([])
        ->and(buttons(page([Action::make('a')->authorize('update')->record(client('Bo'))->action(fn () => null)]), 'a'))->toBe([])
        ->and(buttons(page([Action::make('a')->authorize(false)->action(fn () => null)]), 'a'))->toBe([])
        ->and(buttons(page([Action::make('a')->authorize(fn () => true)->action(fn () => null)]), 'a'))->not->toBe([]);
});

it('explains why someone can\'t use it', function () {
    $page = page(fn ($page) => [Action::make('a')->authorize('update')->record(client('Bo'))->explainRefusal()->action(fn () => $page->title = 'Changed')]);

    expect(buttons($page, 'a')[0])->toContain('aria-disabled="true"')->toContain('data-duo-tip="Only names with an A."')->not->toContain('wire:click')->not->toContain(' disabled');
    expect(said($page->call('callDuoAction', 'a')))->toBe(['Only names with an A.']);
    $page->assertDontSee('Changed');

    expect(buttons(page([Action::make('a')->authorize(false)->explainRefusal()->action(fn () => null)]), 'a')[0])->toContain('data-duo-tip="'.e(__('duo::actions.refused')).'"');
});

it('asks again when it runs', function () {
    $client = client('Ada');
    $page = page(fn ($page) => [Action::make('a')->authorize('update')->record(fn () => $client->fresh())->action(fn () => $page->title = 'Changed')]);
    $client->forceFill(['name' => 'Bo'])->save();
    press($page, 'a')->assertDontSee('Changed');

    expect(said($page))->toBe(['Only names with an A.'])->and(buttons($page, 'a'))->toBe([]);
});

it('asks again when its dialog is sent', function () {
    $client = client('Ada');
    $page = press(page(fn ($page) => [Action::make('a')->authorize('update')->record(fn () => $client->fresh())->schema([TextInput::make('x')])->action(fn () => $page->title = 'Changed')]), 'a');
    $client->forceFill(['name' => 'Bo'])->save();
    submit($page)->assertDontSee('Changed');

    expect(dialogs($page))->toBe([])->and(said($page))->toBe([__('duo::actions.gone')]);
});

it('can\'t be used while it is hidden or disabled', function (Action $action) {
    $times = new ArrayObject;
    $page = page([$action->action(fn () => $times->append(1))]);
    $page->call('callDuoAction', 'a');

    expect($times)->toHaveCount(0)->and(said($page))->toHaveCount(1);
})->with([
    'hidden' => fn () => Action::make('a')->hidden(),
    'not visible' => fn () => Action::make('a')->visible(fn () => false),
    'disabled' => fn () => Action::make('a')->disabled(),
    'a link' => fn () => Action::make('a')->url('/x'),
]);

it('is disabled in the browser too', function () {
    expect(buttons(page([Action::make('a')->disabled()->action(fn () => null)]), 'a')[0])->toContain(' disabled')
        // People can get to it, to read why.
        ->and(buttons(page([Action::make('a')->disabled()->tooltip('Not on Sundays')->action(fn () => null)]), 'a')[0])->toContain('aria-disabled="true"')->toContain('Not on Sundays')->not->toContain(' disabled');
});

it('complains if nothing answers', function () {
    expect(fn () => Action::make('a')->authorize('teleport')->record(client('Ada'))->isVisible())->toThrow(LogicException::class, 'Add a method teleport() to the policy')
        ->and(fn () => Action::make('a')->authorize('update')->model(Tag::class)->isVisible())->toThrow(LogicException::class, 'make:policy TagPolicy')
        ->and(fn () => Action::make('a')->authorize('teleport')->isVisible())->toThrow(LogicException::class, "Gate::define('teleport'");

    Gate::define('teleport', fn (?User $user) => true);
    expect(Action::make('a')->authorize('teleport')->isVisible())->toBeTrue();
});

it('needs a record to ask the policy about', function () {
    Action::make('a')->authorize('update')->model(Client::class)->isVisible();
})->throws(LogicException::class, 'a button for each record with ->for($client)');

it('says no on the live site if nothing answers', function () {
    $this->app['env'] = 'production';
    Log::shouldReceive('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'teleport'));

    expect(Action::make('a')->authorize('teleport')->isVisible())->toBeFalse();
});

it('lets Gate::before decide', function () {
    Gate::before(fn (?User $user) => true);

    expect(Action::make('a')->authorize('teleport')->isVisible())->toBeTrue();
});

it('asks someone who does it too often to wait', function () {
    $times = new ArrayObject;
    $page = page([Action::make('a')->rateLimit(2)->action(fn () => $times->append(1))]);

    press(press($page, 'a'), 'a');
    expect(said($page))->toBe([]);

    press($page, 'a');
    expect($times)->toHaveCount(2)->and(said($page)[0])->toContain('Try again in');

    $this->travel(61)->seconds();
    press($page, 'a');
    expect($times)->toHaveCount(3);
});

it('counts only what was filled in well', function () {
    $page = press(page([Action::make('a')->rateLimit(1)->schema([TextInput::make('x')->required()])->action(fn () => null)]), 'a');

    submit(submit($page));
    expect(said($page))->toBe([])->and(dialogs($page))->toHaveCount(1);
    submit($page->set('duoDialogs.0.x', '1'));
    expect(dialogs($page))->toBe([]);

    submit(press($page, 'a')->set('duoDialogs.0.x', '1'));
    expect(dialogs($page))->toHaveCount(1)->and(said($page))->toHaveCount(1);
});

// --- Links

it('opens a dialog from a link', function () {
    $actions = fn ($page) => [
        Action::make('new')->schema([TextInput::make('x')])->action(fn () => null),
        Action::make('now')->action(fn () => $page->title = 'Ran'),
        Action::make('secret')->authorize(false)->requiresConfirmation(),
        Action::make('change')->model(Client::class)->visible(fn (?Client $record) => $record !== null)->authorize('update')->schema([TextInput::make('name')]),
        Action::make('open')->model(Client::class)->schema([TextInput::make('name')]),
    ];
    $visit = function (array $query) use ($actions) {
        TestPage::$describe = $actions;
        TestPage::$form = null;
        TestPage::$blade = '';

        return Livewire::withQueryParams($query)->test(TestPage::class, ['client' => null]);
    };
    [$ada, $bo] = [client('Ada'), client('Bo')];

    expect(dialogs($visit(['action' => 'new'])->assertSeeHtml('<dialog')))->toHaveCount(1)
        ->and($visit(['action' => 'change', 'record' => (string) $ada->getKey()])->get('duoDialogs.0.name'))->toBe('Ada')
        // Nothing runs because of a link.
        ->and(dialogs($visit(['action' => 'now'])->assertDontSee('Ran')))->toBe([])
        ->and(dialogs($visit(['action' => 'secret'])))->toBe([])
        ->and(dialogs($visit(['action' => 'change', 'record' => (string) $bo->getKey()])))->toBe([])
        ->and(dialogs($visit(['action' => 'change', 'record' => '999'])))->toBe([])
        // Nothing says who may see this record.
        ->and(dialogs($visit(['action' => 'open', 'record' => (string) $ada->getKey()])))->toBe([])
        ->and(dialogs($visit(['action' => 'change'])))->toBe([])
        ->and(dialogs($visit(['action' => 'nonsense'])))->toBe([])
        ->and(dialogs($visit(['action' => ['x']])))->toBe([]);
});
