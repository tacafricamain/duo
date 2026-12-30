<?php

declare(strict_types=1);

namespace Duo\Tables\Actions;

use Illuminate\Database\Eloquent\Model;

/** Brings back the selected records that were deleted, for models with SoftDeletes. */
class RestoreBulkAction extends BulkAction
{
    protected function setUp(): void
    {
        $this->icon('undo')->authorize('restore');
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::tables.restore_many');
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
        return method_exists($record, 'restore') ? $record->restore() : false;
    }

    protected function describeDone(int $count): string
    {
        return $this->countWords('restored_many', $count);
    }
}
