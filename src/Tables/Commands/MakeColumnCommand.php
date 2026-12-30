<?php

declare(strict_types=1);

namespace Duo\Tables\Commands;

use Duo\Support\WritesFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function Laravel\Prompts\text;

final class MakeColumnCommand extends Command
{
    use WritesFiles;

    protected $signature = 'make:duo-column
        {name? : Such as "StarRating"}
        {--force : Replace the files if they exist}';

    protected $description = 'Make a column of your own for Duo tables: a class and a view';

    public function handle(): int
    {
        $name = (string) ($this->argument('name') ?? text('What is the column called?', placeholder: 'StarRating', required: true));

        try {
            $class = "Duo\\Columns\\{$this->className($name)}";
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return self::FAILURE;
        }

        $view = implode('.', array_map(Str::kebab(...), explode('\\', $class)));

        $done = $this->generate('column', app_path(str_replace('\\', '/', $class).'.php'), [
            'namespace' => $this->laravel->getNamespace().Str::beforeLast($class, '\\'),
            'class' => class_basename($class),
            'view' => $view,
        ]) && $this->generate('column.blade', resource_path('views/'.str_replace('.', '/', $view).'.blade.php'), []);

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
