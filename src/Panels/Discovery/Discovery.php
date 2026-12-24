<?php

declare(strict_types=1);

namespace Duo\Panels\Discovery;

use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

final class Discovery
{
    /**
     * Every class in a folder that extends the given one and can be used.
     *
     * @template T of object
     *
     * @param  class-string<T>  $extends
     * @return list<class-string<T>>
     */
    public static function classes(string $folder, string $namespace, string $extends): array
    {
        if (! is_dir($folder)) {
            return [];
        }

        $found = [];

        foreach (Finder::create()->files()->name('*.php')->in($folder)->sortByName() as $file) {
            $class = trim($namespace, '\\').'\\'.Str::of($file->getRelativePathname())->beforeLast('.php')->replace('/', '\\');

            if (class_exists($class) && is_subclass_of($class, $extends) && (new ReflectionClass($class))->isInstantiable()) {
                $found[] = $class;
            }
        }

        return $found;
    }
}
