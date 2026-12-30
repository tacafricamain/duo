<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Panels\Contracts\DuoUser;
use Duo\Panels\Panel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Throwable;

/** A first test for a new resource, for Pest or PHPUnit. */
trait WritesResourceTest
{
    /**
     * @param  array{path: string, namespace: string, class: string, view: string, viewPath: string}  $place
     * @param  class-string<Model>  $model
     * @param  class-string<\Duo\Panels\Resources\Resource>|null  $parent
     */
    private function writeTest(array $place, ResourceCode $code, string $model, Panel $panel, ?string $parent): void
    {
        /** @var class-string<Model> $user */
        $user = config('auth.providers.users.model');
        $lacking = array_values(array_filter([$user, $model, ...($parent === null ? [] : [$parent::getModel()])], fn (string $class): bool => ! $this->hasFactory($class)));

        if ($lacking !== []) {
            $this->components->warn("There is no test, because {$lacking[0]} has no factory. Make one with: php artisan make:factory ".class_basename($lacking[0]).'Factory, and run this again with --force.');

            return;
        }

        $isPest = is_file(base_path('tests/Pest.php'));
        $tests = [];

        foreach ($this->describeTests($place['class'], $code, $model, $parent, is_subclass_of($user, DuoUser::class)) as $name => $lines) {
            $indent = $isPest ? '    ' : '        ';
            $body = implode("\n", array_map(fn (string $line): string => $line === '' ? '' : $indent.$line, $lines));
            $tests[] = $isPest ? "it('{$name}', function () {\n{$body}\n});" : '    public function test_it_'.str_replace(' ', '_', $name)."(): void\n    {\n{$body}\n    }";
        }

        $imports = ["{$place['namespace']}\\{$place['class']}", $user, $model, RefreshDatabase::class, Livewire::class, ...($parent === null ? [] : [$parent::getModel()])];

        if (! $isPest) {
            $imports[] = 'Tests\TestCase';
        }

        if ($panel->getId() !== Panel::get()->getId()) {
            $imports[] = Panel::class;
        }

        $this->generate($isPest ? 'resource-test.pest' : 'resource-test.phpunit', base_path("tests/Feature/Duo/{$place['class']}Test.php"), [
            'imports' => $this->imports($imports),
            'class' => "{$place['class']}Test",
            'user' => class_basename($user),
            'panel' => $panel->getId() === Panel::get()->getId() ? '' : "\n".($isPest ? '    ' : '        ')."Panel::get('{$panel->getId()}')->use();",
            'tests' => implode("\n\n", $tests),
        ]);
    }

    /** @param  class-string<Model>  $model */
    private function hasFactory(string $model): bool
    {
        try {
            $make = [$model, 'factory'];

            return is_callable($make) && $make() instanceof Factory;
        } catch (Throwable) {
            // The trait is there, and the class isn't.
            return false;
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string<\Duo\Panels\Resources\Resource>|null  $parent
     * @param  bool  $opensPanel  Whether the user model says who may enter. Until then nobody gets in, except on a developer's own computer, and a test isn't that
     * @return array<string, list<string>>
     */
    private function describeTests(string $resource, ResourceCode $code, string $model, ?string $parent, bool $opensPanel): array
    {
        $class = class_basename($model);
        $one = Str::camel($class);
        $many = Str::plural($one);
        $many = $many === $one ? "{$one}List" : $many;
        $words = Str::plural(Str::lower(Str::headline($class)));
        $word = Str::lower(Str::headline($class));
        $title = $code->guessTitle();
        $pages = $code->getPages();
        $filled = '$new->only(['.implode(', ', array_map(fn (string $name): string => "'{$name}'", $code->getFieldNames())).'])';

        if ($parent !== null) {
            $above = Str::camel(class_basename($parent::getModel()));

            return ["lists only the {$words} of one ".Str::lower(Str::headline($above)) => [
                "\${$above} = ".class_basename($parent::getModel()).'::factory()->create();',
                "\${$many} = {$class}::factory()->count(2)->for(\${$above})->create();",
                "\$other = {$class}::factory()->for(".class_basename($parent::getModel()).'::factory())->create();',
                '',
                "Livewire::test({$resource}::page('list'), ['".Str::snake(class_basename($parent::getModel()))."' => \${$above}])",
                "    ->assertSeeRecords(\${$many})",
                '    ->assertDontSeeRecords($other);',
            ]];
        }

        if (isset($pages['edit']) && ! isset($pages['list'])) {
            return ["saves the {$word}" => [
                "\$new = {$class}::factory()->make();",
                '',
                "Livewire::test({$resource}::page('edit'))",
                "    ->fillForm({$filled})",
                "    ->call('save')",
                '    ->assertHasNoFormErrors();',
                '',
                "\$this->assertDatabaseHas({$class}::class, ['{$title}' => \$new->{$title}]);",
            ]];
        }

        $isSimple = ! isset($pages['edit']);
        $tests = ["lists {$words}" => [
            "\${$many} = {$class}::factory()->count(3)->create();",
            '',
            ...$opensPanel ? ["\$this->get({$resource}::getUrl())->assertOk();", ''] : [],
            "Livewire::test({$resource}::page('list'))->assertSeeRecords(\${$many});",
        ]];

        $tests["adds one {$word}"] = $isSimple ? [
            "\$new = {$class}::factory()->make();",
            '',
            "Livewire::test({$resource}::page('list'))",
            "    ->callAction('create', {$filled})",
            '    ->assertNoDialogOpen();',
            '',
            "\$this->assertDatabaseHas({$class}::class, ['{$title}' => \$new->{$title}]);",
        ] : [
            "\$new = {$class}::factory()->make();",
            '',
            "Livewire::test({$resource}::page('create'))",
            "    ->fillForm({$filled})",
            "    ->call('save')",
            '    ->assertHasNoFormErrors()',
            '    ->assertNotified();',
            '',
            "\$this->assertDatabaseHas({$class}::class, ['{$title}' => \$new->{$title}]);",
        ];

        $tests["changes one {$word}"] = $isSimple ? [
            "\${$one} = {$class}::factory()->create();",
            "\$new = {$class}::factory()->make();",
            '',
            "Livewire::test({$resource}::page('list'))->callAction('edit', ['{$title}' => \$new->{$title}], record: \${$one});",
            '',
            "\$this->assertSame(\$new->{$title}, \${$one}->refresh()->{$title});",
        ] : [
            "\${$one} = {$class}::factory()->create();",
            "\$new = {$class}::factory()->make();",
            '',
            "Livewire::test({$resource}::page('edit'), ['record' => \${$one}])",
            "    ->fillForm(['{$title}' => \$new->{$title}])",
            "    ->call('save')",
            '    ->assertHasNoFormErrors();',
            '',
            "\$this->assertSame(\$new->{$title}, \${$one}->refresh()->{$title});",
        ];

        $tests["deletes one {$word}"] = [
            "\${$one} = {$class}::factory()->create();",
            '',
            "Livewire::test({$resource}::page('list'))->callAction('delete', record: \${$one})->assertDontSeeRecords(\${$one});",
        ];

        return $tests;
    }
}
