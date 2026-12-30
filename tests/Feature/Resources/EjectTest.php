<?php

declare(strict_types=1);

use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\ListRecords;
use Duo\Panels\Resources\Pages\ViewRecord;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Step;
use Duo\Schemas\Components\Wizard;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Table;
use Duo\Tables\TableTab;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->base = emptyApp();
    // With the assets that other tests use.
    app()->usePublicPath(dirname(__DIR__, 2).'/Fixtures/public');
    View::addLocation("{$this->base}/resources/views");
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->base));

function eject(string $part): string
{
    test()->said = output('duo:eject', ['resource' => 'Person', 'part' => $part, '--panel' => 'test']);
    View::flushFinderCache();

    return file_get_contents(test()->base."/resources/views/duo/test/person/{$part}.blade.php");
}

test('the list becomes a file with your columns, and still works', function () {
    resources(['table' => fn (Table $table) => $table->columns([
        TextColumn::make('id'), TextColumn::make('name')->primary()->searchable(), TextColumn::make('phone')->label('Phone & "more"'), TextColumn::make('email')->hidden(),
    ])->defaultSort('name')->perPage(2, [2])->filters([SelectFilter::make('kind')->options(ClientKind::class)])->tabs([TableTab::make('all'), TableTab::make('big')->matches(fn () => false)->query(fn ($query) => $query->where('kind', 'company'))])->rowActions([EditAction::make()])]);
    $code = eject('table');

    expect($code)->toContain("{{ \$row->cell('name') }}")->toContain("<x-duo::detail label=\"Id\">{{ \$row->cell('id') }}</x-duo::detail>")->toContain('label="Phone &amp; &quot;more&quot;"');

    [$ada, $bola, $chidi] = [client('Ada', ['phone' => '0801', 'email' => 'ada@example.com']), client('Bola', ['kind' => 'company']), client('Chidi')];
    $page = open(PersonResource::page('list'));
    expect($page->html())->toContain('<section id="'.'duo')->toContain('0801')->toContain('/test/people/'.$ada->id.'/edit')->not->toContain('ada@example.com')->not->toContain('<table')->not->toContain('Chidi')->toContain('duo-pagination');

    $page->searchTable('chi')->assertSeeRecords([$chidi], inOrder: true)->searchTable('')->filterTable('kind', 'company')->assertSeeRecords([$bola], inOrder: true)
        ->clearTableFilters()->openTableTab('big')->assertSee('Bola')->assertDontSee('0801')->searchTable('nobody')->assertSee('Nothing found');
});

test('the page with the form becomes a file with your fields, and still saves', function () {
    resources(['form' => fn (Form $form) => $form->schema([Section::make('Who')->schema([TextInput::make('name')->required()]), TextInput::make('phone')->visibleOn('edit')])]);
    $code = eject('form');

    expect($code)->toContain("        {{ \$form->field('name') }}\n")->toContain("@if (\$form->has('phone')){{ \$form->field('phone') }}@endif")->toContain("{{ \$form->except('name', 'phone') }}")
        ->and($this->said)->toContain('in use from now on');

    $page = open(PersonResource::page('create'));
    expect($page->html())->toContain('duo-card')->toContain('wire:model="data.name"')->not->toContain('data.phone')->toContain('Create and start another')->toContain('Cancel');
    $page->call('save')->assertHasFormErrors(['name'])->fillForm(['name' => 'Ada'])->call('save')->assertHasNoFormErrors();
    expect(open(PersonResource::page('edit'), ['record' => Client::query()->sole()])->html())->toContain('data.phone');

    // Without the file it is Duo's own again.
    unlink("{$this->base}/resources/views/duo/test/person/form.blade.php");
    View::flushFinderCache();
    expect(open(PersonResource::page('create'))->html())->toContain('Who');
});

test('a form in steps stays in one piece', function () {
    resources(['form' => fn (Form $form) => $form->schema([Wizard::make('Steps')->schema([Step::make('One')->schema([TextInput::make('name')])])])]);

    expect(eject('form'))->toContain('{{ $form }}')->not->toContain('form-buttons');
    $this->get('/test/people/create')->assertOk()->assertSee('data-duo-wizard', false);
});

test('the page to look at a record', function () {
    resources(['pages' => ['list' => ListRecords::class, 'create' => CreateRecord::class, 'view' => ViewRecord::class, 'edit' => EditRecord::class]]);
    expect(eject('view'))->toContain("{{ \$form->field('name') }}")->not->toContain('<x-duo::form ');

    $this->get('/test/people/'.client('Ada')->id)->assertOk()->assertSee('duo-card is-view')->assertSee('wire:model="data.name"', false);
});

test('mistakes are explained', function () {
    resources();
    $eject = fn (?string $resource, ?string $part): string => output('duo:eject', ['resource' => $resource, 'part' => $part, '--panel' => 'test']);

    expect($eject('Nobody', 'table'))->toContain('no resource called "Nobody"')->toContain('PersonResource')
        ->and($eject('Person', 'view'))->toContain('has no page for "view"')->toContain('table, form')
        ->and($eject('Person', 'all'))->toContain('no screen called "all"')
        ->and($eject('PersonResource', 'table'))->toContain('created')
        ->and($eject('PersonResource', 'table'))->toContain('exists already');
});
