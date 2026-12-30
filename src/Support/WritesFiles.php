<?php

declare(strict_types=1);

namespace Duo\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpToken;

/** Writes the files of the make: commands. */
trait WritesFiles
{
    /**
     * Writes a new file from a template. Yours in stubs/duo win over Duo's own.
     *
     * @param  array<string, string>  $values
     */
    private function generate(string $stub, string $path, array $values): bool
    {
        if (is_file($path) && ! $this->option('force')) {
            $this->components->error($this->short($path).' exists already. Add --force to replace it.');

            return false;
        }

        $own = base_path("stubs/duo/{$stub}.stub");
        $text = (string) file_get_contents(is_file($own) ? $own : dirname(__DIR__, 2)."/stubs/{$stub}.stub");

        foreach ($values as $name => $value) {
            $text = str_replace("{{ {$name} }}", $value, $text);
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $text);
        $this->components->info($this->short($path).' created.');

        return true;
    }

    /** @param  list<string>  $classes */
    private function imports(array $classes): string
    {
        $classes = array_unique($classes);
        sort($classes);

        return implode("\n", array_map(fn (string $class): string => "use {$class};", $classes));
    }

    private function short(string $path): string
    {
        return str_replace('\\', '/', Str::after($path, base_path().DIRECTORY_SEPARATOR));
    }

    /**
     * "Shop/open orders" becomes "Shop\OpenOrders".
     *
     * @throws InvalidArgumentException
     */
    private function className(string $name): string
    {
        $parts = [];

        foreach (array_filter(preg_split('#[/\\\\]+#', $name) ?: []) as $part) {
            $parts[] = $part = (string) preg_replace('/[^A-Za-z0-9_]/', '', Str::studly(Str::ascii($part)));

            // PHP keeps words such as "List" for itself, and the last seven are in use in the new files.
            if (preg_match('/^[A-Za-z_]/', $part) !== 1 || PhpToken::tokenize("<?php {$part}")[1]->id !== T_STRING
                || in_array(strtolower($part), ['int', 'float', 'bool', 'string', 'true', 'false', 'null', 'void', 'iterable', 'object', 'mixed', 'never', 'self', 'parent', 'page', 'cluster', 'widget', 'field', 'symbol', 'column', 'model'], true)) {
                throw new InvalidArgumentException("\"{$part}\" can't be the name of a class here. Choose another name.");
            }
        }

        return $parts === [] ? throw new InvalidArgumentException('This needs a name.') : implode('\\', $parts);
    }
}
