<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\ManagesVisits;

/** A table in a plain Livewire component without a panel. */
#[Layout('workbench::components.live')]
final class VisitList extends Component
{
    use ManagesVisits;

    public function render(): string
    {
        return <<<'BLADE'
            <x-duo::page title="Visits" description="Who comes to see us">{{ $this->table }}</x-duo::page>
            BLADE;
    }
}
