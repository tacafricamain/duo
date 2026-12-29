<?php

declare(strict_types=1);

namespace Duo\Actions;

/** Shows the values of a record. Nothing can be changed. */
class ViewAction extends Action
{
    protected function setUp(): void
    {
        $this->icon('visibility')->operation('view')->authorize('view')->readOnly();
    }

    protected function getDefaultVariant(): string
    {
        return 'outlined';
    }

    protected function getDefaultLabel(): string
    {
        return __('duo::actions.view');
    }

    protected function getDefaultDialogTitle(): string
    {
        return __('duo::actions.view_title', ['label' => $this->getModelLabel()]);
    }
}
