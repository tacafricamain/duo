<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Notifications\Notification;

/** Brings back a record that was deleted, for models with SoftDeletes. Only there if it was. */
class RestoreAction extends Action
{
    protected function setUp(): void
    {
        $this->icon('undo')->authorize('restore');
    }

    protected function fits(): bool
    {
        $record = $this->getRecord();

        return $record !== null && method_exists($record, 'trashed') && $record->trashed();
    }

    protected function getDefaultVariant(): string
    {
        return 'outlined';
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::actions.restore');
    }

    protected function work(): mixed
    {
        $record = $this->getRecord();

        if ($record !== null && method_exists($record, 'restore') && $record->restore() === false) {
            $this->fail(__('duo::actions.not_restored', ['label' => $this->getModelLabel()]));
        }

        return null;
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return __('duo::actions.restored', ['label' => $this->getModelLabel()]);
    }
}
