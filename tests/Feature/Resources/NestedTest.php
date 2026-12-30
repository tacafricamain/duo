<?php

declare(strict_types=1);

use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Pages\ManageRecords;
use Duo\Panels\Resources\Resource;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Exceptions\MethodNotFoundException;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Program;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

class MedicResource extends Resource
{
    protected static string $model = Doctor::class;

    protected static string $slug = 'medics';

    protected static bool $needsPolicy = false;

    public static function form(Form $form): Form
    {
        return $form->schema([TextInput::make('name')->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')]);
    }

    public static function getRecordPages(): array
    {
        return ['edit', PatientResource::class];
    }
}

/** The clients of one doctor. */
class PatientResource extends Resource
{
    protected static string $model = Client::class;

    protected static string $parent = MedicResource::class;

    protected static string $relationship = 'clients';

    protected static string $slug = 'patients';

    protected static string $label = 'patient';

    public static function form(Form $form): Form
    {
        return $form->schema([TextInput::make('name')->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')]);
    }
}

/** The programs of one client of one doctor: a relationship with a table in between. */
class PatientProgramResource extends Resource
{
    protected static string $model = Program::class;

    protected static string $parent = PatientResource::class;

    protected static string $slug = 'programs';

    protected static bool $needsPolicy = false;

    public static function getPages(): array
    {
        return ['list' => ManageRecords::class];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([TextInput::make('name')->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')])->rowActions([EditAction::make()]);
    }
}

beforeEach(function (): void {
    resources(resources: [MedicResource::class, PatientResource::class, PatientProgramResource::class]);
    $this->ada = doctor('Dr Obi', 'Eyes');
    $this->tunde = doctor('Dr Bello', 'Heart');
    $this->mine = client('Zainab', ['doctor_id' => $this->ada->id]);
    $this->other = client('Yusuf', ['doctor_id' => $this->tunde->id]);
});

test('a resource inside another has only the records of that one', function () {
    $list = "/test/medics/{$this->ada->id}/patients";
    $page = $this->get($list)->assertOk()->assertSee('Zainab')->assertDontSee('Yusuf')->assertSee('href="'.url("{$list}/create").'"', false)->assertSee('href="'.url("{$list}/{$this->mine->id}/edit").'"', false);

    expect(menu($page))->toBe(['*Doctors'])
        ->and(crumbs($page->getContent()))->toBe(['Doctors -> /test/medics', "Dr Obi -> /test/medics/{$this->ada->id}/edit", 'Patients']);

    $this->get("{$list}/{$this->mine->id}/edit")->assertOk();
    // Someone else's.
    $this->get("{$list}/{$this->other->id}/edit")->assertNotFound();
    $this->get('/test/medics/999/patients')->assertNotFound();
});

test('a new record belongs to the one it was made under', function () {
    $address = ['doctor' => (string) $this->ada->id];

    open(PatientResource::page('create'), $address)->set('data.name', 'Bisi')->call('save')->assertRedirect(url("/test/medics/{$this->ada->id}/patients"));
    open(PatientResource::page('create'), $address)->set('data.name', 'Chi')->call('saveAndStartAnother')->set('data.name', 'Didi')->call('save');
    expect($this->ada->clients()->orderBy('id')->pluck('name')->all())->toBe(['Zainab', 'Bisi', 'Chi', 'Didi']);
});

test('the browser can not move a page to another parent', function () {
    $page = open(PatientResource::page('create'), ['doctor' => (string) $this->ada->id]);

    expect(fn () => $page->set('duoParentKeys', ['doctor' => (string) $this->tunde->id]))->toThrow(Exception::class, 'Cannot update locked property');
});

test('the parent has to be one that this user may see', function () {
    Gate::before(fn ($user, string $asked, array $about) => $asked === 'view' && ($about[0] ?? null)?->is($this->mine) ? false : null);

    $this->get("/test/medics/{$this->ada->id}/patients")->assertOk();
    $this->get("/test/medics/{$this->ada->id}/patients/{$this->mine->id}/programs")->assertForbidden();
});

test('two levels deep, over a table in between', function () {
    $list = "/test/medics/{$this->ada->id}/patients/{$this->mine->id}/programs";
    Program::query()->create(['name' => 'Someone else\'s']);

    $this->get($list)->assertOk()->assertDontSee('Someone else');
    $this->get("/test/medics/{$this->tunde->id}/patients/{$this->mine->id}/programs")->assertNotFound();

    $page = open(PatientProgramResource::page('list'), ['doctor' => (string) $this->ada->id, 'client' => (string) $this->mine->id]);
    press($page, 'create');
    submit($page->set('duoDialogs.0.name', 'Fitness'));

    expect(column($page))->toBe(['Fitness'])->and($this->mine->programs()->pluck('name')->all())->toBe(['Fitness'])
        ->and(crumbs($this->get($list)->getContent()))->toBe(['Doctors -> /test/medics', "Dr Obi -> /test/medics/{$this->ada->id}/edit", "Patients -> /test/medics/{$this->ada->id}/patients", "Zainab -> /test/medics/{$this->ada->id}/patients/{$this->mine->id}/edit", 'Programs']);
});

test('the pages about the parent are beside the list', function () {
    $links = function (string $path): array {
        preg_match('/<nav class="duo-sub-nav".*?<\/nav>/s', $this->get($path)->assertOk()->getContent(), $nav);
        preg_match_all('/<a href="([^"]*)"([^>]*)>/', $nav[0], $found, PREG_SET_ORDER);

        return array_map(fn (array $link): string => (str_contains($link[2], 'aria-current') ? '*' : '').parse_url($link[1], PHP_URL_PATH), $found);
    };
    $of = "/test/medics/{$this->ada->id}";

    expect($links("{$of}/edit"))->toBe(["*{$of}/edit", "{$of}/patients"])->and($links("{$of}/patients"))->toBe(["{$of}/edit", "*{$of}/patients"]);
});

test('the browser can\'t say which parent it is about', function () {
    open(PatientResource::page('list'), ['doctor' => (string) $this->ada->id])->call('takeAddress', ['doctor' => (string) $this->tunde->id]);
})->throws(MethodNotFoundException::class);
