<?php

declare(strict_types=1);

use Duo\Forms\Components\CheckboxList;
use Duo\Forms\Components\Radio;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\ToggleButtons;
use Duo\Forms\Form;
use Duo\Schemas\Components\Component;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;
use Workbench\App\Models\Doctor;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** What the browser asks for when someone types in a select. */
function search(Testable $form, string $text, int $field = 0): array
{
    /** @var Component $select */
    $select = $form->instance()->getSchema('form')->getChildren()[$field];

    return $form->call('findDuoOptions', 'form', $select->getToken(), $text)->effects['returns'][0];
}

it('takes groups, collections and enums', function () {
    $doctor = Doctor::query()->create(['name' => 'Dr Bello']);
    form(fn (Form $form): Form => $form->schema([
        Select::make('grouped')->options(['North' => ['kn' => 'Kano'], 'South' => ['la' => 'Lagos']]),
        Select::make('collected')->options(fn () => Doctor::query()->pluck('name', 'id')),
        Radio::make('kind')->options(ClientKind::class),
        ToggleButtons::make('tone')->options(ClientKind::class),
    ]))
        ->assertSeeHtml('<optgroup label="North">')->assertSee('Dr Bello')->assertSee('Comes in for themselves.')->assertSeeHtml('duo-tone-success')
        ->set(['data.grouped' => 'la', 'data.collected' => (string) $doctor->id, 'data.kind' => 'person'])->call('check')->assertHasNoErrors()
        ->assertSet('saved', ['grouped' => 'la', 'collected' => $doctor->id, 'kind' => 'person', 'tone' => null]);
});

it('refuses what is not on the list, or is switched off', function () {
    form(fn (Form $form): Form => $form->schema([
        Select::make('one')->options(['a' => 'A', 'b' => 'B'])->disableOptionWhen(fn (string $value): bool => $value === 'b'),
        CheckboxList::make('many')->options(['a' => 'A', 'b' => 'B'])->maxItems(2),
    ]))
        ->assertSeeHtml('<option value="b"  disabled>B</option>')
        ->set(['data.one' => 'b', 'data.many' => ['a', 'z']])->call('check')->assertHasErrors(['data.one', 'data.many.1'])->assertSee('The selected many is invalid.')
        ->set(['data.one' => 'a', 'data.many' => ['a', 'b']])->call('check')->assertHasNoErrors()->assertSet('saved', ['one' => 'a', 'many' => ['a', 'b']])
        // Not a list at all.
        ->set('data.many', 'a')->assertSet('data.many', ['a', 'b'])->set('data.many', [['a']])->assertSet('data.many', ['a', 'b']);
});

it('searches a relationship on the server', function () {
    foreach (['Dr Bello', 'Dr Adeyemi', '100% Doctor', 'dr bell'] as $name) {
        Doctor::query()->create(['name' => $name]);
    }

    $form = form(fn (Form $form): Form => $form->model(Client::class)->schema([Select::make('doctor')->relationship('doctor')->searchable(), TextInput::make('name')]));
    // None of them is in the page.
    $form->assertDontSee('Dr Bello');

    // Every database has its own idea of the order of capitals.
    expect(array_column(search($form, 'BELL'), 1))->toEqualCanonicalizing(['Dr Bello', 'dr bell'])
        ->and(array_column(search($form, '%'), 1))->toBe(['100% Doctor'])
        ->and(search($form, 'nobody'))->toBe([])
        ->and(search($form, 'x', 1))->toBe([]);

    $form->set('data.doctor', (string) Doctor::query()->first()->id)->assertSee('Dr Bello')->call('check')->assertHasNoErrors()
        ->set('data.doctor', '99999')->call('check')->assertHasErrors(['data.doctor'])
        // PostgreSQL would stop with an error if this reached it.
        ->set('data.doctor', 'abc')->assertSet('data.doctor', '99999');
});

it('searches anywhere else', function () {
    $people = ['1' => 'Ada', '2' => 'Grace'];
    $form = form(fn (Form $form): Form => $form->schema([
        Select::make('who')->multiple()->searchUsing(
            fn (string $search): array => array_filter($people, fn (string $name): bool => str_contains(strtolower($name), strtolower($search))),
            fn (array $values): array => array_intersect_key($people, array_flip($values)),
        ),
    ]));

    expect(search($form, 'gra'))->toBe([['2', 'Grace']]);
    $form->set('data.who', ['2'])->assertSee('Grace')->assertDontSee('Ada')->call('check')->assertHasNoErrors()->assertSet('saved', ['who' => [2]])
        ->set('data.who', ['2', '7'])->call('check')->assertHasErrors(['data.who']);
});

it('does not search for someone who may not change the field', function () {
    Doctor::query()->create(['name' => 'Dr Bello']);
    $form = form(fn (Form $form): Form => $form->model(Client::class)->schema([Select::make('doctor')->relationship('doctor')->searchable()->disabled(), Select::make('more')->relationship('doctor')->searchable()->hidden()]));

    expect(search($form, 'b'))->toBe([])->and(search($form, 'b', 1))->toBe([]);
});

it('explains a relationship that does not fit', function (Closure $field, string $message) {
    expect(fn () => form(fn (Form $form): Form => $form->model(Client::class)->schema([$field()])))->toThrow($message);
})->with([
    'several, but one record' => [fn () => Select::make('doctor')->relationship('doctor')->multiple(), 'has one record'],
    'one, but several records' => [fn () => Select::make('programs')->relationship('programs'), 'Add ->multiple()'],
    'a record to fill in' => [fn () => Select::make('address')->relationship('address'), 'Group::make()->relationship()'],
]);

it('saves yes and no as true and false', function () {
    form(fn (Form $form): Form => $form->schema([Select::make('a')->yesNo(), Radio::make('b')->yesNo('Sure', 'Never'), ToggleButtons::make('c')->yesNo()->default(false)]))
        ->assertSee('Sure')->assertSet('data.c', '0')->set(['data.a' => '1', 'data.b' => '0'])->call('check')->assertSet('saved', ['a' => true, 'b' => false, 'c' => false]);
});
