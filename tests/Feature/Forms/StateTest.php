<?php

declare(strict_types=1);

use Duo\Forms\Components\Checkbox;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Schemas\Components\Group;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Get;
use Duo\Schemas\Set;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\View\ViewException;
use Livewire\Exceptions\MethodNotFoundException;
use Workbench\App\ClientKind;
use Workbench\App\Models\Client;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

it('starts with defaults, and with the values of a record if there is one', function () {
    $fields = fn (): array => [
        TextInput::make('name')->default('New client'),
        TextInput::make('company')->default(fn (string $operation): string => "for {$operation}"),
        Select::make('kind')->options(ClientKind::class)->default(ClientKind::Company),
    ];

    form(fn (Form $form): Form => $form->model(Client::class)->schema($fields()))
        ->assertSet('data', ['name' => 'New client', 'company' => 'for create', 'kind' => 'company']);

    $client = Client::query()->forceCreate(['name' => 'Ngozi Okafor'])->refresh();
    form(fn (Form $form): Form => $form->model($client)->schema($fields()))
        ->assertSet('data', ['name' => 'Ngozi Okafor', 'company' => null, 'kind' => 'person']);
});

it('takes values that are given', function () {
    form(fn (Form $form): Form => $form->schema([TextInput::make('name')->default('a'), TextInput::make('email')->default('d@example.com')]), ['name' => 'Given', 'more' => 'nobody asked'])
        ->assertSet('data', ['name' => 'Given', 'email' => 'd@example.com']);
});

it('runs the hooks of a value in order', function () {
    $log = new ArrayObject;
    $form = form(fn (Form $form): Form => $form
        ->beforeFill(function (?array $data) use ($log): void {
            $log[] = 'beforeFill';
        })
        ->afterFill(function () use ($log): void {
            $log[] = 'afterFill';
        })
        ->beforeValidate(function () use ($log): void {
            $log[] = 'beforeValidate';
        })
        ->afterValidate(function (array $data) use ($log): array {
            $log[] = 'afterValidate';

            return [...$data, 'extra' => true];
        })
        ->schema([
            TextInput::make('name')
                ->default('ada')
                ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state))
                ->afterStateFilled(function (string $state) use ($log): void {
                    $log[] = "filled {$state}";
                })
                ->afterStateUpdated(function (?string $state, ?string $old, Set $set) use ($log): void {
                    $log[] = "updated {$old} to {$state}";
                    $set('slug', strtolower((string) $state));
                })
                ->saveStateUsing(fn (string $state): string => "{$state}!"),
            TextInput::make('slug'),
            TextInput::make('repeat')->default('x')->saved(false),
        ]));

    expect($log->getArrayCopy())->toBe(['beforeFill', 'filled ADA', 'afterFill']);
    $log->exchangeArray([]);

    $form->set('data.name', 'GRACE')->assertSet('data.slug', 'grace')->call('check')
        ->assertSet('saved', ['name' => 'GRACE!', 'slug' => 'grace', 'extra' => true]);
    expect($log->getArrayCopy())->toBe(['updated ADA to GRACE', 'beforeValidate', 'afterValidate']);
});

it('gives PHP the value it would expect', function () {
    form(fn (Form $form): Form => $form->schema([
        TextInput::make('name'), TextInput::make('age')->integer(), TextInput::make('price')->numeric(), TextInput::make('phone')->stripCharacters([' ', '-']),
        TextInput::make('password')->password(), Checkbox::make('agrees'),
    ]))
        ->set(['data.name' => '  Ada  ', 'data.age' => '41', 'data.price' => '12.50', 'data.phone' => '0803-555 12', 'data.password' => ' secret ', 'data.agrees' => true])
        ->call('check')->assertHasNoErrors()
        ->assertSet('saved', ['name' => 'Ada', 'age' => 41, 'price' => 12.5, 'phone' => '080355512', 'password' => ' secret ', 'agrees' => true])
        ->set(['data.name' => ' ', 'data.age' => ''])->call('check')->assertSet('saved.name', null)->assertSet('saved.age', null);
});

it('ignores what the browser may not change', function () {
    $form = form(fn (Form $form): Form => $form->schema([
        TextInput::make('name')->default('a'),
        TextInput::make('fixed')->default('b')->readOnly(),
        TextInput::make('off')->default('c')->disabled(),
        TextInput::make('secret')->default('d')->hidden(),
    ]));

    // Not even the value of a hidden field is in the page.
    $form->assertSet('data', ['name' => 'a', 'fixed' => 'b', 'off' => 'c'])->assertDontSee('secret');

    $form->set('data', ['name' => 'new', 'fixed' => 'new', 'off' => 'new', 'secret' => 'new', 'is_admin' => true])
        ->assertSet('data', ['name' => 'new', 'fixed' => 'b', 'off' => 'c'])
        ->set('data.is_admin', true)->assertSet('data', ['name' => 'new', 'fixed' => 'b', 'off' => 'c'])
        ->set('data.name', ['a' => 'list'])->assertSet('data.name', 'new')
        ->call('check')->assertSet('saved', ['name' => 'new', 'fixed' => 'b']);
});

it('does not let the browser call the definition', function () {
    form(fn (Form $form): Form => $form->schema([TextInput::make('name')]))->call('getSchema', 'form');
})->throws(MethodNotFoundException::class);

it('reads other fields beside it, above it and from the top', function () {
    $seen = new ArrayObject;
    form(fn (Form $form): Form => $form->schema([
        TextInput::make('city')->default('Lagos'),
        Group::make()->statePath('address')->schema([
            TextInput::make('city')->default('Abuja'),
            TextInput::make('street')->default(function (Get $get) use ($seen): string {
                $seen->exchangeArray([$get('city'), $get('../city'), $get('/city'), $get('/address.city')]);

                return 'x';
            }),
        ]),
    ]))->assertSet('data', ['city' => 'Lagos', 'address' => ['city' => 'Abuja', 'street' => 'x']]);

    expect($seen->getArrayCopy())->toBe(['Abuja', 'Lagos', 'Lagos', 'Abuja']);
});

it('says what is wrong when a closure asks for something that is not there', function () {
    form(fn (Form $form): Form => $form->model(Client::class)->schema([TextInput::make('name')->label(fn (string $what): string => $what)]));
})->throws(ViewException::class, 'asks for $what');

it('can hide on the server and in the browser', function () {
    $form = form(fn (Form $form): Form => $form->schema([
        Select::make('kind')->options(ClientKind::class)->default('person'),
        TextInput::make('company')->visibleWhen('kind', 'company')->requiredWhen('kind', 'company'),
        Section::make('Money')->hiddenWhen('kind', 'person')->schema([TextInput::make('vat')->default('1')]),
        TextInput::make('role')->visible(fn (Get $get): bool => $get('kind') === 'company')->default('boss'),
    ]));

    // The browser knows the field that it may show later, and nothing of the one that the server hides.
    $form->assertSet('data', ['kind' => 'person', 'company' => null, 'vat' => '1'])
        ->assertSeeHtml('data-duo-when="{&quot;visible&quot;:[[&quot;data.kind&quot;,&quot;=&quot;,&quot;company&quot;]]')
        ->assertDontSee('Role')
        ->call('check')->assertHasNoErrors()->assertSet('saved', ['kind' => 'person']);

    $form->set('data.kind', 'company')->assertSee('Role')->assertSet('data.role', 'boss')
        ->call('check')->assertHasErrors(['data.company'])
        ->set('data.company', 'Acme')->call('check')->assertHasNoErrors()
        ->assertSet('saved', ['kind' => 'company', 'company' => 'Acme', 'vat' => '1', 'role' => 'boss']);
});
