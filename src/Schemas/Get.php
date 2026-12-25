<?php

declare(strict_types=1);

namespace Duo\Schemas;

/**
 * Reads the value of another field: `$get('type')`.
 *
 * Names are looked up beside the component that asks. `../` goes one level up, and `/` starts at the top of the form.
 */
final readonly class Get
{
    public function __construct(private Schema $schema, private string $path) {}

    public function __invoke(string $name): mixed
    {
        return $this->schema->value(Path::join($this->path, $name, $this->schema->getStatePath()));
    }
}
