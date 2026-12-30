<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Duo\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use LogicException;

/**
 * Asks for the values of a new record, and saves it:
 *
 *     CreateAction::make()->model(Client::class)->schema([TextInput::make('name')->required()])
 */
class CreateAction extends Action
{
    /** The name of the second button. */
    private const string ANOTHER = 'another';

    private bool $createsAnother = true;

    /** @var list<string> */
    private array $keeping = [];

    private ?Closure $makes = null;

    protected function setUp(): void
    {
        $this->icon('add')->operation('create')->authorize('create');
    }

    /**
     * Whether there is a second button that saves and starts the next one.
     *
     * @param  list<string>  $keeping  Fields that keep their value for the next one, such as the doctor of several clients
     */
    public function createAnother(bool $creates = true, array $keeping = []): static
    {
        $this->createsAnother = $creates;
        $this->keeping = $keeping;

        return $this;
    }

    /** @param  Closure  $make  Returns the new record to fill in and save, such as one that already belongs to something: fn () => $client->visits()->make() */
    public function newRecordUsing(Closure $make): static
    {
        $this->makes = $make;

        return $this;
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::actions.create', ['label' => $this->getModelLabel()]);
    }

    protected function getDefaultSubmitLabel(): string
    {
        return __('duo::actions.create_submit');
    }

    /** @return array<string, string|Closure> */
    protected function getExtraSubmits(): array
    {
        return [...parent::getExtraSubmits(), ...($this->createsAnother ? [self::ANOTHER => (string) __('duo::actions.create_another')] : [])];
    }

    public function startsAgain(?string $button): bool
    {
        return $button === self::ANOTHER;
    }

    public function getKeptValues(): array
    {
        $schema = $this->getSchema();

        return $schema === null ? [] : Arr::only((array) $schema->getRawValue($schema->getStatePath()), $this->keeping);
    }

    /** The record around it, such as the client on whose page an invoice is made, isn't the one to fill in. */
    protected function getRecordToFill(): ?Model
    {
        return null;
    }

    protected function work(): ?Model
    {
        $class = $this->getModel() ?? throw new LogicException('Duo: '.$this->describe().' needs to know what to make: ->model(Client::class).');
        $schema = $this->getSchema() ?? throw new LogicException('Duo: '.$this->describe().' has no ->schema() to fill in.');

        $record = $this->makes === null ? new $class : $this->evaluate($this->makes);

        return $record instanceof Model ? $schema->saveTo($record, $this->getData() ?? []) : throw new LogicException('Duo: the closure in newRecordUsing() of '.$this->describe().' has to return a record.');
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return __('duo::actions.created', ['label' => $this->getModelLabel()]);
    }
}
