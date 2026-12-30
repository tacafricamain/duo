<?php

declare(strict_types=1);

namespace Duo\Tables\Actions;

use Duo\Actions\Undo;
use Duo\Actions\UndoButton;
use Duo\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Deletes the selected records, after asking. If the model has SoftDeletes, the message afterwards has an Undo button. */
class DeleteBulkAction extends BulkAction
{
    /** More would make the button for undoing it too big to send. */
    private const int UNDOES = 1000;

    /** @var list<int|string>|null */
    private ?array $undo = [];

    protected function setUp(): void
    {
        $this->icon('delete')->danger()->requiresConfirmation()->authorize('delete');
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::tables.delete_many');
    }

    protected function getDefaultDialogTitle(): string
    {
        return $this->countWords('delete_many_title');
    }

    protected function getDefaultDialogText(): string
    {
        $model = $this->getModel();

        return __($model !== null && self::softDeletes($model) ? 'duo::actions.sure' : 'duo::actions.forever');
    }

    protected function fits(): bool
    {
        return $this->getTable()->getDeletedShown() !== 'only';
    }

    protected function hasWork(): bool
    {
        return true;
    }

    protected function suits(Model $record): bool
    {
        return ! method_exists($record, 'trashed') || ! $record->trashed();
    }

    protected function workOn(Model $record): mixed
    {
        if ($record->delete() === false) {
            return false;
        }

        if ($this->undo !== null && self::softDeletes($record) && Gate::allows('restore', $record)) {
            $this->undo[] = $record->getKey();
            $this->undo = count($this->undo) > self::UNDOES ? null : $this->undo;
        }

        return true;
    }

    protected function describeDone(int $count): string
    {
        return $this->countWords('deleted_many', $count);
    }

    protected function getDefaultSuccessMessage(): string|Notification|null
    {
        $message = parent::getDefaultSuccessMessage();
        $model = $this->getModel();

        return $message instanceof Notification && $model !== null && ($this->undo ?? []) !== []
            ? $message->actions([new UndoButton(Undo::forKeys($model, $this->undo ?? []), $this->getLivewire())])
            : $message;
    }
}
