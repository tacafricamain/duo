<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\ManagesClients;

/** Actions on a list of records, in a plain Livewire component without a panel. */
#[Layout('workbench::components.live')]
final class ClientList extends Component
{
    use ManagesClients;

    public function render(): View
    {
        return view('workbench::actions.clients', ['heading' => 'Clients', 'actions' => $this->drawActions(), 'clients' => $this->clients()]);
    }
}
