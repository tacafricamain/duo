<?php

declare(strict_types=1);

use Duo\Actions\Action;
use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Notifications\Notification;
use Duo\Panels\Panel;
use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\EditSingleRecord;
use Duo\Panels\Resources\Pages\ListRecords;
use Duo\Panels\Resources\Pages\ManageRecords;
use Duo\Panels\Resources\Pages\RecordPage;
use Duo\Panels\Resources\Pages\ViewRecord;
use Duo\Schemas\Components\Step;
use Duo\Schemas\Components\Wizard;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(fn () => View::addNamespace('test', __DIR__.'/views'));

// --- What happens around saving

test('a page changes the first values and what is saved, and hears of every step', function () {
    resources(['pages' => ['list' => ListRecords::class, 'create' => CreatePerson::class]]);
    CreatePerson::$heard = [];

    open(PersonResource::page('create'))->assertSet('data.phone', '0800')->set('data.name', 'Ada')->call('save')->assertRedirect('/elsewhere');

    expect(CreatePerson::$heard)->toBe(['beforeFill', 'afterFill', 'beforeValidate', 'afterValidate', 'beforeSave Ada!', 'afterSave '.Client::query()->sole()->id])
        ->and(Client::query()->sole()->only('name', 'phone'))->toBe(['name' => 'Ada!', 'phone' => '0800']);
});

test('a page can stop, and then nothing is saved', function () {
    resources(['pages' => ['list' => ListRecords::class, 'create' => StoppingPerson::class]]);

    foreach (['before' => 'Not on Sundays', 'after' => 'Too late'] as $when => $why) {
        $page = open(PersonResource::page('create'))->set('data.name', $when)->call('save')->assertNoRedirect()->assertSet('data.name', $when);
        expect(said($page))->toBe([$why]);
    }

    // A quiet stop.
    expect(said(open(PersonResource::page('create'))->set('data.name', 'quiet')->call('save')->assertNoRedirect()))->toBe([])
        ->and(Client::query()->count())->toBe(0);
});

test('without transactions, what was saved stays', function () {
    resources(['pages' => ['list' => ListRecords::class, 'create' => StoppingPerson::class]], describe: fn (Panel $panel) => $panel->databaseTransactions(false));

    open(PersonResource::page('create'))->set('data.name', 'after')->call('save');
    expect(Client::query()->count())->toBe(1);
});

test('a page can say something else, or nothing', function (mixed $message, array $says) {
    resources(['pages' => ['list' => ListRecords::class, 'edit' => QuietPerson::class]]);
    QuietPerson::$message = $message instanceof Closure ? $message() : $message;

    expect(said(open(PersonResource::page('edit'), ['record' => client('Ada')])->call('save')))->toBe($says);
})->with([
    'words' => ['Well done', ['Well done']],
    'a notification' => [fn () => Notification::make('Saved')->warning(), ['Saved']],
    'nothing' => [null, []],
]);

test('fields can keep their value for the next record', function () {
    resources(['pages' => ['list' => ListRecords::class, 'create' => KeepingPerson::class]]);

    open(PersonResource::page('create'))->set('data', ['name' => 'Ada', 'phone' => '0809'])->call('saveAndStartAnother')->assertSet('data', ['name' => null, 'phone' => '0809']);
});

test('a page without "start another" doesn\'t do that when the browser asks', function () {
    resources(['pages' => ['list' => ListRecords::class, 'create' => OncePerson::class]]);

    open(PersonResource::page('create'))->assertDontSee('Create and start another')->set('data.name', 'Ada')->call('saveAndStartAnother');
    expect(Client::query()->count())->toBe(0);
});

test('a form in steps has its own buttons', function () {
    resources(['form' => fn (Form $form) => $form->schema([Wizard::make('Steps')->schema([Step::make('Name')->schema([TextInput::make('name')->required()]), Step::make('More')->schema([TextInput::make('phone')])])])]);

    $html = $this->get('/test/people/create')->assertOk()->getContent();
    expect(preg_match_all('/<button[^>]*data-duo-step-submit/', $html))->toBe(2)->and($html)->toContain('Next')->toContain('saveAndStartAnother')->not->toContain('duo-form-actions');
});

// --- Kinds of resources

test('a small resource does everything in dialogs', function () {
    resources(['pages' => ['list' => ManageRecords::class], 'table' => fn (Table $table) => $table->columns([TextColumn::make('name')])->rowActions([EditAction::make(), DeleteAction::make()])]);
    $page = open(PersonResource::page('list'));

    press($page, 'create');
    submit($page->set('duoDialogs.0.name', 'Ada'));
    expect(column($page))->toBe(['Ada'])->and(said($page))->toBe(['Client created']);
    $this->get('/test/people/create')->assertNotFound();
});

test('a resource with one record makes it when it is saved', function () {
    resources(['pages' => ['edit' => EditSingleRecord::class]]);

    $this->get('/test/people')->assertOk()->assertSee('<h1>Clients</h1>', false)->assertDontSee('action-delete');
    open(PersonResource::page('edit'))->set('data.name', 'Ada')->call('save')->assertNoRedirect()->set('data.name', 'Ada Obi')->call('save');
    expect(Client::query()->pluck('name')->all())->toBe(['Ada Obi'])->and(menu($this->get('/test/people')))->toBe(['*Clients']);

    Gate::before(fn ($user, string $asked) => $asked === 'update' ? false : null);
    $this->get('/test/people')->assertForbidden();
});

// --- Pages of your own

test('a page of your own gets the record, and links beside it', function () {
    resources(['pages' => ['list' => ListRecords::class, 'view' => ViewRecord::class, 'edit' => EditRecord::class, 'history' => PersonHistory::class], 'recordPages' => ['view', 'edit', 'history']]);
    $ada = client('Ada');

    $page = $this->get("/test/people/{$ada->id}/person-history")->assertOk()->assertSee('<h1>Person history</h1>', false)->assertSee('Record: Ada');
    expect(crumbs($page->getContent()))->toBe(['Clients -> /test/people', "Ada -> /test/people/{$ada->id}", 'Person history'])
        ->and(PersonHistory::getUrl(['record' => $ada]))->toBe(url("/test/people/{$ada->id}/person-history"));

    preg_match('/<nav class="duo-sub-nav".*?<\/nav>/s', $page->getContent(), $nav);
    expect($nav[0])->toContain('Overview')->toContain('Edit')->toContain('<a href="'.url("/test/people/{$ada->id}/person-history").'"  aria-current="page"');

    $this->get('/test/people/999/person-history')->assertNotFound();
    Gate::before(fn ($user, string $asked) => $asked === 'view' ? false : null);
    $this->get("/test/people/{$ada->id}/person-history")->assertForbidden();
});

test('a table on a page of your own keeps the buttons of the page', function () {
    resources(['pages' => ['list' => ListRecords::class, 'edit' => EditWithTable::class]]);

    $this->get('/test/people/'.client('Ada')->id.'/edit')->assertOk()->assertSee('action-delete')->assertSee('No doctors yet');
});

test('a page that Duo made for every resource can\'t guess which one you mean', function () {
    resources(resources: [PersonResource::class, OtherPersonResource::class]);

    expect(fn () => ListRecords::getUrl())->toThrow(LogicException::class, "PersonResource::getUrl('list')")
        ->and(fn () => EditSingleRecord::getUrl())->toThrow(LogicException::class, 'no resource has')
        ->and(fn () => PersonResource::getUrl('nothing'))->toThrow(LogicException::class, 'It has: list, create, edit.');
});

test('a button of one resource can\'t be pressed on another', function () {
    $greeted = 0;
    $hello = Action::make('hello')->authorize(true)->action(function () use (&$greeted): void {
        $greeted++;
    });
    resources(['table' => fn (Table $table) => $table->columns([TextColumn::make('name')])->rowActions([clone $hello])], [PersonResource::class, OtherPersonResource::class]);
    client('Ada');
    [$first, $second] = [open(PersonResource::page('list')), open(OtherPersonResource::page('list'))];
    preg_match("/callDuoAction\(([^\"]*)\)/", html($first), $found);
    $button = array_map(fn (string $value): string => trim($value, "' "), explode(',', html_entity_decode($found[1], ENT_QUOTES)));

    $first->call('callDuoAction', ...$button);
    expect($greeted)->toBe(1);
    $second->call('callDuoAction', ...$button);
    expect($greeted)->toBe(1);
});

class CreatePerson extends CreateRecord
{
    /** @var list<string> */
    public static array $heard = [];

    protected function getFirstValues(): array
    {
        return ['phone' => '0800'];
    }

    protected function beforeFill(): void
    {
        self::$heard[] = 'beforeFill';
    }

    protected function afterFill(): void
    {
        self::$heard[] = 'afterFill';
    }

    protected function beforeValidate(): void
    {
        self::$heard[] = 'beforeValidate';
    }

    protected function afterValidate(): void
    {
        self::$heard[] = 'afterValidate';
    }

    protected function changeData(array $data): array
    {
        return [...$data, 'name' => $data['name'].'!'];
    }

    protected function beforeSave(array $data): void
    {
        self::$heard[] = "beforeSave {$data['name']}";
    }

    protected function afterSave(array $data): void
    {
        self::$heard[] = "afterSave {$this->record->getKey()}";
    }

    protected function getRedirectUrl(): ?string
    {
        return '/elsewhere';
    }
}

class StoppingPerson extends CreateRecord
{
    protected function beforeSave(array $data): void
    {
        $data['name'] === 'before' && $this->fail('Not on Sundays');
        $data['name'] === 'quiet' && $this->halt();
    }

    protected function afterSave(array $data): void
    {
        $this->fail('Too late');
    }
}

class QuietPerson extends EditRecord
{
    public static string|Notification|null $message = null;

    protected function getSavedMessage(): string|Notification|null
    {
        return self::$message;
    }
}

class KeepingPerson extends CreateRecord
{
    protected function getKeptFields(): array
    {
        return ['phone'];
    }
}

class OncePerson extends CreateRecord
{
    protected static bool $startsAnother = false;
}

/** @extends RecordPage<Client> */
class PersonHistory extends RecordPage
{
    protected static string $view = 'test::record';

    protected function getViewData(): array
    {
        return ['name' => $this->record->name];
    }
}

class EditWithTable extends EditRecord
{
    use WithTables;

    protected function doctors(Table $table): Table
    {
        return $table->query(Doctor::class)->columns([TextColumn::make('name')]);
    }
}

class OtherPersonResource extends PersonResource
{
    protected static string $slug = 'others';
}
