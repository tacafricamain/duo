<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Forms\Form;
use Duo\Panels\Panel;
use Duo\Support\Models\FindsModel;
use Duo\Tables\Table;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function Laravel\Prompts\text;

final class MakeResourceCommand extends Command
{
    use ChoosesPanel;
    use FindsModel;
    use GeneratesFiles;
    use WritesPolicy;
    use WritesResourceTest;

    protected $signature = 'make:duo-resource
        {name? : The model it is about, such as "Client"}
        {--generate : Write fields, columns and filters for what is in the database}
        {--view : Add a page to look at a record}
        {--simple : One page with a list, and dialogs to add and change a record}
        {--singular : One page for the only record there is, such as the details of the company}
        {--separate : Put the form and the table in files of their own}
        {--parent= : The resource it is a part of, such as "ClientResource"}
        {--model= : The model, if the name doesn\'t say so}
        {--panel= : The id of the panel}
        {--force : Replace the files if they exist}';

    protected $description = 'Make a resource for a Duo panel: a list, and pages to add and change a record';

    public function handle(): int
    {
        if (($panel = $this->panel()) === null) {
            return self::FAILURE;
        }

        $name = Str::replaceEnd('Resource', '', trim((string) ($this->argument('name') ?? text('Which model is it about?', placeholder: 'Client', required: true))));

        if (count(array_filter([$this->option('simple'), $this->option('singular'), $this->option('view')])) > 1) {
            $this->components->error('Use only one of --view, --simple and --singular.');

            return self::FAILURE;
        }

        try {
            $model = $this->findModel($name);
            $table = $this->describeModel($model);
            $parent = $this->findParent($panel);
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return self::FAILURE;
        }

        // "Shop/Order" and "App\Models\Order" are both fine.
        $place = $this->place($panel, 'Resources', Str::after($name, 'Models\\').'Resource');

        if ($place === null) {
            return self::FAILURE;
        }

        $code = new ResourceCode($table, (bool) $this->option('generate'), (bool) $this->option('simple'), (bool) $this->option('singular'), (bool) $this->option('view'), $parent);

        if (! $this->writeResource($place, $code, $model, $parent)) {
            return self::FAILURE;
        }

        $this->writePolicy($model, $table->softDeletes());
        $this->writeTest($place, $code, $model, $panel, $parent);
        $this->explain($place, $parent, $panel);
        $this->forgetSavedList();

        return self::SUCCESS;
    }

    /**
     * @return class-string<\Duo\Panels\Resources\Resource>|null
     *
     * @throws InvalidArgumentException
     */
    private function findParent(Panel $panel): ?string
    {
        $asked = $this->option('parent');

        if ($asked === null) {
            return null;
        }

        $names = [trim(str_replace('/', '\\', (string) $asked), '\\'), Str::studly(Str::replaceEnd('Resource', '', (string) $asked)).'Resource'];

        return array_find($panel->getResources(), fn (string $resource): bool => in_array($resource, $names, true) || in_array(class_basename($resource), $names, true))
            ?? throw new InvalidArgumentException("There is no resource called \"{$asked}\" in this panel. Make it first with: php artisan make:duo-resource ".Str::replaceEnd('Resource', '', (string) $asked));
    }

    /**
     * @param  array{path: string, namespace: string, class: string, view: string, viewPath: string}  $place
     * @param  class-string<Model>  $model
     * @param  class-string<\Duo\Panels\Resources\Resource>|null  $parent
     */
    private function writeResource(array $place, ResourceCode $code, string $model, ?string $parent): bool
    {
        $isSeparate = (bool) $this->option('separate');
        $base = Str::replaceEnd('Resource', '', $place['class']);
        $folder = Str::beforeLast($place['path'], '.php');
        $own = "{$place['namespace']}\\{$place['class']}";
        $imports = $code->getImports($isSeparate);

        if ($isSeparate) {
            $imports[] = "{$own}\\{$base}Form";
            $this->option('singular') || $imports[] = "{$own}\\{$base}Table";
        }

        if ($parent !== null && Str::beforeLast($parent, '\\') !== $place['namespace']) {
            $imports[] = $parent;
        }

        $fields = implode("\n            ", $code->getFields());

        $done = $this->generate('resource', $place['path'], [
            ...$place,
            'imports' => $this->imports($imports),
            'model' => class_basename($model),
            'settings' => $code->describeSettings(class_basename($model)),
            'form' => "\n    public static function form(Form \$form): Form\n    {\n        return ".($isSeparate ? "{$base}Form::configure(\$form)" : "\$form->columns(2)->schema([\n            {$fields}\n        ])").";\n    }\n",
            'table' => $this->option('singular') ? '' : "\n    public static function table(Table \$table): Table\n    {\n        return ".($isSeparate ? "{$base}Table::configure(\$table);" : "\$table\n            ".$code->describeTable('            '))."\n    }\n",
            'pages' => $code->describePages(),
        ]);

        if (! $done || ! $isSeparate) {
            return $done;
        }

        return $this->generate('form', "{$folder}/{$base}Form.php", [
            'namespace' => $own,
            'class' => "{$base}Form",
            'imports' => $this->imports([Form::class, ...$code->getFormImports()]),
            'fields' => implode("\n                ", $code->getFields()),
        ]) && ($this->option('singular') || $this->generate('resource-table', "{$folder}/{$base}Table.php", [
            'namespace' => $own,
            'class' => "{$base}Table",
            'imports' => $this->imports([Table::class, ...$code->getTableImports()]),
            'table' => $code->describeTable('            '),
        ]));
    }

    /**
     * What is left to do by hand.
     *
     * @param  array{path: string, namespace: string, class: string, view: string, viewPath: string}  $place
     * @param  class-string<\Duo\Panels\Resources\Resource>|null  $parent
     */
    private function explain(array $place, ?string $parent, Panel $panel): void
    {
        if ($parent !== null) {
            $this->components->info("To reach it from a page of {$parent}, add this there:");
            $this->line("    public static function getRecordPages(): array\n    {\n        return ['edit', {$place['class']}::class];\n    }\n");
        }

        // The provider of an older panel only looks for pages and widgets.
        if (! $panel->findsResourcesIn($place['path']) && ! in_array("{$place['namespace']}\\{$place['class']}", $panel->getResources(), true)) {
            $this->components->warn("The panel doesn't look for resources yet. Add ->discoverResources() to its provider, or ->resources([{$place['class']}::class]).");
        }
    }
}
