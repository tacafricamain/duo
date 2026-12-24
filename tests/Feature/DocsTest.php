<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;

/** @return array<string, string> path => contents */
function docs(): array
{
    $root = dirname(__DIR__, 2);

    return collect([...glob("{$root}/docs/*.md"), ...glob("{$root}/docs/components/*.md"), "{$root}/README.md"])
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
        'states' => ['Lagos' => 'Lagos'], 'doctors' => collect([1 => 'Dr Bello']), 'search' => '', 'adding' => false, 'deleting' => null, 'slot' => 'Content',
    ]);

    expect(ob_get_level())->toBe($level)->and($html)->not->toContain('<x-')->not->toContain('</x-');
})->with(examples('blade'));

it('shows PHP examples without mistakes', function (string $php) {
    // Lines from the middle of a method are fine inside a function.
    $code = str_contains($php, 'namespace ') || ! preg_match('/^(return redirect|\$this->)/m', $php) ? $php : "function () { {$php} };";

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
