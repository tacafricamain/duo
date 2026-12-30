<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** A cell that you draw yourself, with a Blade view. The view gets $state, $record and $column. */
final class ViewColumn extends Column
{
    private ?string $view = null;

    /** @var array<string, mixed> */
    private array $data = [];

    /** @param  array<string, mixed>  $data  More for the view */
    public function view(string $view, array $data = []): static
    {
        $this->view = $view;
        $this->data = $data;

        return $this;
    }

    protected function hasControls(): bool
    {
        return true;
    }

    protected function draw(mixed $state, Model $record): string
    {
        /** @var view-string $view */
        $view = $this->view ?? throw new LogicException('Duo: '.$this->describe().' needs a view: ->view(\'clients.rating\').');

        return trim(view($view, [...$this->data, 'state' => $state, 'record' => $record, 'column' => $this])->render());
    }
}
