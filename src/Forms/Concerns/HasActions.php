<?php

declare(strict_types=1);

namespace Duo\Forms\Concerns;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;

/** Lets a field have buttons of its own. */
trait HasActions
{
    /** @var list<Action|ActionGroup|null|false> */
    private array $actions = [];

    /**
     * Buttons in the field, or beside it. They aren't there while the field can't be changed.
     *
     * @param  list<Action|ActionGroup|null|false>  $actions  In their closures, $state is the value of this field, and $set changes it
     */
    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    protected function parts(): array
    {
        return $this->isEditable() ? array_values(array_filter([...$this->actions, ...$this->getOwnActions()])) : [];
    }

    /** @return list<Action> Those that Duo adds itself */
    protected function getOwnActions(): array
    {
        return [];
    }
}
