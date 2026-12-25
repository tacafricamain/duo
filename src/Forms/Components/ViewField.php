<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use Duo\Schemas\Components\Field;
use LogicException;

/** A field with a Blade view of your own, for something you need once. To use it more often, make a class: php artisan make:duo-field. */
final class ViewField extends Field
{
    protected string $view = '';

    protected bool $drawsState = true;

    /** @var array<string, mixed>|Closure */
    private array|Closure $data = [];

    private bool $isList = false;

    /** @param  array<string, mixed>|Closure  $data  Variables for the view */
    public function viewData(array|Closure $data): static
    {
        $this->data = $data;

        return $this;
    }

    /** For a field whose value is a list. */
    public function list(bool $isList = true): static
    {
        $this->isList = $isList;

        return $this;
    }

    public function accepts(mixed $value): bool
    {
        return $this->isList ? is_array($value) || $value === null : parent::accepts($value);
    }

    protected function getTypeRules(): array
    {
        return $this->isList ? ['array'] : [];
    }

    protected function props(): array
    {
        $this->view !== '' || throw new LogicException('Duo: '.$this->describe().' needs a view: ->view(\'forms.my-field\').');

        return (array) $this->evaluate($this->data);
    }
}
