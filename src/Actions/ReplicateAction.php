<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Duo\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Makes a copy of a record. With a schema() people can change the values of the copy first. */
class ReplicateAction extends Action
{
    /** @var list<string> */
    private array $except = [];

    private ?Closure $beforeSaved = null;

    protected function setUp(): void
    {
        $this->icon('content_copy')->operation('create')->authorize('replicate');
    }

    /** @param  list<string>  $columns  Columns that the copy doesn't get, such as a unique number */
    public function except(array $columns): static
    {
        $this->except = $columns;

        return $this;
    }

    /** @param  Closure  $change  Changes the copy, which is $replica, before it is saved: fn (Client $replica) => $replica->name .= ' (copy)' */
    public function beforeReplicaSaved(Closure $change): static
    {
        $this->beforeSaved = $change;

        return $this;
    }

    protected function getDefaultVariant(): string
    {
        return 'outlined';
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::actions.replicate');
    }

    protected function getDefaultDialogTitle(): string
    {
        return __('duo::actions.replicate_title', ['label' => $this->getModelLabel()]);
    }

    protected function work(): Model
    {
        $record = $this->getRecord() ?? throw new LogicException('Duo: '.$this->describe().' needs ->record($client), or a button made with ->for($client).');
        $replica = $record->replicate($this->except);
        $this->evaluate($this->beforeSaved, ['replica' => $replica]);
        $data = $this->getData();

        if ($data !== null && $this->getSchema() !== null) {
            return $this->getSchema()->saveTo($replica, $data);
        }

        $replica->save();

        return $replica;
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return __('duo::actions.replicated', ['label' => $this->getModelLabel()]);
    }
}
