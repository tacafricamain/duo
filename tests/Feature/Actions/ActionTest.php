<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Components\Actions;
use Duo\Actions\EditAction;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\WithActions;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Forms\WithForms;
use Duo\Schemas\Components\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

// --- What it looks like

it('makes a label from the name', function () {
    expect(Action::make('sendInvoice')->getLabel())->toBe('Send invoice')
        ->and(Action::make('send-invoice')->getLabel())->toBe('Send invoice')
        ->and(Action::make('sendInvoice')->label('Post it')->getLabel())->toBe('Post it');
});

it('names an action with a class of its own after the class', function () {
    $class = new class('x') extends Action {};

    expect(fn () => Action::make(''))->toThrow(InvalidArgumentException::class, 'needs a name')
        ->and(fn () => Action::make('a b'))->toThrow(InvalidArgumentException::class, "can't be the name")
        ->and($class->getName())->toBe('x')
        ->and(EditAction::make()->getName())->toBe('edit')
        ->and(ForceDeleteAction::make()->getName())->toBe('forceDelete');
});

it('can be drawn as a button, an icon, a link and a chip', function () {
    $page = page([
        Action::make('one')->icon('add')->button('tonal')->size('sm')->tooltip('Really')->badge(3, 'success')->action(fn () => null),
        Action::make('two')->icon('star')->iconButton()->pressed(true, 'star-fill')->badge('new')->action(fn () => null),
        Action::make('three')->link()->url('/three', newTab: true),
        Action::make('four')->chip()->action(fn () => null),
        Action::make('five')->danger()->action(fn () => null),
        Action::make('six')->danger()->button('text')->shortcut('Shift+Mod+S', 'delete')->extraAttributes(['data-x' => '"1"'])->action(fn () => null),
    ]);

    expect(buttons($page, 'one')[0])->toContain('duo-button is-tonal is-sm')->toContain('data-duo-tip="Really"')
        ->and(buttons($page, 'two')[0])->toContain('duo-icon-button')->toContain('aria-pressed="true"')->toContain('aria-label="Two, new"')
        ->and(buttons($page, 'three')[0])->toContain('href="/three"')->toContain('target="_blank"')->toContain('rel="noopener"')->not->toContain('wire:click')
        ->and(buttons($page, 'four')[0])->toStartWith('<button')->toContain('duo-chip')
        ->and(buttons($page, 'five')[0])->toContain('is-danger')
        ->and(buttons($page, 'six')[0])->toContain('is-text has-danger')->toContain('data-duo-keys="mod+shift+s delete"')->toContain('aria-keyshortcuts="Control+Shift+S Meta+Shift+S Delete"')->toContain('data-x="&quot;1&quot;"');
    $page->assertSeeHtml('<span class="duo-badge duo-tone-success">3');
});

it('explains what an icon button without an icon needs', function () {
    page([Action::make('one')->iconButton()->action(fn () => null)]);
})->throws(Exception::class, 'needs ->icon');

it('refuses a shortcut that no keyboard has', function () {
    Action::make('one')->shortcut('hyper+s');
})->throws(InvalidArgumentException::class, 'hyper+s');

it('sends an event without asking the server', function () {
    $page = page([Action::make('one')->dispatch('open-chat', ['with' => 'Ada'])]);

    expect(buttons($page, 'one')[0])->toContain('data-duo-event="open-chat"')->toContain('{&quot;with&quot;:&quot;Ada&quot;}')->not->toContain('wire:click');
});

it('puts actions in a menu, with a line around a group in a group', function () {
    $page = page([ActionGroup::make([
        Action::make('one')->action(fn () => null),
        ActionGroup::make([Action::make('two')->url('/two'), Action::make('gone')->hidden()->action(fn () => null)]),
        Action::make('three')->pressed(true)->badge(2)->action(fn () => null),
    ])]);

    $page->assertSeeHtmlInOrder(['role="menu"', 'wire:key="action-one"', '<hr>', 'wire:key="action-two"', '<hr>', 'aria-checked="true"'])->assertDontSee('Gone');
    expect(buttons($page, 'one')[0])->toContain('role="menuitem"')
        ->and(buttons($page, 'three')[0])->toContain('role="menuitemcheckbox"');
});

it('joins buttons, and shows nothing of a group in which nothing is left', function () {
    page([
        ActionGroup::make([Action::make('one')->action(fn () => null)])->joined()->label('Zoom'),
        ActionGroup::make([Action::make('gone')->hidden()->action(fn () => null)])->label('Empty one')->button(),
        ActionGroup::make([Action::make('two')->action(fn () => null)])->label('Export')->button('tonal'),
    ])->assertSeeHtml('aria-label="Zoom"')->assertDontSee('Empty one')->assertSee('Export')->assertSeeHtml('is-tonal');
});

it('finds an action in a group', function () {
    press(page(fn ($page) => [ActionGroup::make([ActionGroup::make([Action::make('deep')->action(fn () => $page->title = 'Found it')])])]), 'deep')->assertSee('Found it');
});

// --- Where it is

it('is a method of the component', function () {
    press(page([], '{{ $this->rename }}'), 'rename')->assertSee('Renamed');
});

it('is in a row between other things in a view', function () {
    page([], '<x-duo::actions :actions="[$this->rename, null]" align="end" />')->assertSeeHtml('duo-actions is-end')->assertSee('Rename');
    page([], '<x-duo::actions :actions="[]" />')->assertDontSeeHtml('duo-actions');
});

it('knows the form it is in', function () {
    $form = fn (Form $form) => $form->schema([
        TextInput::make('name')->default('Ada'),
        Section::make('Contact')->end(Action::make('shout')->action(fn ($get, $set) => $set('name', strtoupper($get('name'))))),
        Actions::make([Action::make('greet')->action(fn ($get, $livewire) => $livewire->title = "Hello {$get('name')}")])->align('end'),
    ]);

    press(page([], '{{ $this->form }}', $form), 'shout')->assertSet('data.name', 'ADA')->assertSeeHtml('duo-actions is-end');
    press(page([], '{{ $this->form }}', $form)->set('data.name', 'Bo'), 'greet')->assertSee('Hello Bo');
});

it('leaves out a row of buttons in which nothing is left', function () {
    page([], '{{ $this->form }}', fn (Form $form) => $form->schema([Actions::make([Action::make('gone')->hidden()->action(fn () => null)])]))->assertDontSeeHtml('duo-actions');
});

it('can\'t be pressed if the part of the form it is in is hidden', function () {
    $form = fn (Form $form, TestPage $page) => $form->schema([
        Section::make('Contact')->hidden(fn () => $page->title === 'Hide')->end(Action::make('go')->action(fn () => $page->title = 'Went')),
    ]);
    $page = page([], '{{ $this->form }}', $form);
    $path = Str::match("/callDuoAction\('([^']+)'/", html_entity_decode(buttons($page, 'go')[0], ENT_QUOTES));

    $page->set('title', 'Hide')->call('callDuoAction', $path)->assertDontSee('Went');
    expect(said($page))->toHaveCount(1);
});

it('says what is missing if it can\'t work', function (Closure $make, string $message) {
    expect($make)->toThrow(Exception::class, $message);
})->with([
    'outside of Livewire' => [fn () => Action::make('one')->toHtml(), 'has to be in a Livewire component'],
    'a component without the trait' => [function () {
        $component = new class extends Component
        {
            use WithForms;

            public array $data = [];

            protected function form(Form $form): Form
            {
                return $form->schema([Actions::make([Action::make('one')->action(fn () => null)])]);
            }

            public function render(): string
            {
                return '<div>{{ $this->form }}</div>';
            }
        };
        Livewire::component('without-trait', $component::class);
        Livewire::test('without-trait');
    }, 'WithActions'],
]);

it('can be printed outside of Livewire if it is a link', function () {
    expect(Action::make('one')->url('/one')->toHtml())->toContain('href="/one"');
});

// --- Records and arguments

it('is about one record of a list', function () {
    foreach (['Ada', 'Bo'] as $name) {
        client($name);
    }

    $page = page(fn ($page) => [
        Action::make('greet')->model(Client::class)->visible(fn (?Client $record) => $record !== null)->action(fn (Client $record) => $page->title = "Hello {$record->name}"),
    ], '@foreach (Workbench\App\Models\Client::all() as $client){{ $this->getAction("greet")->for($client) }}@endforeach');

    expect(html(press($page, 'greet', 1)))->toContain('Hello Bo')
        ->and(html(press($page, 'greet', 0)))->toContain('Hello Ada');
});

it('only believes the key of a record that it signed itself', function () {
    [$ada, $bo] = [client('Ada'), client('Bo')];
    $page = page(fn ($page) => [
        Action::make('greet')->model(Client::class)->visible(fn (?Client $record) => $record !== null)->action(fn (Client $record) => $page->title = "Hello {$record->name}"),
    ], '{{ $this->getAction("greet")->for(Workbench\App\Models\Client::first()) }}');
    $button = html_entity_decode(buttons($page, 'greet')[0], ENT_QUOTES);
    preg_match("/callDuoAction\('greet', '([^']+)'\)/", $button, $found);
    [$details, $hash] = explode('.', $found[1]);
    $other = rtrim(strtr(base64_encode(json_encode([(string) $bo->getKey()])), '+/', '-_'), '=');

    expect(html($page->call('callDuoAction', 'greet', "{$other}.{$hash}")))->not->toContain('Hello Bo')
        ->and(html($page->call('callDuoAction', 'greet', $other)))->not->toContain('Hello')
        ->and(html($page->call('callDuoAction', 'greet', 'nonsense')))->not->toContain('Hello')
        ->and(html($page->call('callDuoAction', 'greet')))->not->toContain('Hello')
        ->and(html($page->call('callDuoAction', 'greet', $found[1])))->toContain('Hello Ada');
});

it('has arguments that the browser can\'t change', function () {
    $page = page(fn ($page) => [Action::make('move')->visible(fn (array $arguments) => $arguments !== [])->action(fn (array $arguments) => $page->title = "To {$arguments['to']}")], '{{ $this->getAction("move")->with(["to" => "archive"]) }}');

    press($page, 'move')->assertSee('To archive');
});

it('needs to know the kind of record for a button of its own', function () {
    $ada = client('Ada');

    expect(fn () => Action::make('greet')->for($ada))->toThrow(LogicException::class, '->model(Client::class)')
        ->and(fn () => Action::make('greet')->model(Doctor::class)->for($ada))->toThrow(LogicException::class, 'got a');
});

it('says so if the record is gone by now', function () {
    $ada = client('Ada');
    $page = page([Action::make('greet')->model(Client::class)->action(fn () => null)], '{{ $this->getAction("greet")->for(Workbench\App\Models\Client::withTrashed()->first() ?? new Workbench\App\Models\Client) }}');
    $button = html_entity_decode(buttons($page, 'greet')[1], ENT_QUOTES);
    preg_match("/callDuoAction\('greet', '([^']+)'\)/", $button, $found);
    $ada->forceDelete();

    expect(said($page->call('callDuoAction', 'greet', $found[1])))->toBe([__('duo::actions.gone')]);
});

it('works on the same object as the page if that has the record too', function () {
    $ada = client('Ada');
    $page = page([Action::make('rename2')->model(Client::class)->action(fn (Client $record) => $record->forceFill(['name' => 'Grace'])->save())], '<p>{{ $client->name }}</p>{{ $this->getAction("rename2")->for($client) }}', client: $ada);

    press($page, 'rename2', 1)->assertSee('Grace')->assertDontSee('Ada');
});

// --- What the browser may ask for

it('doesn\'t let the browser call what is only for PHP', function (string $method, array $parameters) {
    page([])->call($method, ...$parameters);
})->with([['getAction', ['rename']], ['getOpenAction', ['dialog-0']], ['callWithActions', ['x']]])->throws(MethodNotFoundException::class);

it('draws the page if something else was called in the same request', function () {
    $page = page([Action::make('ask')->requiresConfirmation()->action(fn () => null)]);
    $page->update(calls: [
        ['method' => 'own', 'params' => [], 'path' => '', 'metadata' => []],
        ['method' => 'callDuoAction', 'params' => ['ask'], 'path' => '', 'metadata' => []],
    ])->assertSee('Own method');

    expect($page->effects)->toHaveKey('html');
});

it('explains that the outermost element has to be able to hold a dialog', function () {
    $component = new class extends Component
    {
        use WithActions;

        public function render(): string
        {
            return '<ul></ul>';
        }
    };
    Livewire::component('in-a-list', $component::class);
    Livewire::test('in-a-list');
})->throws(Exception::class, 'put a <div> around the view');
