<?php

declare(strict_types=1);

namespace Duo\Tables\Actions;

use Illuminate\Database\Eloquent\Model;

/** Deletes for good those of the selected records that were deleted before, for models with SoftDeletes. */
class ForceDeleteBulkAction extends BulkAction
{
    protected function setUp(): void
    {
        $this->icon('delete')->danger()->requiresConfirmation()->authorize('forceDelete');
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::tables.force_delete_many');
    }

    protected function getDefaultDialogTitle(): string
    {
        return $this->countWords('force_delete_many_title');
    }

    protected function getDefaultDialogText(): string
    {
        return __('duo::actions.forever');
    }

    /** With a filter for what was deleted, there is only something to do while it shows that. */
    protected function fits(): bool
    {
        return $this->getTable()->getDeletedShown() !== '';
    }

    protected function hasWork(): bool
    {
        return true;
    }

    protected function suits(Model $record): bool
    {
        return method_exists($record, 'trashed') && $record->trashed();
    }

    protected function workOn(Model $record): mixed
    {
        return $record->forceDelete();
    }

    protected function describeDone(int $count): string
    {
        return $this->countWords('force_deleted_many', $count);
    }
}
