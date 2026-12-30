<?php

declare(strict_types=1);

use Duo\Actions\CreateAction;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\ListRecords;
use Duo\Panels\Resources\Pages\ViewRecord;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Workbench\App\Models\Client;
use Workbench\App\Models\Program;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

const ALL_PAGES = ['list' => ListRecords::class, 'create' => CreateRecord::class, 'edit' => EditRecord::class, 'view' => ViewRecord::class];

test('one class gives a list, and pages to add and change a record', function () {
    resources();
    $ada = client('Ada');

    expect(menu($page = $this->get('/test/people')))->toBe(['*Clients']);
    $page->assertOk()->assertSee('<title>Clients · ', false)->assertSee('<h1>Clients</h1>', false)->assertSee('Ada')
        ->assertSee('href="'.url('/test/people/create').'"', false)->assertSee('New client')
        ->assertSee('<a class="duo-row-link" href="'.url("/test/people/{$ada->id}/edit").'">', false);

    $this->get('/test/people/create')->assertOk()->assertSee('<h1>New client</h1>', false)->assertSee('wire:model="data.name"', false)->assertSee('Create and start another')->assertSee('Cancel');
    $this->get("/test/people/{$ada->id}/edit")->assertOk()->assertSee('<h1>Edit Ada</h1>', false)->assertSee('wire:model="data.name"', false)->assertSee('>Save<', false);
    $this->get("/test/people/{$ada->id}")->assertNotFound();
});

test('a new record is saved, and then people see it in the list', function () {
    resources();

    $page = open(PersonResource::page('create'))->call('save')->assertHasErrors('data.name');
    $page->set('data.name', 'Ada')->set('data.phone', '0800')->call('save')->assertHasNoErrors()->assertRedirect(url('/test/people'));

    expect(Client::query()->sole()->only('name', 'phone'))->toBe(['name' => 'Ada', 'phone' => '0800']);
    $this->get('/test/people')->assertSee('Client created');
});

test('after a new record people can start the next one', function () {
    resources();
    $page = open(PersonResource::page('create'))->set('data.name', 'Ada')->call('saveAndStartAnother')->assertNoRedirect()->assertSet('data.name', null);
    expect(said($page))->toBe(['Client created']);

    $page->set('data.name', 'Bola')->call('save');
    expect(Client::query()->orderBy('id')->pluck('name')->all())->toBe(['Ada', 'Bola']);
});

test('a record is changed, and people stay on the page', function () {
    resources();
    $ada = client('Ada', ['phone' => '0800']);

    $page = open(PersonResource::page('edit'), ['record' => $ada])->assertSet('data', ['name' => 'Ada', 'phone' => '0800'])
        ->set('data.name', 'Ada Obi')->call('save')->assertHasNoErrors()->assertNoRedirect()->assertSee('Edit Ada Obi');

    expect(said($page))->toBe(['Changes saved'])->and($ada->refresh()->name)->toBe('Ada Obi');
});

test('a page to view a record shows the form, and nothing in it can be changed', function () {
    resources(['pages' => ALL_PAGES]);
    $ada = client('Ada', ['phone' => '0800']);

    $this->get("/test/people/{$ada->id}")->assertOk()->assertSee('<h1>Ada</h1>', false)->assertSee('href="'.url("/test/people/{$ada->id}/edit").'"', false)->assertSee('Phone')->assertDontSee('wire:submit', false);
    $page = open(PersonResource::page('view'), ['record' => $ada])->set('data.name', 'Someone else');
    expect($page->get('data.name'))->toBe('Ada')->and($ada->refresh()->name)->toBe('Ada');

    // The list and a new record lead there too.
    $this->get('/test/people')->assertSee('<a class="duo-row-link" href="'.url("/test/people/{$ada->id}").'">', false);
    open(PersonResource::page('create'))->set('data.name', 'Bola')->call('save')->assertRedirect(url('/test/people/'.Client::query()->max('id')));
});

test('breadcrumbs say where someone is', function () {
    resources(['pages' => ALL_PAGES]);
    $id = client('Ada')->id;

    expect(crumbs($this->get('/test/people')->getContent()))->toBe([])
        ->and(crumbs($this->get('/test/people/create')->getContent()))->toBe(['Clients -> /test/people', 'New client'])
        ->and(crumbs($this->get("/test/people/{$id}")->getContent()))->toBe(['Clients -> /test/people', 'Ada'])
        ->and(crumbs($this->get("/test/people/{$id}/edit")->getContent()))->toBe(['Clients -> /test/people', "Ada -> /test/people/{$id}", 'Edit']);
});

test('nobody reaches a record that query() leaves out', function () {
    resources(['pages' => ALL_PAGES, 'query' => fn (Builder $query) => $query->where('is_active', true)]);
    $ada = client('Ada');
    $bola = client('Bola', ['is_active' => false]);

    $this->get('/test/people')->assertSee('Ada')->assertDontSee('Bola');
    $this->get("/test/people/{$bola->id}")->assertNotFound();
    $this->get("/test/people/{$bola->id}/edit")->assertNotFound();
    open(PersonResource::page('edit'), ['record' => $bola])->assertNotFound();

    // Also if it is left out while the page is open.
    $page = open(PersonResource::page('edit'), ['record' => $ada])->set('data.name', 'Changed');
    $ada->forceFill(['is_active' => false])->save();
    $page->call('save')->assertNotFound();
    expect($ada->refresh()->name)->toBe('Ada');
});

test('an address that can not be a key is not found', function (string $key) {
    resources();
    $this->get("/test/people/{$key}/edit")->assertNotFound();
})->with(['abc', '999999', '1e5', '99999999999999999999999', '-1', '0x1']);

test('the browser can not say which record a page is about', function () {
    resources();
    $page = open(PersonResource::page('edit'), ['record' => client('Ada')]);

    expect(fn () => $page->set('duoRecordKey', (string) client('Bola')->id))->toThrow(Exception::class, 'Cannot update locked property');
});

test('the policy decides about every page and every button', function (string $ability, array $hidden) {
    resources(['pages' => ALL_PAGES, 'table' => fn (Table $table) => $table->columns([TextColumn::make('name')])->rowActions([EditAction::make(), DeleteAction::make()], inline: true)]);
    $ada = client('Ada');
    Gate::before(fn ($user, string $asked) => $asked === $ability ? false : null);
    $opens = fn (string $path): bool => $this->get("/test/people{$path}")->isOk();

    expect(array_keys(array_filter(['list' => ! $opens(''), 'create' => ! $opens('/create'), 'view' => ! $opens("/{$ada->id}"), 'edit' => ! $opens("/{$ada->id}/edit")])))->toBe($hidden);

    if ($ability === 'viewAny') {
        expect(menu($this->get('/test/people/create')))->toBe([]);

        return;
    }

    $list = $this->get('/test/people')->getContent();
    $row = $ability === 'view' ? '/edit' : '';
    expect(str_contains($list, '>New client<'))->toBe($ability !== 'create')
        ->and(str_contains($list, 'wire:key="action-edit"'))->toBe($ability !== 'update')
        ->and(str_contains($list, 'wire:key="action-delete"'))->toBe($ability !== 'delete')
        ->and($list)->toContain('<a class="duo-row-link" href="'.url("/test/people/{$ada->id}{$row}").'">');
})->with([
    'viewAny' => ['viewAny', ['list']],
    'create' => ['create', ['create']],
    'view' => ['view', ['view']],
    'update' => ['update', ['edit']],
    'delete' => ['delete', []],
]);

test('the policy is asked again for every request of a page', function () {
    resources();
    $ada = client('Ada');
    $page = open(PersonResource::page('edit'), ['record' => $ada])->set('data.name', 'Changed');

    Gate::before(fn ($user, string $asked) => $asked === 'update' ? false : null);
    $page->call('save')->assertForbidden();
    expect($ada->refresh()->name)->toBe('Ada');
});

test('canAccess() closes all pages, whatever the policy says', function () {
    resources(['canAccess' => false]);
    $ada = client('Ada');

    foreach (['', '/create', "/{$ada->id}/edit"] as $path) {
        $this->get("/test/people{$path}")->assertForbidden();
    }

    expect(PersonResource::isAllowed())->toBeFalse();
});

test('deleting on the page of a record leads to the list, where it can be undone', function () {
    resources();
    $ada = client('Ada');
    $page = open(PersonResource::page('edit'), ['record' => $ada]);

    press($page, 'delete');
    submit($page)->assertRedirect(url('/test/people'));
    expect($ada->refresh()->trashed())->toBeTrue();
    $this->get('/test/people')->assertDontSee('>Ada<', false)->assertSee('Client deleted');
});

test('deleted records only open if the resource says so', function (bool $finds) {
    resources(['findsDeleted' => $finds, 'table' => fn (Table $table) => $table->columns([TextColumn::make('name')])->filters([TrashedFilter::make()])->rowActions([EditAction::make()])]);
    $ada = client('Ada');
    $ada->delete();
    $list = $this->get('/test/people?filters[deleted]=with')->assertSee('Ada')->getContent();
    $page = $this->get("/test/people/{$ada->id}/edit");

    expect(str_contains($list, "/test/people/{$ada->id}/edit"))->toBe($finds)->and($page->isOk())->toBe($finds);
    $finds ? $page->assertSee('Restore')->assertDontSee('action-delete') : $page->assertNotFound();
})->with([true, false]);

test('without a page for it, a button opens a dialog with the same form', function () {
    resources(['pages' => ['list' => ListRecords::class], 'table' => fn (Table $table) => $table->columns([TextColumn::make('name')])->topActions([CreateAction::make()])->rowActions([EditAction::make()])]);
    $page = open(PersonResource::page('list'));

    press($page, 'create');
    $page->set('duoDialogs.0.name', '')->tap(fn ($page) => submit($page))->assertHasErrors('duoDialogs.0.name');
    submit($page->set('duoDialogs.0.name', 'Ada'));
    expect(column($page))->toBe(['Ada']);

    press($page, 'edit');
    submit($page->set('duoDialogs.0.name', 'Ada Obi'));
    expect(column($page))->toBe(['Ada Obi'])->and($page->html())->toContain('duo-row-link');
});

test('a panel says where people go after saving', function () {
    resources(['pages' => ALL_PAGES], describe: fn (Panel $panel) => $panel->resourceCreatePageRedirect('edit')->resourceEditPageRedirect('list'));

    open(PersonResource::page('create'))->set('data.name', 'Ada')->call('save')->assertRedirect(url('/test/people/'.($id = Client::query()->sole()->id).'/edit'));
    open(PersonResource::page('edit'), ['record' => (string) $id])->set('data.name', 'Bola')->call('save')->assertRedirect(url('/test/people'));
    expect(fn () => Panel::make('x')->resourceCreatePageRedirect('home'))->toThrow(InvalidArgumentException::class, 'not to "home"');
});

test('previous and next follow the list as someone saw it', function () {
    resources(['browsesRecords' => true]);
    [$ada, $bola, $chidi] = [client('Ada'), client('Bola'), client('Chidi')];
    $edit = fn (Client $client): string => url("/test/people/{$client->id}/edit");
    $page = fn (Client $client): string => $this->get($edit($client))->assertOk()->getContent();

    // Nobody came from a list.
    expect($page($bola))->not->toContain('action-next');

    $this->get('/test/people?sort=-name');
    expect($page($bola))->toContain('href="'.$edit($chidi).'"')->toContain('href="'.$edit($ada).'"')->toContain('Previous client')
        ->and(buttons(open(PersonResource::page('edit'), ['record' => $chidi]), 'previous')[0])->toContain('disabled');
});

test('two resources can not have the same address', function () {
    expect(fn () => resources(resources: [PersonResource::class, SamePersonResource::class]))->toThrow(LogicException::class, 'have the same address, "/people"');
});

final class SamePersonResource extends PersonResource {}

test('a resource without a policy says what to do', function () {
    resources(resources: [ProgramResource::class]);

    expect(fn () => $this->withoutExceptionHandling()->get('/test/programs'))->toThrow(LogicException::class, 'needsPolicy = false');

    ProgramResource::$needs = false;
    $this->get('/test/programs')->assertOk()->assertSee('New program')->assertSee('No programs yet');
});

final class ProgramResource extends Duo\Panels\Resources\Resource
{
    protected static string $model = Program::class;

    public static bool $needs = true;

    public static function needsPolicy(): bool
    {
        return self::$needs;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')])->rowActions([EditAction::make(), DeleteAction::make()]);
    }
}
