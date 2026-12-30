<?php

declare(strict_types=1);

namespace Duo\Support\Models;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use ReflectionClass;

/** For commands that write code for a model, and have a --model option. */
trait FindsModel
{
    /**
     * The model from --model, or the one that the name of the new class suggests.
     *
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

    /**
     * @param  class-string<Model>  $model
     *
     * @throws InvalidArgumentException
     */
    private function describeModel(string $model): ModelTable
    {
        $table = new ModelTable(new $model);

        return $table->exists() ? $table : throw new InvalidArgumentException("{$model} has no table in the database yet. Run php artisan migrate first.");
    }
}
