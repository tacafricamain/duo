<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Actions\Action;
use Duo\Notifications\Notification;
use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;
use Workbench\App\ManagesClients;

/** The same list as without a panel, with a button that fills the list behind the bell. */
class Clients extends Page
{
    use ManagesClients {
        getActions as getClientActions;
    }

    protected static string $view = 'workbench::actions.clients';

    protected static Symbol $icon = Symbol::Group;

    protected static string $navigationGroup = 'Shop';

    protected static int $navigationSort = 5;

    protected function getActions(): array
    {
        return [
            Action::make('remind')->label('Remind me')->icon(Symbol::Notifications)->button('outlined')->rateLimit(20)
                ->action(fn () => Notification::make('Call Ngozi back')->text('She asked about her invoice.')->warning()
                    ->actions([Action::make('open')->label('Open the list')->url(self::getUrl())])
                    ->sendToDatabase(auth()->user() ?? abort(403)))
                ->successMessage('It is behind the bell'),
            ...$this->getClientActions(),
        ];
    }

    protected function getViewData(): array
    {
        return ['clients' => $this->clients()];
    }
}
