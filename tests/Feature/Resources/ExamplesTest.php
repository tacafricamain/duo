<?php

declare(strict_types=1);

use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Testing\PageTester;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Workbench\App\Models\Client;
use Workbench\App\Policies\ClientPolicy;

// The examples in docs/resources and docs/testing.md.

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** @return list<string> The examples in a page of the documentation */
function examplesIn(string $page, string $language = 'php'): array
{
    preg_match_all("/^```{$language}\n(.*?)^```/ms", (string) file_get_contents(dirname(__DIR__, 3)."/docs/{$page}"), $found);

    return $found[1];
}

/** Makes the class of an example that starts with the name of its file. */
function exampleClass(string $page, string $file, array $replace = []): string
{
    $class = str_replace(['app/', '/', '.php'], ['App/', '\\', ''], $file);
    class_exists('App\Models\Client') || class_alias(Client::class, 'App\Models\Client');

    if (! class_exists($class)) {
        eval(strtr(collect(examplesIn($page))->sole(fn (string $code): bool => str_starts_with($code, "// {$file}\n")), $replace));
    }

    return $class;
}

function exampleResource(): string
{
    return exampleClass('resources/resources.md', 'app/Duo/Admin/Resources/ClientResource.php');
}

test('the first resource', function () {
    $resource = exampleResource();
    Gate::policy('App\Models\Client', ClientPolicy::class);
    resources(resources: [$resource]);
    $doctor = doctor('Dr Bello');

    $this->get('/test/clients')->assertOk();
    open($resource::page('create'))->fillForm(['name' => 'Bola', 'email' => 'bola@example.com', 'doctor_id' => $doctor->id])->call('save')->assertHasNoFormErrors();
    open($resource::page('create'))->fillForm(['name' => 'Ada', 'email' => 'bola@example.com'])->call('save')->assertHasFormErrors(['email' => 'unique'])->fillForm(['email' => null])->call('save')->assertHasNoFormErrors();
    [$ada, $bola] = Client::query()->orderBy('name')->get();
    open($resource::page('list'))->assertSeeRecords([$ada, $bola], inOrder: true)->assertSee('Dr Bello')->searchTable('bola@')->assertSeeRecords([$bola], inOrder: true)
        ->assertActionHasUrl('edit', $resource::getUrl('edit', ['record' => $bola]), record: $bola)->callAction('delete', record: $bola)->assertCountRecords(0);
});

test('the files that duo:eject writes are the ones in the documentation', function (string $part) {
    $resource = exampleResource();
    $base = emptyApp();

    try {
        resources(resources: [$resource]);
        output('duo:eject', ['resource' => 'Client', 'part' => $part, '--panel' => 'test']);
        $written = file_get_contents("{$base}/resources/views/duo/test/client/{$part}.blade.php");

        expect(examplesIn('resources/own-view.md', 'blade'))->toContain(str_replace("\r\n", "\n", $written));
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
})->with(['table', 'form']);

test('pages of your own', function () {
    exampleResource();
    $edit = exampleClass('resources/pages.md', 'app/Duo/Admin/Resources/ClientResource/Pages/EditClient.php', ["'updated_by' => auth()->id()" => "'notes' => 'By '.auth()->user()->name"]);
    $history = exampleClass('resources/pages.md', 'app/Duo/Admin/Resources/ClientResource/Pages/ClientHistory.php', ['visits()->latest()' => 'programs()', "'duo.admin.resources.client-resource.pages.client-history'" => "'docs-history'"]);
    View::addLocation(tap(storage_path('framework/testing/docs-history'), function (string $folder): void {
        (new Filesystem)->ensureDirectoryExists($folder);
        file_put_contents("{$folder}/docs-history.blade.php", '<div>{{ $visits->count() }} visits</div>');
    }));

    resources(['pages' => ['edit' => $edit, 'history' => $history]]);
    $ada = client('Ada');
    $ada->programs()->create(['name' => 'First', 'sort' => 1]);

    open($edit, ['record' => $ada])->fillForm(['name' => 'Ada Obi'])->call('save')->assertNotified('Ada Obi is saved');
    expect($ada->refresh()->notes)->toStartWith('By ');
    $this->get("/test/people/{$ada->id}/client-history")->assertOk()->assertSee('1 visits');

    (new Filesystem)->deleteDirectory(storage_path('framework/testing/docs-history'));
});

test('every setting of a resource is described, and every method that can be replaced on its pages', function () {
    $docs = implode("\n", array_map(file_get_contents(...), glob(dirname(__DIR__, 3).'/docs/resources/*.md')));
    $source = implode("\n", array_map(file_get_contents(...), [...glob(dirname(__DIR__, 3).'/src/Panels/Resources/*.php'), ...glob(dirname(__DIR__, 3).'/src/Panels/Resources/*/*.php')]));

    preg_match_all("/::setting\('(\w+)'/", $source, $settings);
    $missing = array_filter(array_unique($settings[1]), fn (string $name): bool => ! str_contains($docs, "\${$name}"));

    foreach (['getFirstValues', 'beforeFill', 'afterFill', 'beforeValidate', 'afterValidate', 'changeData', 'beforeSave', 'saveRecord', 'afterSave', 'getSavedMessage', 'getRedirectUrl', 'getExtraButtons', 'getCancelUrl', 'getSaveLabel', 'getKeptFields', 'halt', 'fail'] as $method) {
        expect(method_exists(CreateRecord::class, $method))->toBeTrue("{$method}() doesn't exist");
        str_contains($docs, "{$method}(") || $missing[] = "{$method}()";
    }

    expect(array_values($missing))->toBe([]);
});

test('every method for tests is described, and no other', function () {
    $docs = file_get_contents(dirname(__DIR__, 3).'/docs/testing.md');
    $methods = collect((new ReflectionClass(PageTester::class))->getMethods(ReflectionMethod::IS_PUBLIC))->reject(fn (ReflectionMethod $method): bool => $method->isConstructor() || str_contains((string) $method->getDocComment(), '@internal'))->map->name;

    expect($methods->reject(fn (string $name): bool => str_contains($docs, "{$name}("))->values()->all())->toBe([]);

    preg_match_all('/(?:->|`)((?:assert|fill|call|open|search|sort|filter|clear|submit|close)\w*)\(/', $docs, $used);
    expect(array_values(array_diff(array_unique($used[1]), $methods->all(), ['assertOk', 'assertDatabaseHas', 'call'])))->toBe([]);
});
