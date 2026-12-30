<?php

declare(strict_types=1);

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Pages\ManageRecords;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Table;
use Duo\Tables\TableTab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\AssertionFailedError;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

$list = fn (Table $table): Table => $table->columns([TextColumn::make('name')->searchable()->sortable()])->defaultSort('name')->perPage(2, [2])
    ->tabs([TableTab::make('all'), TableTab::make('companies')->query(fn ($query) => $query->where('kind', 'company'))])
    ->filters([SelectFilter::make('kind')->options(ClientKind::class)])
    ->rowActions([EditAction::make(), DeleteAction::make()->disabled(fn (Client $record): bool => $record->name === 'Ada')])
    ->bulkActions([DeleteBulkAction::make()]);

test('forms', function () {
    resources(['form' => fn (Form $form) => $form->schema([TextInput::make('name')->required(), TextInput::make('phone')->disabled(), TextInput::make('email')->hidden()])]);

    open(PersonResource::page('create'))
        ->assertFormSet(['name' => null])->assertFieldShown('name')->assertFieldDisabled('phone')->assertFieldHidden('email')
        ->call('save')->assertHasFormErrors(['name' => 'required'])->assertHasFormErrors(['name'])->assertHasFormErrors()
        ->assertNotNotified()
        ->fillForm(['name' => 'Ada'])->call('save')->assertHasNoFormErrors()
        ->assertNotified('Client created')->assertNotified()->assertNotNotified('Something else');

    $page = open(PersonResource::page('edit'), ['record' => Client::query()->sole()]);
    $page->assertFormSet(['name' => 'Ada'])->fillForm(['name' => 'Bola'])->call('save')->assertNotified('Changes saved');

    expect(fn () => $page->fillForm(['phone' => '1']))->toThrow(AssertionFailedError::class, 'disabled or only to read')
        ->and(fn () => $page->fillForm(['email' => '1']))->toThrow(AssertionFailedError::class, 'isn\'t shown')
        ->and(fn () => $page->fillForm(['other' => '1']))->toThrow(LogicException::class, 'has no field "other"')
        ->and(fn () => $page->assertNotified('Nothing'))->toThrow(AssertionFailedError::class);
});

test('tables', function () use ($list) {
    resources(['table' => $list]);
    [$chidi, $ada, $bola] = [client('Chidi', ['kind' => 'company']), client('Ada'), client('Bola')];

    $page = open(PersonResource::page('list'))
        ->assertSeeRecords([$ada, $bola], inOrder: true)->assertDontSeeRecords($chidi)->assertCountRecords(2)
        ->openTablePage(2)->assertSeeRecords($chidi)
        ->sortTable('name', descending: true)->assertSeeRecords([$chidi, $bola], inOrder: true)
        ->searchTable('ada')->assertSeeRecords([$ada], inOrder: true)->searchTable('')
        ->filterTable('kind', 'company')->assertSeeRecords([$chidi], inOrder: true)->clearTableFilters()->assertCountRecords(2)
        ->openTableTab('companies')->assertSeeRecords([$chidi], inOrder: true);

    expect(fn () => $page->assertSeeRecords($ada))->toThrow(AssertionFailedError::class)
        ->and(fn () => $page->filterTable('other'))->toThrow(LogicException::class, 'It has: kind.')
        ->and(fn () => $page->openTableTab('other'))->toThrow(LogicException::class, 'no tab "other"');
});

test('buttons and dialogs', function () use ($list) {
    resources(['pages' => ['list' => ManageRecords::class], 'table' => $list]);
    $ada = client('Ada');
    $page = open(PersonResource::page('list'));

    $page->callAction('create', ['name' => 'Bola'])->assertNotified('Client created')->assertNoDialogOpen();
    $bola = Client::query()->where('name', 'Bola')->sole();

    $page->callAction('edit', ['name' => ''], record: $bola)->assertHasDialogErrors(['name' => 'required'])->assertDialogOpen()
        ->fillDialog(['name' => 'Bola Ade'])->submitDialog()->assertNoDialogOpen();
    expect($bola->refresh()->name)->toBe('Bola Ade');

    $page->openAction('edit', record: $bola)->assertDialogOpen()->closeDialog()->assertNoDialogOpen()
        ->assertActionVisible('delete', record: $bola)->assertActionDisabled('delete', record: $ada)
        ->callAction('delete', record: $bola)->assertDontSeeRecords($bola);
    expect($bola->refresh()->trashed())->toBeTrue()
        ->and(fn () => $page->callAction('delete', record: $ada))->toThrow(AssertionFailedError::class, 'is disabled')
        ->and(fn () => $page->callAction('nothing'))->toThrow(LogicException::class, 'has no action "nothing"');

    Gate::before(fn ($user, string $asked) => $asked === 'update' ? false : null);
    $page = open(PersonResource::page('list'))->assertActionHidden('edit', record: $ada);
    expect(fn () => $page->callAction('edit', record: $ada))->toThrow(AssertionFailedError::class, 'doesn\'t see it');
});

test('many records, and buttons that are links', function () use ($list) {
    resources(['table' => $list]);
    $clients = collect(['Ada', 'Bola', 'Chidi', 'Dayo'])->map(fn (string $name) => client($name));

    $page = open(PersonResource::page('list'))->assertActionHasUrl('create', url('/test/people/create'))->assertActionHasUrl('edit', url("/test/people/{$clients[0]->id}/edit"), record: $clients[0])
        ->callBulkAction('deleteBulk', $clients->take(2))->assertSeeRecords([$clients[2], $clients[3]], inOrder: true);
    expect(fn () => $page->callAction('create'))->toThrow(AssertionFailedError::class, 'is a link to');
    $page->callBulkAction('deleteBulk', 'all')->assertCountRecords(0);
});
