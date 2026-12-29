<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Shows the values of a record, and saves what was changed. */
class EditAction extends Action
{
    protected function setUp(): void
    {
        $this->icon('edit')->operation('edit')->authorize('update');
    }

    protected function getDefaultVariant(): string
    {
        return 'outlined';
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::actions.edit');
    }

    protected function getDefaultDialogTitle(): string
    {
        return __('duo::actions.edit_title', ['label' => $this->getModelLabel()]);
    }

    protected function getDefaultSubmitLabel(): string
    {
        return __('duo::actions.save');
    }

    protected function work(): ?Model
    {
        $record = $this->getRecord() ?? throw new LogicException('Duo: '.$this->describe().' needs ->record($client), or a button made with ->for($client).');
        $schema = $this->getSchema() ?? throw new LogicException('Duo: '.$this->describe().' has no ->schema() to fill in.');

        return $schema->saveTo($record, $this->getData() ?? []);
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return __('duo::actions.saved');
    }
}
