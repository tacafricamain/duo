<?php

declare(strict_types=1);

use Duo\Support\Icon;
use Duo\Support\Symbol;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

afterEach(fn () => File::deleteDirectory(resource_path('icons/duo')));

const DRAWING = '<svg xmlns="http://www.w3.org/2000/svg" height="24" viewBox="0 -960 960 960" width="24"><path d="M480-80Q3 4 5 6Z"/></svg>';

it('draws every icon it has a name for', function () {
    foreach (Symbol::cases() as $symbol) {
        expect((string) Icon::svg($symbol))->toMatch('/^<svg class="duo-icon" [^>]*aria-hidden="true"><path d="[Mm][^"]+"\/><\/svg>$/');
    }
});

it('takes a name, a case or nothing', function () {
    expect(Blade::render('<x-duo::icon name="check_circle" class="big" />'))->toContain('class="duo-icon big"')
        ->and((string) Icon::svg(Symbol::CheckCircle))->toBe((string) Icon::svg('check_circle'))
        ->and((string) Icon::svg(null))->toBe('');
});

it('says how to add a missing icon', function () {
    Icon::svg('rocket_launch');
})->throws(InvalidArgumentException::class, 'php artisan duo:icon rocket_launch');

it('adds icons to the app', function () {
    Http::preventStrayRequests();
    Http::fake(['cdn.jsdelivr.net/*/rocket.svg' => Http::response(DRAWING), 'cdn.jsdelivr.net/*' => Http::response('', 404)]);

    $this->artisan('duo:icon', ['name' => ['rocket']])->assertSuccessful();
    expect((string) Icon::svg('rocket'))->toContain('M480-80Q3 4 5 6Z');

    $this->artisan('duo:icon', ['name' => ['no_such_icon']])->assertFailed();
    expect(resource_path('icons/duo/no_such_icon.svg'))->not->toBeFile();
});

it('never saves or prints anything but a drawing', function (string $svg) {
    Http::fake(['*' => Http::response($svg)]);

    $this->artisan('duo:icon', ['name' => ['evil']])->assertFailed();
    expect(resource_path('icons/duo/evil.svg'))->not->toBeFile()->and(Icon::read($svg))->toBeNull();
})->with([
    'a script' => str_replace('</svg>', '<script>alert(1)</script></svg>', DRAWING),
    'an event' => str_replace('<path', '<path onload="alert(1)"', DRAWING),
    'a page' => '<html>Not found</html>',
]);

it('refuses names that lead outside the folder', function (string $name) {
    Http::preventStrayRequests();

    $this->artisan('duo:icon', ['name' => [$name]])->assertFailed();
})->with(['../../.env', 'a/b', 'a.b', '']);
