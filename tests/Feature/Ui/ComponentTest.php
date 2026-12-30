<?php

declare(strict_types=1);

use Duo\Support\Assets;
use Duo\Support\Icon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

it('passes your own attributes and classes on', function () {
    expect(Blade::render('<x-duo::button wire:click="save" class="mine" data-x="1">Save</x-duo::button>'))
        ->toContain('wire:click="save"')->toContain('duo-button is-filled mine')->toContain('data-x="1"')->toContain('type="button"');
});

it('disables links as well as buttons', function () {
    expect(Blade::render('<x-duo::button href="/x" disabled>Go</x-duo::button>'))->toContain('aria-disabled="true"')->not->toContain('href')
        ->and(Blade::render('<x-duo::button disabled>Go</x-duo::button>'))->toContain(' disabled');
});

it('keeps a meter inside its limits', function (int|float $value, int|float $min, int|float $max, string $width) {
    expect(Blade::render('<x-duo::meter label="M" :$value :$min :$max />', compact('value', 'min', 'max')))->toContain("--duo-value: {$width}%");
})->with([[50, 0, 200, '25'], [300, 0, 200, '100'], [-5, 0, 10, '0'], [1, 5, 5, '0'], [37, 35, 40, '40']]);

it('puts a form around a dialog that submits', function () {
    $livewire = Blade::render('<x-duo::dialog title="T" open wire:submit="save" wire:close="shut">x</x-duo::dialog>');
    expect($livewire)->toContain('data-duo-shown')->toContain('<form wire:submit="save">')->toMatch('/<dialog [^>]*wire:close="shut"/')->not->toContain('_token');

    expect(Blade::render('<x-duo::dialog title="T" method="post" action="/x">x</x-duo::dialog>'))->toContain('name="_token"')->not->toContain('data-duo-shown')
        ->and(Blade::render('<x-duo::dialog title="T">x</x-duo::dialog>'))->not->toContain('<form');
});

it('marks the current page and the section it is in', function (string $visited, string $href, bool $current) {
    Route::get('{any?}', fn () => Blade::render("<x-duo::nav-item href=\"{$href}\" icon=\"home\">N</x-duo::nav-item>"))->where('any', '.*');

    $response = $this->get($visited)->assertOk();
    $current ? $response->assertSee('aria-current="page"', false) : $response->assertDontSee('aria-current', false);
})->with([
    ['/clients', '/clients', true],
    ['/clients/5/edit', '/clients', true],
    ['/clients?page=2', '/clients', true],
    ['/clients-old', '/clients', false],
    ['/', '/', true],
    ['/clients', '/', false],
    ['/clients', 'http://localhost/clients', true],
    ['/clients', 'https://example.com/clients', false],
]);

it('uses the solid icon for the current page', function () {
    expect(Blade::render('<x-duo::nav-item href="/x" icon="home" active>N</x-duo::nav-item>'))
        ->toContain((string) Icon::svg('home-fill'))
        ->and(Blade::render('<x-duo::nav-item href="/x" icon="login" active>N</x-duo::nav-item>'))->toContain((string) Icon::svg('login'));
});

it('shows the breadcrumbs of a page above its title', function () {
    expect(Blade::render('<x-duo::page title="Ngozi" :breadcrumbs="[\'Clients\' => \'/clients\', \'Ngozi\' => null]">x</x-duo::page>'))
        ->toMatch('/<nav.*href="\/clients".*aria-current="page".*<h1>Ngozi<\/h1>/s');
});

it('has an arrow between all breadcrumbs, also after one that isn\'t a link', function () {
    expect(substr_count(Blade::render('<x-duo::breadcrumbs :items="[\'Clients\' => \'/clients\', \'Ngozi\' => null, \'Edit\' => null]" />'), '<svg'))->toBe(2);
});

it('counts pages with and without a total', function () {
    $render = fn (object $pages) => trim(preg_replace('/\s+/', ' ', strip_tags(Blade::render('<x-duo::pagination :$pages />', compact('pages')))));

    expect($render(new LengthAwarePaginator(range(1, 10), 1250, 10, 2)))->toBe('11–20 of 1,250')
        ->and($render(new LengthAwarePaginator([], 0, 10)))->toBe('0–0 of 0')
        ->and($render(new Paginator(range(1, 11), 10)))->toBe('1–10');
});

it('sets the language and direction of the page', function () {
    app()->setLocale('ar');
    expect(Blade::render('<x-duo::document title="T">x</x-duo::document>'))->toContain('lang="ar" dir="rtl"');

    app()->setLocale('en_GB');
    expect(Blade::render('<x-duo::document title="T">x</x-duo::document>'))->toContain('lang="en-GB" dir="ltr"');
});

it('prints your colours only when they differ from the default', function () {
    expect((string) Assets::head())->not->toContain('<style');

    config(['duo.color' => '#146c2e']);
    expect((string) Assets::head())->toContain('--duo-primary:light-dark(#146c2e,')
        ->and((string) Assets::head('#7c3aed'))->toContain('--duo-primary:light-dark(#7c3aed,');
});

it('works with a content security policy', function () {
    Vite::useCspNonce('abc123');
    config(['duo.color' => '#146c2e']);

    expect(preg_match_all('/<(link|style|script)\b/', (string) Assets::head()))->toBe(4)
        ->and(substr_count((string) Assets::head(), 'nonce="abc123"'))->toBe(4);
});

it('says what to do when the assets are missing', fn () => Assets::url('nothing.css'))
    ->throws(RuntimeException::class, 'vendor:publish --tag=duo-assets');

it('has a translation for every text it uses', function () {
    $views = implode('', array_map(file_get_contents(...), glob(dirname(__DIR__, 3).'/resources/views/components/*.blade.php')));
    preg_match_all("/'duo::ui\.([a-z_]+)'/", $views, $used);
    $texts = require dirname(__DIR__, 3).'/resources/lang/en/ui.php';

    expect(array_diff($used[1], array_keys($texts)))->toBe([]);
});
