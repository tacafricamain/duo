<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Duo\Schemas\Concerns\HasChildren;
use Duo\Schemas\Concerns\HasRelationship;
use Duo\Schemas\Path;
use Duo\Schemas\Schema;

/** A component that arranges others. */
abstract class Layout extends Component
{
    use HasChildren;
    use HasRelationship;

    protected bool $isWide = true;

    private ?string $childPath = null;

    public function attachTo(Schema $schema, ?Component $parent, string $key): void
    {
        parent::attachTo($schema, $parent, $key);

        // What is inside belongs to another schema until it is attached again.
        $this->attached = null;
    }

    /** Keeps the values of what is inside in an array of their own: with "address", a field "city" is at address.city. */
    public function statePath(string $path): static
    {
        $this->childPath = $path;

        return $this;
    }

    public function getChildPath(): string
    {
        return Path::join($this->getContainerPath(), $this->childPath ?? $this->relationship ?? '');
    }

    /** How many fields inside have an error. */
    protected function countErrors(): int
    {
        $count = function (array $components) use (&$count): int {
            $errors = 0;

            foreach ($components as $component) {
                $errors += $component instanceof Field && $component->isShown() && $this->getSchema()->getErrors($component->getPath()) !== [] ? 1 : 0;
                $errors += $count($component->getChildren());
            }

            return $errors;
        };

        return $count($this->getChildren());
    }

    /** For the heading of a section inside another. */
    protected function countAround(string $class): int
    {
        for ($count = 0, $around = $this->getParent(); $around !== null; $around = $around->getParent()) {
            $count += $around instanceof $class ? 1 : 0;
        }

        return $count;
    }
}
