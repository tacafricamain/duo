<?php

declare(strict_types=1);

namespace Duo\Tables\Commands;

use Duo\Support\Models\FindsModel;
use Duo\Support\WritesFiles;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Table;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function Laravel\Prompts\text;

final class MakeTableCommand extends Command
{
    use FindsModel;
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
            $guess = $this->option('generate') ? new Guess($this->describeModel($model)) : null;
        } catch (InvalidArgumentException $wrong) {
            $this->components->error($wrong->getMessage());

            return self::FAILURE;
        }

        $done = $this->generate('table', app_path(str_replace('\\', '/', $class).'.php'), [
            'namespace' => $this->laravel->getNamespace().Str::beforeLast($class, '\\'),
            'class' => class_basename($class),
            'imports' => $this->imports([$model, Table::class, ...$guess?->getImports() ?? [TextColumn::class]]),
            'model' => class_basename($model),
            'columns' => implode("\n                ", $guess?->getColumns() ?: ["TextColumn::make('id'),"]),
            'filters' => implode("\n                ", $guess?->getFilters() ?: ['//']),
        ]);

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
