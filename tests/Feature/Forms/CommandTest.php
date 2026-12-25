<?php

declare(strict_types=1);

use Duo\Forms\Form;
use Duo\Schemas\Components\Field;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    // An empty app of its own, so that nothing is written into the demo app.
    $this->base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'duo-'.bin2hex(random_bytes(6));
    mkdir("{$this->base}/app", 0755, true);
    file_put_contents("{$this->base}/composer.json", '{"autoload": {"psr-4": {"App\\\\": "app/"}}}');
    $this->app->setBasePath($this->base);
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->base));

it('makes a field that works', function () {
    Artisan::call('make:duo-field', ['name' => 'Pain scale', '--no-interaction' => true]);
    $class = 'App\Duo\Fields\PainScale';
    require "{$this->base}/app/Duo/Fields/PainScale.php";
    app('view')->addLocation("{$this->base}/resources/views");

    expect(is_subclass_of($class, Field::class))->toBeTrue();

    form(fn (Form $form): Form => $form->schema([$class::make('pain')->most(3)->hint('Of three')]))
        ->assertSee('Pain')->assertSeeHtml('max="3"')->assertSeeHtml('wire:model="data.pain"')->assertSeeHtml('data-pain-hint">')->assertDontSeeHtml('aria-invalid')
        ->set('data.pain', 4)->call('check')->assertHasErrors('data.pain')->assertSeeHtml('aria-invalid="true"')->assertSeeHtml('data-pain-error">')
        ->set('data.pain', 2)->call('check')->assertSet('saved', ['pain' => 2]);
});

it('refuses names that PHP or the new file uses, and files that exist', function () {
    $say = function (string $name): string {
        Artisan::call('make:duo-field', ['name' => $name, '--no-interaction' => true]);

        return Artisan::output();
    };

    expect($say('List'))->toContain('can\'t be the name')->and($say('field'))->toContain('can\'t be the name')
        ->and($say('Colour'))->toContain('created')->and($say('Colour'))->toContain('exists already');
});
