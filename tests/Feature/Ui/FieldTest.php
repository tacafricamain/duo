<?php

declare(strict_types=1);

use Duo\Tests\Fixtures\Risk;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

function field(string $blade, array $data = []): DOMXPath
{
    $page = new DOMDocument;
    @$page->loadHTML('<?xml encoding="utf-8"?>'.Blade::render($blade, $data));

    return new DOMXPath($page);
}

/** What Laravel and Livewire both do after a failed validation. */
function errors(array $messages): void
{
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag($messages)));
}

function oldInput(array $input): void
{
    session()->flashInput($input);
    request()->setLaravelSession(session()->driver());
}

it('ties the label, hint and error to the field', function () {
    errors(['address.city' => 'Choose a city.']);
    $page = field('<x-duo::input label="City" name="address[city]" hint="Where you live." />');

    expect($page->evaluate('string(//label/@for)'))->toBe('duo-address-city')
        ->and($page->evaluate('string(//input/@id)'))->toBe('duo-address-city')
        ->and($page->evaluate('string(//input/@aria-invalid)'))->toBe('true')
        ->and($page->evaluate('string(//input/@aria-describedby)'))->toBe('duo-address-city-hint duo-address-city-error')
        ->and($page->evaluate('string(//*[@id="duo-address-city-error"])'))->toContain('Choose a city.');
});

it('finds the error of a Livewire property', function () {
    errors(['form.name' => 'Too short.']);
    $page = field('<x-duo::input label="Name" wire:model.live.debounce.500ms="form.name" />');

    expect($page->evaluate('string(//input/@id)'))->toBe('duo-form-name')
        ->and($page->evaluate('string(//p)'))->toContain('Too short.');
});

it('takes an id of your own, for two forms on a page', function () {
    expect(field('<x-duo::input label="A" name="a" id="second-a" />')->evaluate('string(//label/@for)'))->toBe('second-a');
});

it('shows what was typed before a failed submit', function () {
    oldInput(['name' => 'Ngozi', 'plan' => 'b', 'days' => ['tue']]);

    expect(field('<x-duo::input label="N" name="name" value="Old" />')->evaluate('string(//input/@value)'))->toBe('Ngozi')
        ->and(field('<x-duo::select label="P" name="plan" :options="$o" value="a" />', ['o' => ['a' => 'A', 'b' => 'B']])->evaluate('string(//option[@selected]/@value)'))->toBe('b')
        ->and(field('<x-duo::checkboxes label="D" name="days[]" :options="$o" :value="[\'mon\']" />', ['o' => ['mon' => 'M', 'tue' => 'T']])->evaluate('string(//input[@checked]/@value)'))->toBe('tue')
        ->and(field('<x-duo::checkbox label="T" name="terms" checked />')->evaluate('count(//input[@checked])'))->toBe(0.0);
});

it('leaves values to Livewire when it is in charge', function () {
    oldInput(['name' => 'Ngozi']);

    expect(field('<x-duo::input label="N" name="name" wire:model="name" />')->evaluate('count(//input[@value])'))->toBe(0.0);
});

it('never prints a password', function () {
    oldInput(['password' => 'secret']);

    expect(Blade::render('<x-duo::input label="P" name="password" type="password" value="secret" />'))->not->toContain('secret');
});

it('picks options whatever type they come in', function (mixed $value, string $expected) {
    $page = field('<x-duo::select label="S" name="s" :options="[0 => \'None\', 1 => \'One\', 2 => \'Two\']" :value="$value" />', ['value' => $value]);

    expect($page->evaluate('string(//option[@selected]/@value)'))->toBe($expected);
})->with([[1, '1'], ['1', '1'], [0, '0'], [null, ''], ['', ''], [Risk::High, '2'], [true, '1']]);

it('formats dates the way the browser wants them', function () {
    $date = ['at' => new DateTimeImmutable('2026-03-14 09:05:59')];

    expect(field('<x-duo::date label="D" name="d" :value="$at" />', $date)->evaluate('string(//input/@value)'))->toBe('2026-03-14')
        ->and(field('<x-duo::date label="D" name="d" type="datetime-local" :value="$at" />', $date)->evaluate('string(//input/@value)'))->toBe('2026-03-14T09:05')
        ->and(field('<x-duo::date label="D" name="d" type="time" :value="$at" />', $date)->evaluate('string(//input/@value)'))->toBe('09:05');
});

it('escapes everything it is given', function (string $blade) {
    errors(['f' => '<script>alert(1)</script>']);
    $html = Blade::render($blade, ['bad' => '"><script>alert(1)</script>']);

    expect($html)->not->toContain('<script>');
})->with([
    '<x-duo::input name="f" :label="$bad" :hint="$bad" :value="$bad" :prefix="$bad" :suffix="$bad" />',
    '<x-duo::textarea name="f" :label="$bad" :value="$bad" />',
    '<x-duo::select name="f" searchable :label="$bad" :placeholder="$bad" :options="[$bad => $bad]" />',
    '<x-duo::radios name="f" :label="$bad" :options="[$bad => $bad]" />',
    '<x-duo::date name="f" :label="$bad" :value="$bad" />',
    '<x-duo::button :href="$bad" :opens="$bad">{{ $bad }}</x-duo::button>',
    '<x-duo::icon-button icon="add" :label="$bad" />',
    '<x-duo::avatar :name="$bad" :src="$bad" />',
    '<x-duo::menu :label="$bad">x</x-duo::menu>',
    '<x-duo::dialog :title="$bad" :id="$bad">x</x-duo::dialog>',
    '<x-duo::meter :label="$bad" :value="5" :text="$bad" />',
    '<x-duo::breadcrumbs :items="[$bad => $bad]" />',
    '<x-duo::stat :label="$bad" :value="$bad" :note="$bad" />',
    '<x-duo::callout :title="$bad">x</x-duo::callout>',
]);
