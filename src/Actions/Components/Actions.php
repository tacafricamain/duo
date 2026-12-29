<?php

declare(strict_types=1);

namespace Duo\Actions\Components;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Views\ComponentView;

/** A row of buttons between the fields of a form. */
final class Actions extends Component
{
    protected string $view = 'duo::actions.row';

    private string $align = 'start';

    /** @param  list<Action|ActionGroup|null|false>  $actions */
    private function __construct(private readonly array $actions)
    {
        $this->columnSpan('full');
    }

    /** @param  list<Action|ActionGroup|null|false>  $actions */
    public static function make(array $actions): static
    {
        return new self($actions);
    }

    /** @param  'start'|'center'|'end'  $align */
    public function align(string $align): static
    {
        $this->align = $align;

        return $this;
    }

    protected function parts(): array
    {
        return array_values(array_filter($this->actions));
    }

    public function toView(): ?ComponentView
    {
        // Without buttons for this person there is no row.
        return $this->isVisible() && $this->viewParts() !== [] ? parent::toView() : null;
    }

    protected function props(): array
    {
        return ['actions' => $this->viewParts(), 'align' => $this->align];
    }
}
