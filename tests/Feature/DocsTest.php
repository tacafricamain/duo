<?php

declare(strict_types=1);

use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\ViewField;
use Duo\Forms\Form;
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
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rules\Unique;
use Livewire\Livewire;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/Forms/helpers.php';

uses(RefreshDatabase::class);

/** @return array<string, string> path => contents */
function docs(): array
{
    $root = dirname(__DIR__, 2);

    return collect([...glob("{$root}/docs/*.md"), ...glob("{$root}/docs/components/*.md"), ...glob("{$root}/docs/panels/*.md"), ...glob("{$root}/docs/forms/*.md"), "{$root}/README.md"])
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
        'states' => ['Lagos' => 'Lagos'], 'doctors' => collect([1 => 'Dr Bello']), 'search' => '', 'adding' => false, 'deleting' => null, 'slot' => 'Content', 'heading' => 'Reports', 'breadcrumbs' => [], 'total' => 5,
    ]);

    expect(ob_get_level())->toBe($level)->and($html)->not->toContain('<x-')->not->toContain('</x-');
    // Those about forms need a form, and have their own tests below.
})->with(array_filter(examples('blade'), fn (string $name) => ! str_starts_with($name, 'docs/forms'), ARRAY_FILTER_USE_KEY));

it('shows PHP examples without mistakes', function (string $php) {
    // Lines from the middle of a class or a method are fine inside one.
    $code = match (true) {
        str_contains($php, 'namespace ') => $php,
        // Fields and layouts, and settings of a form.
        preg_match('/^[A-Z]\w+::make\(.*,$/s', trim($php)) === 1 => "[{$php}];",
        str_starts_with($php, '$form') => rtrim($php, "; \n").';',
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
    $pages = implode("\n", array_filter(docs(), fn (string $page) => str_starts_with($page, 'docs/forms') || $page === 'docs/panels/panels.md', ARRAY_FILTER_USE_KEY));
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
