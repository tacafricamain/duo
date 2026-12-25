<?php

declare(strict_types=1);

namespace Duo\Schemas;

/** Changes the value of another field: `$set('slug', 'new-client')`. Names work as in Get. */
final readonly class Set
{
    public function __construct(private Schema $schema, private string $path) {}

    public function __invoke(string $name, mixed $value): void
    {
        $this->schema->setValue(Path::join($this->path, $name, $this->schema->getStatePath()), $value);
    }
}
