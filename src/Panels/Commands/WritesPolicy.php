<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** A policy for the model of a new resource, or what is missing in the one it has. */
trait WritesPolicy
{
    /** @param  class-string<Model>  $model */
    private function writePolicy(string $model, bool $softDeletes): void
    {
        // Whether the method is about one record.
        $methods = ['viewAny' => false, 'view' => true, 'create' => false, 'update' => true, 'delete' => true, ...($softDeletes ? ['restore' => true, 'forceDelete' => true] : [])];
        $policy = Gate::getPolicyFor($model);

        if (is_object($policy)) {
            $missing = array_filter(array_keys($methods), fn (string $method): bool => ! method_exists($policy, $method));
            $missing === [] || method_exists($policy, '__call') || $this->components->warn($policy::class.' has no '.implode('(), ', $missing).'(). Duo refuses what a policy says nothing about.');

            return;
        }

        /** @var class-string<Model> $user */
        $user = config('auth.providers.users.model');
        $namespace = $this->laravel->getNamespace();
        $inModels = Str::startsWith($model, "{$namespace}Models\\") ? Str::after($model, "{$namespace}Models\\") : class_basename($model);
        $class = "Policies\\{$inModels}Policy";
        $variable = Str::camel(class_basename($model));
        // Someone who is both, as in a policy for users.
        $variable = $variable === 'user' ? 'other' : $variable;
        $lines = [];

        foreach ($methods as $method => $isAboutRecord) {
            $lines[] = "    public function {$method}(".class_basename($user).' $user'.($isAboutRecord ? ', '.class_basename($model)." \${$variable}" : '')."): bool\n    {\n        return true;\n    }";
        }

        $isWritten = $this->generate('policy', app_path(str_replace('\\', '/', $class).'.php'), [
            'namespace' => $namespace.Str::beforeLast($class, '\\'),
            'class' => class_basename($class),
            'imports' => $this->imports([$user, $model]),
            'plural' => Str::plural(Str::lower(Str::headline(class_basename($model)))),
            'methods' => implode("\n\n", $lines),
        ]);

        $isWritten && $this->components->warn('Everyone who can sign in to the panel may do everything with it. Say who may do what in that policy.');
    }
}
