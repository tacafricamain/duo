<?php

declare(strict_types=1);

use Duo\Forms\Components\Select;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Schemas\Components\Section;
use Duo\Schemas\Components\Text;
use Duo\Schemas\Get;
use Duo\Schemas\Set;
use Workbench\App\ClientKind;

require_once __DIR__.'/helpers.php';

/** A live field, one that depends on it, and one that has nothing to do with it. */
function liveForm(Form $form): Form
{
    return $form->schema([
        TextInput::make('title')->live()->afterStateUpdated(fn (?string $state, Set $set) => $set('slug', str((string) $state)->slug()->toString())),
        TextInput::make('slug'),
        TextInput::make('other'),
        Section::make('Preview')->schema([
            Text::make(fn (Get $get): string => 'Title: '.($get('title') ?? 'none')),
            TextInput::make('inside'),
        ]),
        TextInput::make('extra')->visible(fn (Get $get): bool => $get('title') === 'more'),
    ]);
}

it('sends only what looks different after a change to a live field', function () {
    $form = form(liveForm(...));
    expect($form->html())->toContain('Title: none')->toContain('FRAGMENT:type=duo');

    type($form, ['data.title' => 'Hello there']);
    // The field that was typed in isn't sent, and neither is the slug: its new value goes along in the data.
    expect(sent($form))->toHaveCount(1)->and(sent($form)[0])->toContain('Title: Hello there')
        ->and($form->effects)->not->toHaveKey('html');
    $form->assertSet('data.slug', 'hello-there');

    // Nothing looks different, so nothing is sent.
    type($form, ['data.other' => 'x']);
    expect(sent($form))->toBe([]);
});

it('adds and removes a field in its place', function () {
    $form = form(liveForm(...));

    type($form, ['data.title' => 'more']);
    expect(sent($form))->toHaveCount(2)->and(sent($form)[1])->toContain('Extra');
    $form->assertSet('data.extra', null);

    type($form, ['data.title' => 'less']);
    expect(sent($form))->toHaveCount(2)->and(sent($form)[1])->toBe('')->and($form->get('data'))->toHaveKey('extra');
});

it('draws the whole page when anything else happens too', function () {
    $form = form(liveForm(...));

    $form->update(calls: [['method' => '$commit', 'params' => [], 'path' => '', 'metadata' => []], ['method' => 'rename', 'params' => [], 'path' => '', 'metadata' => []]], updates: ['data.title' => 'a']);
    expect($form->effects['html'] ?? '')->toContain('<h1>renamed</h1>')->toContain('Title: a')->and(sent($form))->toBe([]);

    // A property that the form knows nothing about.
    type($form, ['title' => 'by hand']);
    expect($form->effects['html'] ?? '')->toContain('<h1>by hand</h1>');
});

it('sends the error of a field that checks itself, and only that field', function () {
    $form = form(fn (Form $form): Form => $form->schema([
        TextInput::make('email')->email()->live(onBlur: true, validate: true), TextInput::make('name')->required(), Select::make('kind')->options(ClientKind::class),
    ]));

    type($form, ['data.email' => 'nope']);
    expect(sent($form))->toHaveCount(1)->and(sent($form)[0])->toContain('must be a valid email address');
    $form->assertHasErrors(['data.email'])->assertHasNoErrors(['data.name']);

    type($form, ['data.email' => 'ada@example.com']);
    expect(sent($form))->toHaveCount(1)->and(sent($form)[0])->not->toContain('valid email');
    $form->assertHasNoErrors();
});

it('has no marks and remembers nothing without live fields', function () {
    $form = form(fn (Form $form): Form => $form->schema([TextInput::make('name')]));

    expect($form->html())->not->toContain('FRAGMENT')->and($form->snapshot['memo'])->not->toHaveKey('duo');
});

it('can draw the whole page every time', function () {
    $form = form(fn (Form $form): Form => liveForm($form)->redrawsPage());

    type($form, ['data.title' => 'a']);
    expect($form->effects['html'] ?? '')->toContain('Title: a')->and(sent($form))->toBe([]);
});

it('hides any field, whatever its number is', function () {
    // Some of the numbers that stand for a field have only digits, and PHP makes another kind of key of those.
    $form = form(fn (Form $form) => $form->schema([
        TextInput::make('title')->live(),
        ...array_map(fn (int $i): TextInput => TextInput::make("field{$i}")->hidden(), range(1, 400)),
    ]));

    expect($form->html())->toContain('data.title')->not->toContain('data.field');
    type($form, ['data.title' => 'Hello']);
});
