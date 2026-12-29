<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Schemas\Schema;

/** One dialog that is open. Between requests only the first four are kept, and the rest is found again. */
final class OpenDialog
{
    /**
     * @param  string  $id  Different every time a dialog opens, so that a second click on "Save" can't be about the next one
     * @param  string  $path  Finds the action. See Place::pathOf()
     * @param  string|null  $key  Of the record that its button was for
     * @param  array<string, mixed>  $arguments
     */
    public function __construct(
        public readonly string $id,
        public readonly string $path,
        public readonly ?string $key,
        public readonly array $arguments,
        public ?Action $action = null,
        public ?Schema $schema = null,
    ) {}

    /** @return array{string, string, string|null, array<string, mixed>} */
    public function toArray(): array
    {
        return [$this->id, $this->path, $this->key, $this->arguments];
    }
}
