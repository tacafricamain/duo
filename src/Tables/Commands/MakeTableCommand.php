<?php

declare(strict_types=1);

namespace Duo\Tables\Commands;

use Duo\Support\WritesFiles;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ReflectionClass;

use function Laravel\Prompts\text;

final class MakeTableCommand extends Command
{
    use WritesFiles;

    protected $signature = 'make:duo-table
        {name? : Such as "Clients"}
        {--model= : The model it lists, if the name doesn\'t say so}
        {--generate : Write columns and filters for what is in the database}
        {--force : Replace the file if it exists}';

    protected $description = 'Make a class that describes a Duo table, to use on more than one page';

    public function handle(): int
    {
        $name = (string) ($this->argument('name') ?? text('What does the table list?', placeholder: 'Clients', required: true));

        try {
            $class = 'Duo\\Tables\\'.$this->className(Str::replaceEnd('Table', '', trim($name))).'Table';
            $model = $this->findModel(Str::singular(Str::beforeLast(class_basename($class), 'Table')));
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return self::FAILURE;
        }

        $guess = $this->option('generate') ? new Guess(new $model) : null;

        if ($guess !== null && ! $guess->hasTable()) {
            $this->components->error("{$model} has no table in the database yet. Run php artisan migrate first.");

            return self::FAILURE;
        }

        $done = $this->generate('table', app_path(str_replace('\\', '/', $class).'.php'), [
            'namespace' => $this->laravel->getNamespace().Str::beforeLast($class, '\\'),
            'class' => class_basename($class),
            'imports' => $this->imports([$model, ...$guess?->getImports() ?? ['Duo\\Tables\\Columns\\TextColumn']]),
            'model' => class_basename($model),
            'columns' => implode("\n                ", $guess?->getColumns() ?: ["TextColumn::make('id'),"]),
            'filters' => implode("\n                ", $guess?->getFilters() ?: ['//']),
        ]);

        return $done ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return class-string<Model>
     *
     * @throws InvalidArgumentException
     */
    private function findModel(string $guess): string
    {
        $asked = $this->option('model');
        $name = str_replace('/', '\\', trim((string) ($asked ?? $guess), '/\\'));

        foreach ([$name, $this->laravel->getNamespace()."Models\\{$name}", $this->laravel->getNamespace().$name] as $class) {
            if (is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
                return (new ReflectionClass($class))->getName();
            }
        }

        throw new InvalidArgumentException("There is no model called \"{$name}\". ".($asked === null ? 'Name the right one with --model=.' : 'Make it with: php artisan make:model '.class_basename($name)));
    }

    /** @param  list<class-string|string>  $classes */
    private function imports(array $classes): string
    {
        $classes = array_unique([...$classes, 'Duo\\Tables\\Table']);
        sort($classes);

        return implode("\n", array_map(fn (string $class): string => "use {$class};", $classes));
    }
}
