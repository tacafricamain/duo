<?php

declare(strict_types=1);

namespace Duo\Prototypes\Demo;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The same screen after "ejecting" it: the developer owns the Blade file. */
#[Layout('duo-prototypes::layout')]
final class HandWrittenClients extends Component
{
    use ClientsTable;

    public function render(): View
    {
        return view('duo-prototypes::clients-by-hand');
    }
}
