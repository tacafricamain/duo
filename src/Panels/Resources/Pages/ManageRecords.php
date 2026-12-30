<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Actions\CreateAction;

/** The only page of a small resource: a list, and dialogs to add and change a record. */
class ManageRecords extends ListRecords
{
    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
