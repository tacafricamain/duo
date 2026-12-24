<?php

declare(strict_types=1);

namespace Duo\Prototypes\Demo;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The screen as Duo draws it. */
#[Layout('duo-prototypes::layout')]
final class DefaultClients extends Component
{
    use ClientsTable;

    public function render(): View
    {
        return view('duo-prototypes::table');
    }
}
