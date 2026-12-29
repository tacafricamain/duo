<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Panels\Pages\Page;
use Duo\Panels\Panel;
use Duo\Schemas\Defaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Workbench\App\Admin\Pages\Clients;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

final class ClosedPage extends Page
{
    protected static string $view = 'workbench::admin.plain';

    public static bool $isOpen = true;

    public static int $ran = 0;

    public static function canAccess(): bool
    {
        return self::$isOpen;
    }

    protected function getActions(): array
    {
        return [Action::make('go')->action(fn () => self::$ran++)];
    }
}

final class ClashingPage extends Page
{
    protected static string $view = 'workbench::admin.plain';

    protected function view(Action $action): Action
    {
        return $action->action(fn () => null);
    }
}

beforeEach(fn () => Panel::get('admin')->use());

it('shows the actions of a page beside its title', function () {
    $this->actingAs(user())->get('/admin/clients')->assertOk()
        ->assertSeeInOrder(['<h1>Clients</h1>', 'duo-heading-end', 'Remind me', 'New client'], false);
});

it('opens a dialog of a page from its address', function () {
    $client = (new Client)->forceFill(['name' => 'Ada Obi']);
    $client->save();

    $this->actingAs(user())->get("/admin/clients?action=editClient&record={$client->id}")->assertOk()->assertSee('Edit client')->assertSee('data-duo-shown', false);
    $this->get('/admin/clients')->assertOk()->assertDontSee('id="duo-dialog-', false);
});

it('checks who may open the page again when a button is pressed', function () {
    $this->actingAs(user());
    ClosedPage::$isOpen = true;
    $page = Livewire::test(ClosedPage::class);
    $page->call('callDuoAction', 'go');
    expect(ClosedPage::$ran)->toBe(1);

    ClosedPage::$isOpen = false;
    $page->call('callDuoAction', 'go')->assertForbidden();
    expect(ClosedPage::$ran)->toBe(1);
});

it('says so if a property has the name of an action', function () {
    Livewire::actingAs(user())->test(ClashingPage::class)->call('callDuoAction', 'view');
})->throws(LogicException::class, 'can\'t be an action, because there is a property $view');

it('sends a message to the bell of a panel', function () {
    $this->actingAs($user = user());
    Livewire::test(Clients::class)->call('callDuoAction', 'remind')->assertDispatched('duo-snackbar', message: 'It is behind the bell');
    expect($user->notifications()->sole()->data['action'][0])->toBe(['label' => 'Open the list', 'url' => Clients::getUrl()]);
});

it('stays in the panel after a redirect, if pages open without reloading', function () {
    expect(app(Defaults::class)->navigates)->toBe(Panel::get('admin')->isSpa());
    panel(fn (Panel $panel) => $panel->id('spa')->path('spa')->spa())->use();
    expect(app(Defaults::class)->navigates)->toBeTrue();
    panel(fn (Panel $panel) => $panel->id('old')->path('old')->spa(false))->use();
    expect(app(Defaults::class)->navigates)->toBeFalse();
});

it('is checked by duo:doctor', function () {
    $this->artisan('duo:doctor')->expectsOutputToContain('admin: there is a table for notifications')->doesntExpectOutputToContain('make:notifications-table');
    Schema::drop('notifications');
    $this->artisan('duo:doctor')->expectsOutputToContain('make:notifications-table')->assertFailed();
});
