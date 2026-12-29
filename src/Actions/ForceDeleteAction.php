<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Notifications\Notification;

/** Deletes for good what was deleted before, for models with SoftDeletes. */
class ForceDeleteAction extends Action
{
    protected function setUp(): void
    {
        $this->icon('delete')->danger()->requiresConfirmation()->authorize('forceDelete');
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
        return __('duo::actions.force_delete');
    }

    protected function getDefaultDialogTitle(): string
    {
        return __('duo::actions.force_delete_title', ['label' => $this->getModelLabel()]);
    }

    protected function getDefaultDialogText(): string
    {
        return __('duo::actions.forever');
    }

    protected function work(): mixed
    {
        $record = $this->getRecord();

        if ($record !== null && $record->forceDelete() === false) {
            $this->fail(__('duo::actions.not_deleted', ['label' => $this->getModelLabel()]));
        }

        return null;
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        return __('duo::actions.force_deleted', ['label' => $this->getModelLabel()]);
    }
}
