<?php

declare(strict_types=1);

namespace Duo\Actions\Views;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Illuminate\Contracts\Support\Htmlable;
use IteratorAggregate;
use Traversable;

/**
 * Actions beside each other, without those that this user may not see. Print it, or go through it in a loop.
 *
 * @implements IteratorAggregate<int, ActionView|GroupView>
 */
final class ActionList implements Htmlable, IteratorAggregate
{
    /** @var list<ActionView|GroupView>|null */
    private ?array $views = null;

    /** @param  iterable<Action|ActionGroup|ActionView|GroupView|null|false>  $actions */
    public function __construct(private readonly iterable $actions) {}

    /** @return list<ActionView|GroupView> */
    public function all(): array
    {
        if ($this->views === null) {
            $this->views = [];

            foreach ($this->actions as $action) {
                $view = $action instanceof Action || $action instanceof ActionGroup ? $action->toView() : $action;

                if ($view) {
                    $this->views[] = $view;
                }
            }
        }

        return $this->views;
    }

    public function getIterator(): Traversable
    {
        yield from $this->all();
    }

    public function isEmpty(): bool
    {
        return $this->all() === [];
    }

    public function toHtml(): string
    {
        return implode('', array_map(fn (ActionView|GroupView $action): string => $action->toHtml(), $this->all()));
    }
}
