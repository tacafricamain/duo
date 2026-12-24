<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Workbench\App\Clients;

/** Duo inside Livewire: values, errors, dialogs opened by the server, messages, and tabs that survive an update. */
#[Layout('workbench::components.live')]
final class Live extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $state = null;

    /** @var list<string> */
    public array $languages = ['en'];

    public ?string $date = '2026-03-14';

    public ?string $visit = null;

    public string $kind = 'online';

    public bool $reminders = true;

    public bool $editing = false;

    public string $name = '';

    /** @var list<int> */
    public array $rows = [1, 2, 3];

    public ?int $deleting = null;

    public int $updates = 0;

    public function refresh(): void
    {
        usleep(400_000);
        $this->updates++;
    }

    public function edit(): void
    {
        $this->name = '';
        $this->resetValidation();
        $this->editing = true;
    }

    public function save(): void
    {
        $this->validate(['name' => 'required|min:3']);
        $this->editing = false;
        $this->dispatch('duo-snackbar', message: "Saved {$this->name}", tone: 'success');
    }

    public function delete(): void
    {
        $this->rows = array_values(array_diff($this->rows, [$this->deleting]));
        $this->deleting = null;
        $this->dispatch('duo-snackbar', message: 'Row deleted');
    }

    public function pickLagos(): void
    {
        $this->state = 'Lagos';
        $this->date = '2026-04-01';
    }

    public function render(): View
    {
        return view('workbench::gallery.live', ['states' => Clients::states(), 'clients' => Clients::page()]);
    }
}
