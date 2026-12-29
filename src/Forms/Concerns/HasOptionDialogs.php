<?php

declare(strict_types=1);

namespace Duo\Forms\Concerns;

use Closure;
use Duo\Actions\Action;
use Duo\Actions\CreateAction;
use Duo\Actions\EditAction;
use Duo\Schemas\Components\Component;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

/** Makes a new option, or changes the chosen one, in a dialog on top of the form. */
trait HasOptionDialogs
{
    /** @var array{array<array-key, Component|null|false>|Closure, Closure|null}|null */
    private ?array $creates = null;

    /** @var array{array<array-key, Component|null|false>|Closure, Closure|null}|null */
    private ?array $edits = null;

    /**
     * Adds a button that makes a new option in a dialog, and then chooses it. With a relationship() the policy of the
     * related model says who may do that.
     *
     * @param  array<array-key, Component|null|false>|Closure  $schema  The fields to fill in
     * @param  Closure|null  $configure  Gets the $action, to change its texts or what it does. Whatever action() returns is chosen
     */
    public function createOption(array|Closure $schema, ?Closure $configure = null): static
    {
        $this->creates = [$schema, $configure];

        return $this;
    }

    /**
     * Adds a button that changes the chosen record in a dialog. Needs a relationship(). The select becomes live(), so that
     * the button is only there if something is chosen.
     *
     * @param  array<array-key, Component|null|false>|Closure  $schema  The fields to fill in
     * @param  Closure|null  $configure  Gets the $action
     */
    public function editOption(array|Closure $schema, ?Closure $configure = null): static
    {
        $this->edits = [$schema, $configure];

        return $this->isLive() ? $this : $this->live();
    }

    /** @return list<Action> */
    protected function getOwnActions(): array
    {
        return array_values(array_filter([$this->makeEditAction(), $this->makeCreateAction()]));
    }

    private function makeCreateAction(): ?Action
    {
        if ($this->creates === null) {
            return null;
        }

        [$schema, $configure] = $this->creates;
        $label = Str::lower($this->getLabel());

        $action = $this->hasRelationship()
            ? CreateAction::make('createOption')->model($this->getRelatedModel())->createAnother(false)
            : Action::make('createOption')->operation('create')->label(__('duo::actions.create', ['label' => $label]))->submitLabel(__('duo::actions.create_submit'));

        $action->icon(Symbol::Add)->schema($schema)->after(fn (mixed $result) => $this->choose($result));
        $configure === null || $this->evaluate($configure, ['action' => $action]);

        return $action;
    }

    private function makeEditAction(): ?Action
    {
        if ($this->edits === null) {
            return null;
        }

        if (! $this->hasRelationship() || $this->isMultiple()) {
            throw new LogicException('Duo: '.$this->describe().'->editOption() needs a ->relationship() with one record.');
        }

        [$schema, $configure] = $this->edits;
        $record = $this->remember('chosenRecord', fn (): ?Model => $this->getChosenRecord());

        if ($record === null) {
            return null;
        }

        $action = EditAction::make('editOption')->record($record)->icon(Symbol::Edit)->schema($schema)
            ->label(fn (EditAction $action): string => __('duo::actions.edit_title', ['label' => $action->getModelLabel()]));
        $configure === null || $this->evaluate($configure, ['action' => $action]);

        return $action;
    }

    /** Puts something new in the field, as if someone had chosen it. */
    private function choose(mixed $result): void
    {
        $value = $result instanceof Model ? $this->getOptionValue($result) : $result;

        if (! is_scalar($value)) {
            throw new LogicException('Duo: action() of '.$this->describe().'->createOption() has to return the new record, or the value of the new option.');
        }

        $old = $this->getState();
        $this->getSchema()->setValue($this->getPath(), $this->isMultiple() ? [...(array) $old, $value] : $value);
        $this->callAfterUpdated($old);
    }
}
