<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Components\Actions;
use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\ViewField;
use Duo\Forms\Form;
use Duo\Notifications\Notification;
use Duo\Panels\Density;
use Duo\Panels\Hook;
use Duo\Panels\Navigation\Builder;
use Duo\Panels\Navigation\NavigationGroup;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Navigation\Sidebar;
use Duo\Panels\Pages\SubNavigationPosition;
use Duo\Panels\Pages\Width;
use Duo\Panels\Panel;
use Duo\Schemas\Get;
use Duo\Schemas\Set;
use Duo\Support\Asset;
use Duo\Support\Symbol;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Group as TableGroup;
use Duo\Tables\PageMode;
use Duo\Tables\Summary;
use Duo\Tables\Table;
use Duo\Tables\TableTab;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rules\Unique;
use Livewire\Livewire;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Program;
use Workbench\App\Models\User;
use Workbench\App\Policies\ClientPolicy;

require_once __DIR__.'/Forms/helpers.php';
require_once __DIR__.'/Tables/helpers.php';

uses(RefreshDatabase::class);

/** Stands in for a class of the app in an example. */
final class ExampleSetting
{
    public static function colours(): array
    {
        return ['red' => 'Red'];
    }
}

/** @return array<string, string> path => contents */
function docs(): array
{
    $root = dirname(__DIR__, 2);

    return collect([...glob("{$root}/docs/*.md"), ...glob("{$root}/docs/{actions,components,forms,notifications,panels,resources,tables}/*.md", GLOB_BRACE), "{$root}/README.md"])
        ->mapWithKeys(fn (string $file) => [str_replace([$root.'/', $root.'\\'], '', $file) => (string) file_get_contents($file)])->all();
}

/** @return array<string, array{string}> */
function examples(string $language): array
{
    $found = [];

    foreach (docs() as $page => $text) {
        preg_match_all("/^```{$language}\n(.*?)^```/ms", $text, $blocks);

        foreach ($blocks[1] as $number => $code) {
            $found["{$page} ".($number + 1)] = [$code];
        }
    }

    return $found;
}

it('shows Blade examples that work', function (string $blade) {
    $this->withoutVite();
    View::share('errors', new ViewErrorBag);

    $client = (object) ['id' => 5, 'name' => 'Ngozi Okafor', 'phone' => '0803 555 1200', 'photo' => null, 'state' => 'Lagos', 'born' => now()];
    $task = new class
    {
        public int $id = 1;

        public string $title = 'Call';

        public string $priority = 'high';

        public bool $done = false;

        public DateTimeInterface $due;
    };
    $task->due = now();
    $level = ob_get_level();

    $html = Blade::render($blade, [
        'client' => $client, 'clients' => new LengthAwarePaginator([$client], 1, 10), 'tasks' => new LengthAwarePaginator([$task], 1, 10),
        'states' => ['Lagos' => 'Lagos'], 'doctors' => collect([1 => 'Dr Bello']), 'search' => '', 'adding' => false, 'deleting' => null, 'slot' => 'Content', 'heading' => 'Reports', 'breadcrumbs' => [], 'actions' => null, 'total' => 5,
    ]);

    expect(ob_get_level())->toBe($level)->and($html)->not->toContain('<x-')->not->toContain('</x-');
    // Those about forms and actions need a Livewire component, and have their own tests below. Those about resources are in Resources/ExamplesTest.
})->with(array_filter(examples('blade'), fn (string $name) => ! str_starts_with($name, 'docs/forms') && ! str_starts_with($name, 'docs/actions') && ! str_starts_with($name, 'docs/tables') && ! str_starts_with($name, 'docs/resources'), ARRAY_FILTER_USE_KEY));

it('shows PHP examples without mistakes', function (string $php) {
    // Lines from the middle of a class or a method are fine inside one.
    $code = match (true) {
        str_contains($php, 'namespace ') => $php,
        // Fields and layouts, and settings of a form.
        preg_match('/^[A-Z]\w+::make\(.*,$/s', trim($php)) === 1 => "[{$php}];",
        str_starts_with($php, '$form') || str_starts_with($php, '$table') => rtrim($php, "; \n").';',
        preg_match('/^(public|protected|private) /m', $php) === 1 => "class Example { {$php} }",
        preg_match('/^(return redirect|\$this->)/m', $php) === 1 => "function () { {$php} };",
        default => $php,
    };

    expect(token_get_all('<?php '.$code, TOKEN_PARSE))->not->toBeEmpty();
})->with(examples('php'));

it('has a tutorial that works from start to finish', function () {
    $files = [];

    foreach (['php', 'blade'] as $language) {
        foreach (examples($language) as $name => [$code]) {
            if (str_starts_with($name, 'docs/first-screen.md') && preg_match('#^(?://|\{\{--) (\S+)#', $code, $match)) {
                $files[$match[1]] = $code;
            }
        }
    }

    $folder = storage_path('framework/testing/tutorial');
    File::ensureDirectoryExists("{$folder}/livewire");
    File::ensureDirectoryExists("{$folder}/layouts");
    File::put("{$folder}/livewire/tasks.blade.php", $files['resources/views/livewire/tasks.blade.php']);
    File::put("{$folder}/layouts/app.blade.php", $files['resources/views/layouts/app.blade.php']);
    View::prependLocation($folder);
    View::replaceNamespace('layouts', "{$folder}/layouts");
    View::flushFinderCache();

    try {
        eval($files['app/Models/Task.php']);
        eval($files['app/Livewire/Tasks.php']);
        Schema::dropIfExists('tasks');
        $migration = eval($files['database/migrations/create_tasks_table.php']);
        $migration->up();
        eval($files['routes/web.php']);

        $this->get('/tasks')->assertOk()->assertSee('No tasks found')->assertSee('aria-current="page"', false)->assertSee('<title>Tasks', false);

        $page = Livewire::test('App\Livewire\Tasks')
            ->call('add')->assertSeeHtml('data-duo-shown')
            ->call('save')->assertHasErrors('title')->assertSee('The title field is required.')
            ->set('title', 'Call the clinic')->set('priority', 'high')->set('due', '2026-06-30')
            ->call('save')->assertHasNoErrors()->assertDispatched('duo-snackbar')->assertDontSeeHtml('data-duo-shown')
            ->assertSee('Call the clinic')->assertSee('Due 30 June')
            ->call('toggle', 1)->assertSee('Mark as not done')
            ->set('search', 'dentist')->assertSee('No tasks found')->set('search', '')
            ->set('deleting', 1)->assertSee('Delete this task?')->call('delete')->assertSee('No tasks found');

        expect($page)->not->toBeNull();
    } finally {
        Schema::dropIfExists('tasks');
        File::deleteDirectory($folder);
    }
});

it('describes every component and every setting', function () {
    $pages = docs();
    $missing = [];

    foreach (glob(dirname(__DIR__, 2).'/resources/views/components/*.blade.php') as $file) {
        $name = basename($file, '.blade.php');
        $page = collect($pages)->first(fn (string $text) => preg_match("/^#+ .*`<x-duo::{$name}>`/m", $text) === 1);

        if ($page === null) {
            $missing[] = $name;

            continue;
        }

        preg_match('/@props\(\[(.*?)\]\)\n/s', (string) file_get_contents($file), $props);
        // Only the names: whatever is before "=>", or stands alone.
        preg_match_all("/(?:^|, )'([a-zA-Z]+)'/", $props[1] ?? '', $settings);

        foreach ($settings[1] as $setting) {
            $setting = Str::kebab($setting);

            if (! preg_match("/`{$setting}`|`<[^`]* {$setting}|<x-duo::{$name}\b[^>]*[\s:]{$setting}\b/", $page)) {
                $missing[] = "{$name}: {$setting}";
            }
        }
    }

    expect($missing)->toBe([]);
});

it('describes every setting of a panel, and none that doesn\'t exist', function () {
    $pages = implode("\n", array_filter(docs(), fn (string $page) => str_starts_with($page, 'docs/panels'), ARRAY_FILTER_USE_KEY));
    $methods = fn (string $class): array => array_map(fn (ReflectionMethod $method) => $method->name, (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC));

    foreach ([Panel::class, NavigationItem::class, NavigationGroup::class] as $class) {
        $settings = array_filter($methods($class), fn (string $name) => (string) (new ReflectionMethod($class, $name))->getReturnType() === 'self');
        $missing = array_filter($settings, fn (string $name) => ! preg_match("/(->|`|::){$name}(\(|`)/", $pages));
        // These aren't settings.
        expect(array_values(array_diff($missing, ['make', 'current', 'get', 'use'])))->toBe([], $class);
    }

    $known = [...$methods(Panel::class), ...$methods(NavigationItem::class), ...$methods(NavigationGroup::class), ...$methods(Builder::class), ...$methods(Asset::class)];

    foreach (examples('php') as $name => [$code]) {
        if (str_starts_with($name, 'docs/panels') && str_contains($code, '$panel')) {
            // Only what comes after $panel or at the start of a line: the rest belongs to the app in the example.
            preg_match_all('/(?:\$panel|\$menu|^\s+)->(\w+)\(/m', $code, $used);
            expect(array_values(array_diff($used[1], $known)))->toBe([], $name);
        }
    }

    preg_match_all('/\b(Hook|Width|Density|Sidebar|Symbol|SubNavigationPosition)::([A-Z]\w+)/', $pages, $cases, PREG_SET_ORDER);
    $enums = ['Hook' => Hook::class, 'Width' => Width::class, 'Density' => Density::class, 'Sidebar' => Sidebar::class, 'Symbol' => Symbol::class, 'SubNavigationPosition' => SubNavigationPosition::class];

    foreach ($cases as [$text, $enum, $case]) {
        expect(defined("{$enums[$enum]}::{$case}"))->toBeTrue($text);
    }

    foreach (Hook::cases() as $hook) {
        expect($pages)->toContain("Hook::{$hook->name}");
    }
});

/** @return array<string, array{string}> Examples that are a list of fields and layouts */
function schemaExamples(): array
{
    return array_filter(examples('php'), fn (array $example, string $name): bool => str_starts_with($name, 'docs/forms') && preg_match('/^(?!StarRating)[A-Z]\w+::make\(/', $example[0]) === 1, ARRAY_FILTER_USE_BOTH);
}

/** The file that starts with this path, in a comment. */
function exampleFile(string $path): string
{
    foreach ([...array_values(examples('php')), ...array_values(examples('blade'))] as [$code]) {
        if (preg_match('#^(?://|\{\{--) (\S+)#', $code, $match) && $match[1] === $path) {
            return $code;
        }
    }

    throw new OutOfBoundsException("No example of {$path}.");
}

it('shows fields and layouts that work', function (string $code) {
    $components = array_merge(...array_map(fn (string $module): array => array_map(fn (string $file): string => "Duo\\{$module}\\Components\\".basename($file, '.php'), glob(dirname(__DIR__, 2)."/src/{$module}/Components/*.php")), ['Schemas', 'Forms']));
    $uses = [...$components, Get::class, Set::class, Symbol::class, Client::class, ClientKind::class, Doctor::class, Unique::class, EloquentBuilder::class, Http::class, Str::class];
    // Things that belong to the app in the example.
    View::addNamespace('docs', dirname(__DIR__).'/Fixtures/views');
    $code = str_replace(["'forms.stars'", "'partials.map'", "['zoom' => 12]", 'VisitList::class', "['limit' => 5]"], ["'docs::stars'", "'docs::card'", "['title' => 'Map']", '\Workbench\App\Livewire\EveryField::class', '[]'], $code);

    TestForm::$describe = fn (Form $form): Form => $form->model(Client::class)->schema(eval('use '.implode('; use ', $uses)."; return [{$code}];"));
    Livewire::test(TestForm::class)->call('check')->assertOk();
})->with(fn () => schemaExamples());

it('shows views for a form that work', function (string $blade) {
    TestForm::$describe = fn (Form $form): Form => $form->schema([TextInput::make('name'), TextInput::make('email'), TextInput::make('phone')]);
    TestForm::$blade = $blade;

    try {
        Livewire::test(TestForm::class)->assertSee('Name')->assertSee('Email')->assertSee('Phone')->assertSeeHtml('wire:submit="save"')->assertDontSeeHtml('<x-');
    } finally {
        TestForm::$blade = '{{ $this->form }}';
    }
})->with(fn () => array_filter(examples('blade'), fn (array $example): bool => str_contains($example[0], '$this->form')));

it('shows a field of your own that works', function () {
    $folder = storage_path('framework/testing/own-field');
    File::ensureDirectoryExists("{$folder}/duo/fields");
    File::put("{$folder}/duo/fields/star-rating.blade.php", exampleFile('resources/views/duo/fields/star-rating.blade.php'));
    File::put("{$folder}/buttons.blade.php", '<div>'.collect(examples('blade'))->first(fn (array $example) => str_contains($example[0], '$wire.set('))[0].'</div>');
    View::addLocation($folder);

    try {
        eval(exampleFile('app/Duo/Fields/StarRating.php'));
        $use = collect(examples('php'))->first(fn (array $example) => str_starts_with($example[0], 'StarRating::make('))[0];
        TestForm::$describe = fn (Form $form): Form => $form->schema([...eval("use App\\Duo\\Fields\\StarRating; return [{$use}];"), TextInput::make('has_visited'), ViewField::make('buttons')->view('buttons')->viewData(['most' => 2])]);

        Livewire::test(TestForm::class)->set('data.has_visited', 'yes')->set('data.stars', 4)->call('check')->assertHasErrors('data.stars')
            ->assertSeeHtml('type="range"')->assertSeeHtml('max="3"')->assertSee('2 of 2')->assertSeeHtml("\$wire.set('data.buttons', 2, false)")
            ->set('data.stars', 3)->call('check')->assertSet('saved.stars', 3);
    } finally {
        File::deleteDirectory($folder);
    }
});

it('shows a first form that works', function () {
    $folder = storage_path('framework/testing/first-form');
    File::ensureDirectoryExists("{$folder}/livewire");
    File::put("{$folder}/livewire/edit-client.blade.php", exampleFile('resources/views/livewire/edit-client.blade.php'));
    View::addLocation($folder);

    try {
        class_exists('App\Models\Client') || class_alias(Client::class, 'App\Models\Client');
        eval(exampleFile('app/Livewire/EditClient.php'));
        $client = new Client;
        $client->forceFill(['name' => 'Ngozi', 'born_on' => '1990-05-02'])->save();
        $doctor = Doctor::query()->create(['name' => 'Dr Bello']);

        Livewire::test('App\Livewire\EditClient', ['client' => $client])
            ->assertSet('data.name', 'Ngozi')->assertSet('data.born_on', '1990-05-02')->assertSee('Date of birth')->assertSee('Save client')
            ->set('data.name', '')->call('save')->assertHasErrors('data.name')->assertDispatched('duo-invalid')
            ->set('data.name', 'Ngozi Okafor')->set('data.doctor_id', (string) $doctor->id)->call('save')->assertHasNoErrors()->assertDispatched('duo-snackbar');

        expect($client->fresh()->only('name', 'doctor_id'))->toBe(['name' => 'Ngozi Okafor', 'doctor_id' => $doctor->id]);
    } finally {
        File::deleteDirectory($folder);
    }
});

it('describes every setting of a field or layout', function () {
    $pages = implode("\n", array_filter(docs(), fn (string $page) => str_starts_with($page, 'docs/forms') || str_starts_with($page, 'docs/actions') || $page === 'docs/panels/panels.md', ARRAY_FILTER_USE_KEY));
    $missing = [];

    $classes = [Form::class];

    foreach (['Schemas', 'Forms'] as $module) {
        foreach (glob(dirname(__DIR__, 2)."/src/{$module}/Components/*.php") as $file) {
            $classes[] = "Duo\\{$module}\\Components\\".basename($file, '.php');
        }
    }

    foreach ($classes as $class) {
        str_contains($pages, class_basename($class)) || in_array(class_basename($class), ['Component', 'Layout', 'Field', 'DateField'], true) || $missing[] = $class;

        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (in_array((string) $method->getReturnType(), ['static', 'self'], true) && ! str_contains((string) $method->getDocComment(), '@internal') && ! preg_match("/(->|`|::){$method->name}(\(|`)/", $pages)) {
                $missing[] = "{$class}::{$method->name}()";
            }
        }
    }

    expect($missing)->toBe([]);
});

/** @return array<string, array{string}> Examples that are actions, settings of one, or fields with actions */
function actionExamples(): array
{
    return array_filter(examples('php'), fn (array $example, string $name): bool => str_starts_with($name, 'docs/actions') && preg_match('/^(\$action\b|[A-Z]\w+::make\()/', $example[0]) === 1, ARRAY_FILTER_USE_BOTH);
}

/** Runs code from an example as if it were in the component. */
function inComponent(TestPage $page, string $code): mixed
{
    $files = [...glob(dirname(__DIR__, 2).'/src/Actions/*Action.php'), ...glob(dirname(__DIR__, 2).'/src/*/Components/*.php')];
    $classes = array_map(fn (string $file): string => 'Duo\\'.str_replace('/', '\\', substr($file, strlen(dirname(__DIR__, 2).'/src/'), -4)), $files);
    $uses = implode('; use ', [...$classes, ActionGroup::class, Get::class, Set::class, Symbol::class, Client::class, Str::class, Log::class]);

    return Closure::bind(fn (): mixed => eval("use {$uses}; {$code}"), $page, TestPage::class)();
}

it('shows actions that work', function (string $code) {
    $client = client('Ada', ['is_active' => true])->setAttribute('is_starred', false);
    // A view that belongs to the app in the example.
    View::addNamespace('docs', dirname(__DIR__).'/Fixtures/views');
    $code = str_replace(["view('clients.history', ['client' => \$record])", 'Setting::'], ["view('docs::card', ['title' => \$record->name, 'inside' => fn () => null])", '\\ExampleSetting::'], $code);
    $isForm = preg_match('/^(Section|Select)::/', $code) === 1;

    $page = page(
        fn (TestPage $page): array => match (true) {
            $isForm => [],
            str_starts_with($code, '$action') => inComponent($page, "\$action = Action::make('example')->record(\$this->client); {$code} return [\$action];"),
            default => array_map(fn (Action|ActionGroup $action) => $action instanceof ActionGroup ? $action : $action->record($page->client), inComponent($page, "return [{$code}];")),
        },
        $isForm ? '<x-duo::form :for="$this->form" />' : '',
        fn (Form $form, TestPage $page): Form => $form->model(Client::class)->schema($isForm ? inComponent($page, "return [{$code}];") : []),
        $client,
    );

    expect($page->html())->toContain('data-duo-action');
    preg_match_all('/wire:key="action-(\w+)"/', $page->html(), $names);

    foreach (array_unique($names[1]) as $name) {
        if (! $isForm && $page->instance()->getAction($name)?->hasDialog()) {
            expect(dialogs(press($page, $name)))->toHaveCount(1);
            $page->call('closeDuoDialog', dialogs($page)[0]);
        }
    }
})->with(fn () => actionExamples());

it('shows a first action that works', function () {
    $folder = storage_path('framework/testing/first-action');
    File::ensureDirectoryExists("{$folder}/livewire");
    File::put("{$folder}/livewire/show-client.blade.php", exampleFile('resources/views/livewire/show-client.blade.php'));
    File::put("{$folder}/livewire/list-clients.blade.php", exampleFile('resources/views/livewire/list-clients.blade.php'));
    View::addLocation($folder);

    try {
        class_exists('App\Models\Client') || class_alias(Client::class, 'App\Models\Client');
        Gate::policy('App\Models\Client', ClientPolicy::class);
        eval(exampleFile('app/Livewire/ShowClient.php'));
        eval(exampleFile('app/Livewire/ListClients.php'));
        eval(exampleFile('app/Actions/SendInvoice.php'));

        $page = Livewire::test('App\Livewire\ShowClient', ['client' => $client = client('Ada', ['is_active' => true])])->assertSee('Active');
        expect(html(press($page, 'archive')))->toContain('Are you sure you want to do this?');
        submit($page)->assertSee('Archived');
        expect(said($page))->toBe(['Client archived'])->and($client->refresh()->is_active)->toBeFalse();

        $page = press(Livewire::test('App\Livewire\ListClients'), 'create');
        submit($page->set('duoDialogs.0.name', 'Bola'))->assertHasNoErrors()->assertSee('Bola');
        press($page, 'edit', 1)->assertSet('duoDialogs.0.name', 'Ada');
        submit($page->set('duoDialogs.0.name', 'Ada Obi'));
        submit(press($page, 'delete', 1));
        expect(Client::query()->pluck('name')->all())->toBe(['Bola'])->and(Client::withTrashed()->find($client->id)->name)->toBe('Ada Obi');

        $action = call_user_func(['App\Actions\SendInvoice', 'make']);
        expect($action->getName())->toBe('sendInvoice');
    } finally {
        File::deleteDirectory($folder);
    }
});

it('shows views with actions that work', function (string $blade) {
    client('Ada');
    $page = page(
        [EditAction::make()->model(Client::class)->authorize(true)->schema([TextInput::make('name')]), Action::make('print')->action(fn () => null)],
        str_replace(['$this->edit->', '$this->edit,', '$this->archive]'], ["\$this->getAction('edit')->", '$this->rename,', "\$this->getAction('print')]"], "@php(\$clients = Workbench\App\Models\Client::all()) {$blade}"),
        client: client('Bola'),
    );
    expect($page->html())->toContain('data-duo-action')->not->toContain('<x-');
})->with(fn () => array_filter(examples('blade'), fn (array $example, string $name): bool => str_starts_with($name, 'docs/actions') && ! str_starts_with($example[0], '{{--'), ARRAY_FILTER_USE_BOTH));

it('describes every setting of an action and of a notification', function () {
    $pages = implode("\n", array_filter(docs(), fn (string $page) => preg_match('#^docs/(actions|notifications|components)/#', $page) === 1, ARRAY_FILTER_USE_KEY));
    $classes = array_map(fn (string $file): string => 'Duo\\Actions\\'.basename($file, '.php'), glob(dirname(__DIR__, 2).'/src/Actions/*Action.php'));
    $missing = [];

    foreach ([...$classes, ActionGroup::class, Actions::class, Notification::class] as $class) {
        str_contains($pages, class_basename($class)) || $missing[] = $class;

        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            // What a row of actions shares with other parts of a form is described there.
            $isOwn = $class !== Actions::class || $method->class === $class;

            if ($isOwn && in_array((string) $method->getReturnType(), ['static', 'self', 'never'], true) && ! str_contains((string) $method->getDocComment(), '@internal') && ! preg_match("/(->|`|::){$method->name}(\(|`)/", $pages)) {
                $missing[] = "{$class}::{$method->name}()";
            }
        }
    }

    expect($missing)->toBe([]);
});

// --- Tables

/** @return array<string, array{string, string}> Examples that are settings of a table, columns, filters or bulk actions */
function tableExamples(): array
{
    $found = [];

    foreach (examples('php') as $name => [$code]) {
        if (str_starts_with($name, 'docs/tables') && preg_match('/^(?:use [\w\\\\]+;\s+)*(\$table|[A-Z]\w+::make\()/', $code, $match) === 1 && ! str_starts_with($code, 'StarRating') && ! str_contains($code, 'EmbeddedTable')) {
            $found[$name] = [$code, match (true) {
                $match[1] === '$table' => 'table',
                str_starts_with($name, 'docs/tables/filters.md') => 'filters',
                str_contains($code, 'BulkAction::') => 'bulkActions',
                default => 'columns',
            }];
        }
    }

    return $found;
}

/** Runs code from an example with everything it could need. */
function inTable(string $code, Table $table): mixed
{
    $root = dirname(__DIR__, 2).'/src/';
    $files = [...glob("{$root}Actions/*Action.php"), ...glob("{$root}Tables/*/*{Action,Column,Filter,Stack,Group}.php", GLOB_BRACE), ...glob("{$root}Forms/Components/T*.php")];
    $classes = array_map(fn (string $file): string => 'Duo\\'.str_replace('/', '\\', substr($file, strlen($root), -4)), $files);
    $uses = array_filter([...$classes, TableGroup::class, TableTab::class, Summary::class, PageMode::class, Symbol::class, Client::class, ClientKind::class, Log::class, Http::class, EloquentBuilder::class, Collection::class], fn (string $class): bool => ! str_contains($code, "use {$class};"));

    return eval('use '.implode('; use ', $uses)."; {$code}");
}

it('shows tables that work', function (string $code, string $kind) {
    $this->actingAs(tap((new User)->forceFill(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'x']))->save());
    Gate::before(fn (): bool => true);
    Http::fake(['*' => Http::response(['data' => [['id' => 1, 'name' => 'Ada']], 'total' => 1])]);
    $client = client('Ada', ['balance' => 5, 'born_on' => '1990-04-12', 'visits_at' => now(), 'is_active' => true, 'kind' => 'company', 'notes' => 'a,b', 'languages' => ['Igbo'], 'company' => 'Acme']);
    $client->programs()->create(['name' => 'First', 'sort' => 1]);
    // What belongs to the app in the example.
    View::addNamespace('docs', dirname(__DIR__).'/Fixtures/views');
    View::addNamespace('example', dirname(__DIR__).'/Feature/Tables/views');
    $code = str_replace(["view('clients.balance', ['most' => 5000])", "customView('clients.table')", "'photo'"], ["view('example::cell', ['more' => ''])", "customView('duo::tables.table')", "'company'"], $code);

    $page = table(function (Table $table) use ($code, $kind): Table {
        $table->query(str_contains($code, 'reorderable') ? Program::class : Client::class)->columns([TextColumn::make('id')->primary(), ...$kind === 'columns' ? [] : [TextColumn::make('name'), TextColumn::make('balance')]]);
        $kind === 'table' ? inTable(rtrim($code, "; \n").';', $table) : $table->{$kind}(inTable("return [{$code}];", $table));

        return $table;
    });

    expect($page->html())->toContain('data-duo-table="table"');
    expect(rows(choose($page, 'search', '')))->not->toBeEmpty();

    // Each filter and each order in turn, because their queries only run then.
    preg_match_all("/set\('duoTables\.table\.sort', '([^']+)'\)/", $page->html(), $sorts);
    array_map(fn (string $sort): mixed => choose($page, 'sort', $sort), $sorts[1]);

    foreach (array_keys((array) $page->get('duoTables.table.filters')) as $filter) {
        foreach ([true, '1', 'only', ['from' => '1'], ['from' => '2026-01-01', 'until' => '2026-12-31']] as $value) {
            choose($page, "filters.{$filter}", $value);
        }

        choose($page, "filters.{$filter}", null);
    }

    choose($page, 'search', 'ada');
})->with(fn () => tableExamples());

it('shows a first table that works', function () {
    $folder = storage_path('framework/testing/first-table');
    File::ensureDirectoryExists("{$folder}/livewire");
    File::ensureDirectoryExists("{$folder}/clients");
    File::put("{$folder}/livewire/clients.blade.php", exampleFile('resources/views/livewire/clients.blade.php'));
    File::put("{$folder}/clients/table.blade.php", exampleFile('resources/views/clients/table.blade.php'));
    View::addLocation($folder);

    try {
        class_exists('App\Models\Client') || class_alias(Client::class, 'App\Models\Client');
        eval(exampleFile('app/Livewire/Clients.php'));
        eval(exampleFile('app/Duo/Columns/StarRating.php'));
        client('Bola', ['doctor_id' => doctor('Dr Bello')->id, 'born_on' => '1990-05-02']);
        client('Ada');

        $page = Livewire::test('App\Livewire\Clients')->assertSee('Date of birth')->assertSee('2 May 1990')->assertSee('Dr Bello')->assertSeeInOrder(['Ada', 'Bola']);
        expect(column(choose($page, 'search', 'bola')))->toBe(['Bola'])->and(column(choose($page, 'search', '')))->toBe(['Ada', 'Bola']);

        // A view and a column of your own.
        $own = collect(examples('php'))->first(fn (array $example, string $name) => str_starts_with($name, 'docs/tables') && str_starts_with($example[0], 'StarRating::make('))[0];
        $page = table(fn (Table $table): Table => $table->query(Client::class)->perPage(1)->customView('clients.table')->columns([TextColumn::make('name')->searchable(), TextColumn::make('phone'), ...eval("use App\\Duo\\Columns\\StarRating; return [{$own}];")]));
        expect(shown($page))->toContain('<h3>Bola</h3>', 'Next')->not->toContain('Ada')
            ->and(shown(choose($page, 'page', 2)))->toContain('<h3>Ada</h3>')
            ->and(shown(choose($page, 'search', 'nobody')))->toContain('Nobody found.');
        client('Efe', ['balance' => 2]);
        table(fn (Table $table): Table => $table->query(Client::class)->columns([call_user_func(['App\Duo\Columns\StarRating', 'make'], 'balance')->most(3)]))->assertSee('★★☆');
    } finally {
        File::deleteDirectory($folder);
    }
});

it('describes every setting of a table, its columns and its filters', function () {
    $pages = implode("\n", array_filter(docs(), fn (string $page) => str_starts_with($page, 'docs/tables'), ARRAY_FILTER_USE_KEY));
    $root = dirname(__DIR__, 2).'/src/Tables/';
    $missing = [];

    foreach ([...glob("{$root}*.php"), ...glob("{$root}{Actions,Columns,Components,Filters}/*.php", GLOB_BRACE)] as $file) {
        $class = 'Duo\\Tables\\'.str_replace('/', '\\', substr($file, strlen($root), -4));

        if (! class_exists($class) || in_array(class_basename($class), ['ArrayRecord', 'Guard', 'Tables', 'State', 'LivewireHooks', 'CachedColumnChoices'], true) || enum_exists($class)) {
            continue;
        }

        str_contains($pages, class_basename($class)) || (new ReflectionClass($class))->isAbstract() || $missing[] = $class;

        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->name !== '__call' && str_starts_with($method->class, 'Duo\\Tables') && in_array((string) $method->getReturnType(), ['static', 'self', $class], true) && ! str_contains((string) $method->getDocComment(), '@internal') && ! preg_match("/(->|`|::){$method->name}(\(|`)/", $pages)) {
                $missing[] = class_basename($class)."::{$method->name}()";
            }
        }
    }

    expect($missing)->toBe([]);
});

it('has no dead links between its own pages', function () {
    $root = dirname(__DIR__, 2);
    $slug = fn (string $heading): string => str_replace(' ', '-', preg_replace('/[^\w\- ]/u', '', strtolower(trim($heading))));
    $dead = [];

    foreach ([...docs(), 'ROADMAP.md' => file_get_contents("{$root}/ROADMAP.md"), 'CONTRIBUTING.md' => file_get_contents("{$root}/CONTRIBUTING.md")] as $page => $text) {
        preg_match_all('/\]\((?!https?:|mailto:)([^)\s#]*)(?:#([^)\s]+))?\)/', $text, $links, PREG_SET_ORDER);

        foreach ($links as $link) {
            $target = $link[1] === '' ? "{$root}/{$page}" : dirname("{$root}/{$page}")."/{$link[1]}";

            if (! file_exists($target)) {
                $dead[] = "{$page} -> {$link[0]}";
            } elseif (isset($link[2])) {
                preg_match_all('/^#+ (.+)$/m', (string) file_get_contents($target), $headings);
                in_array($link[2], array_map($slug, $headings[1]), true) || $dead[] = "{$page} -> {$link[0]}";
            }
        }
    }

    expect($dead)->toBe([]);
});
