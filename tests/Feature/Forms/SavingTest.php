<?php

declare(strict_types=1);

use Duo\Forms\Components\CheckboxList;
use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\DateTimePicker;
use Duo\Forms\Components\Hidden;
use Duo\Forms\Components\Radio;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\Toggle;
use Duo\Forms\Components\ToggleButtons;
use Duo\Forms\Form;
use Duo\Schemas\Components\Group;
use Duo\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Workbench\App\ClientKind;
use Workbench\App\Models\Address;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;
use Workbench\App\Models\Program;
use Workbench\App\Models\Tag;
use Workbench\App\Models\Warning;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->bello = Doctor::query()->create(['name' => 'Dr Bello']);
    $this->adeyemi = Doctor::query()->create(['name' => 'Dr Adeyemi']);
    $this->gone = Doctor::query()->create(['name' => 'Dr Gone', 'is_working' => false]);
    $this->programs = collect(['Talking', 'Walking', 'Secret'])->map(fn (string $name) => Program::query()->create(['name' => $name]));
    $this->tags = collect(['New', 'Urgent'])->map(fn (string $name) => Tag::query()->create(['name' => $name]));
});

function clientForm(Client|string $model): Closure
{
    return fn (Form $form): Form => $form->model($model)->schema([
        TextInput::make('name')->required(),
        ToggleButtons::make('kind')->options(ClientKind::class)->default('person')->required(),
        TextInput::make('company')->visibleWhen('kind', 'company'),
        Select::make('doctor')->relationship('doctor', 'name', fn (Builder $query) => $query->where('is_working', true)),
        DatePicker::make('born_on'), DateTimePicker::make('visits_at'),
        Toggle::make('is_active')->default(true),
        Radio::make('wants_mail')->yesNo(),
        CheckboxList::make('programs')->relationship('programs', 'name', fn (Builder $query) => $query->where('name', '!=', 'Secret'))->pivotData(fn (int $key): array => ['added_by' => "form {$key}"]),
        Select::make('tags')->relationship('tags')->multiple(),
        Section::make('Address')->relationship('address')->schema([TextInput::make('street'), TextInput::make('city')->required()]),
        Group::make()->relationship('warning', fn (array $state): bool => filled($state['text'] ?? null))->schema([TextInput::make('text')]),
        TextInput::make('settings.colour'),
        CheckboxList::make('languages')->options(['en' => 'English', 'yo' => 'Yoruba']),
        Hidden::make('notes')->default('made with a form'),
    ]);
}

it('saves a new record and everything around it', function () {
    form(clientForm(Client::class))
        ->set(['data.name' => 'Ngozi', 'data.doctor' => (string) $this->bello->id, 'data.born_on' => '1990-05-02', 'data.visits_at' => '2026-03-14T09:30', 'data.wants_mail' => '0',
            'data.programs' => [(string) $this->programs[0]->id], 'data.tags' => [(string) $this->tags[0]->id, (string) $this->tags[1]->id],
            'data.address.street' => 'Marina 1', 'data.address.city' => 'Lagos', 'data.settings.colour' => 'blue', 'data.languages' => ['yo'], 'data.notes' => 'changed by hand'])
        ->call('save')->assertHasNoErrors()->assertDispatched('duo-saved');

    $client = Client::query()->with(['doctor', 'programs', 'tags', 'address', 'warning'])->sole();
    expect($client->only(['name', 'kind', 'company', 'is_active', 'wants_mail', 'settings', 'languages', 'notes']))->toBe([
        'name' => 'Ngozi', 'kind' => ClientKind::Person, 'company' => null, 'is_active' => true, 'wants_mail' => false, 'settings' => ['colour' => 'blue'], 'languages' => ['yo'], 'notes' => 'made with a form',
    ])->and($client->doctor->name)->toBe('Dr Bello')->and($client->born_on->format('Y-m-d'))->toBe('1990-05-02')->and($client->visits_at->format('Y-m-d H:i'))->toBe('2026-03-14 09:30')
        ->and($client->programs->pluck('pivot.added_by', 'name')->all())->toBe(['Talking' => "form {$this->programs[0]->id}"])
        ->and($client->tags->pluck('name')->sort()->values()->all())->toBe(['New', 'Urgent'])
        ->and($client->address->only(['street', 'city']))->toBe(['street' => 'Marina 1', 'city' => 'Lagos'])
        ->and($client->warning)->toBeNull();
});

it('fills a form from a record, and saves the changes', function () {
    $client = (new Client)->forceFill(['name' => 'Ada', 'kind' => 'company', 'company' => 'Acme', 'doctor_id' => $this->bello->id, 'settings' => ['colour' => 'red', 'size' => 3], 'wants_mail' => true, 'born_on' => '1990-05-02']);
    $client->save();
    $client->address()->create(['city' => 'Abuja', 'street' => 'Old']);
    $client->warning()->create(['text' => 'Allergic']);
    $client->programs()->attach([$this->programs[0]->id => ['added_by' => 'x'], $this->programs[2]->id => ['added_by' => 'secret']]);
    $client = $client->fresh();

    $form = form(clientForm($client))->assertSet('data.doctor', (string) $this->bello->id)->assertSet('data.address', ['street' => 'Old', 'city' => 'Abuja'])
        ->assertSet('data.warning.text', 'Allergic')->assertSet('data.settings', ['colour' => 'red'])->assertSet('data.wants_mail', '1')->assertSet('data.born_on', '1990-05-02')->assertSet('data.kind', 'company');

    $form->set(['data.company' => 'Beta', 'data.address.city' => 'Lagos', 'data.warning.text' => '', 'data.settings.colour' => 'green', 'data.doctor' => '', 'data.programs' => [(string) $this->programs[1]->id]])
        ->call('save')->assertHasNoErrors();

    $client = $client->fresh();
    expect($client->company)->toBe('Beta')->and($client->doctor_id)->toBeNull()->and($client->settings)->toEqual(['colour' => 'green', 'size' => 3])
        ->and($client->address->city)->toBe('Lagos')->and(Address::query()->count())->toBe(1)->and(Warning::query()->count())->toBe(0)
        // This user can't see the secret one, so it isn't theirs to remove.
        ->and($client->programs->pluck('pivot.added_by', 'name')->all())->toEqual(['Walking' => "form {$this->programs[1]->id}", 'Secret' => 'secret']);
});

it('only takes related records that can be chosen, or that the record already has', function () {
    $client = Client::query()->forceCreate(['name' => 'Ada', 'doctor_id' => $this->gone->id]);

    form(clientForm(Client::class))->set(['data.name' => 'x', 'data.address.city' => 'y', 'data.doctor' => (string) $this->gone->id, 'data.programs' => [(string) $this->programs[2]->id]])
        ->call('save')->assertHasErrors(['data.doctor', 'data.programs']);

    form(clientForm($client->fresh()))->assertSee('Dr Gone')->set('data.address.city', 'Lagos')->call('save')->assertHasNoErrors();
    expect($client->fresh()->doctor_id)->toBe($this->gone->id);
    form(clientForm(Client::class))->assertDontSee('Dr Gone')->assertDontSee('Secret');
});

it('saves nothing if something goes wrong halfway', function () {
    $form = form(fn (Form $form): Form => $form->model(Client::class)->schema([
        TextInput::make('name'), Group::make()->relationship('address')->schema([TextInput::make('street')]),
    ]))->set(['data.name' => 'Ngozi', 'data.address.street' => 'Marina']);

    // An address can't be without a city.
    expect(fn () => $form->call('save'))->toThrow(QueryException::class)->and(Client::query()->count())->toBe(0);
});

it('runs what happens around saving in the same transaction', function (string $moment) {
    $level = DB::transactionLevel();
    $form = form(fn (Form $form): Form => $form->model(Client::class)->schema([TextInput::make('name')])->{$moment}(function () use ($level): void {
        // Something of your own that is saved along, and then goes wrong.
        Doctor::query()->create(['name' => 'Dr Half']);
        throw new LogicException('Level '.(DB::transactionLevel() - $level));
    }))->set('data.name', 'Ngozi');

    expect(fn () => $form->call('save'))->toThrow(LogicException::class, 'Level 1')
        ->and(Client::query()->count())->toBe(0)->and(Doctor::query()->where('name', 'Dr Half')->exists())->toBeFalse();
})->with(['beforeSave', 'afterSave']);

it('edits the record that it just made when it is saved again', function () {
    form(clientForm(Client::class))->set(['data.name' => 'Ngozi', 'data.address.city' => 'Lagos'])->call('save')->assertSet('saved', Client::query()->sole()->id);
});

it('says what to do if it does not know what to save', function () {
    form(fn (Form $form): Form => $form->schema([TextInput::make('name')]))->call('save');
})->throws(LogicException::class, '->model(Client::class)');
