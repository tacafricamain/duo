<?php

declare(strict_types=1);

namespace Duo\Support;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use ReflectionFunction;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

/**
 * Runs a closure from a definition, such as `->visible(fn (Get $get, Client $record) => ...)`, and gives it what it asks for:
 * by name, by type, or else from Laravel's container.
 */
final class Evaluator
{
    /**
     * Everything on offer is wrapped in a closure, so that nothing is looked up unless it is asked for.
     *
     * @param  array<string, Closure(): mixed>  $named
     * @param  array<class-string, Closure(): mixed>  $typed
     */
    public static function run(Closure $closure, array $named, array $typed, string $where): mixed
    {
        $values = [];

        foreach ((new ReflectionFunction($closure))->getParameters() as $parameter) {
            if (! $parameter->isVariadic()) {
                $values[] = self::find($parameter, $named, $typed, $where);
            }
        }

        return $closure(...$values);
    }

    /**
     * @param  array<string, Closure(): mixed>  $named
     * @param  array<class-string, Closure(): mixed>  $typed
     */
    private static function find(ReflectionParameter $parameter, array $named, array $typed, string $where): mixed
    {
        $name = $parameter->getName();

        if (isset($named[$name])) {
            $value = $named[$name]();

            if ($value === null && ! $parameter->allowsNull()) {
                throw new LogicException("Duo: \${$name} is empty in a closure of {$where}. Write ?{$parameter->getType()} \${$name} if that can happen.");
            }

            return $value;
        }

        $classes = self::classes($parameter);

        foreach ($classes as $class) {
            foreach ($typed as $type => $value) {
                if (is_a($type, $class, true)) {
                    return $value();
                }

                // The record is offered as Model, and asked for as Client.
                if (is_a($class, $type, true)) {
                    $found = $value();

                    if ($found instanceof $class) {
                        return $found;
                    }
                }
            }

            // The container would make a new, empty record, which is never what is meant.
            if (is_a($class, Model::class, true)) {
                return $parameter->allowsNull() ? null : throw new LogicException("Duo: there is no {$class} yet in a closure of {$where}. Write ?".class_basename($class)." \${$name} if that can happen.");
            }
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        if ($classes !== []) {
            return Container::getInstance()->make($classes[0]);
        }

        throw new LogicException("Duo: a closure of {$where} asks for \${$name}, which doesn't exist. It can have: $".implode(', $', array_keys($named)).', or any class from the container.');
    }

    /** @return list<class-string> */
    private static function classes(ReflectionParameter $parameter): array
    {
        $type = $parameter->getType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $classes = [];

        foreach ($types as $type) {
            if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
                /** @var class-string $class */
                $class = $type->getName();
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
