<?php

declare(strict_types=1);

use Duo\Panels\Panel;
use Duo\Panels\PanelRegistry;
use Duo\Panels\Routing\Components;
use Duo\Panels\Routing\Routes;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Workbench\App\Models\User;

/** Someone who can sign in. */
function user(array $with = []): User
{
    static $number = 0;
    $number++;

    return User::query()->forceCreate(['name' => 'Ada Example', 'email' => "ada{$number}@example.com", 'role' => 'admin', 'password' => 'correct horse', 'email_verified_at' => now(), ...$with])->refresh();
}

/**
 * Adds a panel to the running app, as a panel provider would.
 *
 * @param  Closure(Panel): Panel  $describe
 */
function panel(Closure $describe): Panel
{
    $before = array_keys(Panel::all());
    app(PanelRegistry::class)->add(fn (): Panel => $describe(Panel::make('test')->path('test')));
    $panel = array_values(array_diff_key(Panel::all(), array_flip($before)))[0];
    Components::register($panel);
    Routes::register($panel);
    Route::getRoutes()->refreshNameLookups();

    return $panel;
}

/** @return list<string> The texts of the links in the menu, and which one is current */
function menu(TestResponse $page): array
{
    preg_match('/<nav class="duo-nav".*?<\/nav>/s', $page->getContent(), $nav);
    preg_match_all('/<a href="[^"]*"([^>]*)>.*?<\/svg><span>\s*(.*?)\s*(?:<\/span>)/s', $nav[0] ?? '', $links, PREG_SET_ORDER);

    return array_map(fn (array $link): string => (str_contains($link[1], 'aria-current') ? '*' : '').trim(strip_tags($link[2])), $links);
}
