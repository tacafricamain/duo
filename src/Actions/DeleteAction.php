<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

/** Deletes a record, after asking. If the model has SoftDeletes, the message afterwards has an Undo button. */
class DeleteAction extends Action
{
    protected function setUp(): void
    {
        $this->icon('delete')->danger()->requiresConfirmation()->authorize('delete');
    }

    protected function fits(): bool
    {
        $record = $this->getRecord();

        return $record === null || ! method_exists($record, 'trashed') || ! $record->trashed();
    }

    protected function getDefaultVariant(): string
    {
        return 'outlined';
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::actions.delete');
    }

    protected function getDefaultDialogTitle(): string
    {
        return __('duo::actions.delete_title', ['label' => $this->getModelLabel()]);
    }

    protected function getDefaultDialogText(): string
    {
        $model = $this->getModel();

        return __($model !== null && self::softDeletes($model) ? 'duo::actions.sure' : 'duo::actions.forever');
    }

    protected function work(): mixed
    {
        // An event of the model can say no.
        if ($this->getRecord()?->delete() === false) {
            $this->fail(__('duo::actions.not_deleted', ['label' => $this->getModelLabel()]));
        }

        return null;
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        $record = $this->getRecord();
        $undo = $record instanceof Model && self::softDeletes($record) ? Undo::for($record) : null;

        return Notification::make(__('duo::actions.deleted', ['label' => $this->getModelLabel()]))->success()
            ->actions($undo === null ? [] : [new UndoButton($undo, $this->getLivewire())]);
    }
}
