# Your first screen

A task list with search, a dialog to add tasks, and a confirmation before deleting. It takes about ten minutes and assumes a new Laravel 13 app with a working database and Duo [installed](installation.md).

## 1. The table and the model

```bash
php artisan make:model Task -m
```

In the new migration:

```php
// database/migrations/create_tasks_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('priority');
            $table->date('due')->nullable();
            $table->boolean('done')->default(false);
            $table->timestamps();
        });
    }
};
```

```php
// app/Models/Task.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = ['title', 'priority', 'due', 'done'];

    protected $casts = ['due' => 'date', 'done' => 'boolean'];
}
```

```bash
php artisan migrate
```

## 2. The layout

Livewire puts its pages in `resources/views/layouts/app.blade.php`. This is the frame around every screen: the bar, the navigation and, on phones, the bottom bar.

```blade
{{-- resources/views/layouts/app.blade.php --}}
<x-duo::shell :title="$title ?? null">
    <x-slot:end>
        <x-duo::account-menu name="Ada Example" email="ada@example.com">
            <x-duo::menu-item icon="settings" href="/settings">Settings</x-duo::menu-item>
        </x-duo::account-menu>
    </x-slot:end>

    <x-slot:nav>
        <x-duo::nav-group>
            <x-duo::nav-item href="/tasks" icon="task_alt">Tasks</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Manage">
            <x-duo::nav-item href="/settings" icon="settings">Settings</x-duo::nav-item>
        </x-duo::nav-group>
    </x-slot:nav>

    <x-slot:bottom>
        <x-duo::bottom-item href="/tasks" icon="task_alt">Tasks</x-duo::bottom-item>
        <x-duo::bottom-item href="/settings" icon="settings">Settings</x-duo::bottom-item>
    </x-slot:bottom>

    {{ $slot }}
</x-duo::shell>
```

The item for the current page is marked by itself. Pages without Livewire can use the same layout: put their content in `<x-layouts::app title="Settings">`.

## 3. The component

```bash
php artisan make:livewire Tasks --class
```

```php
// app/Livewire/Tasks.php
namespace App\Livewire;

use App\Models\Task;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Tasks')]
class Tasks extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $adding = false;

    public ?int $deleting = null;

    #[Validate('required|max:100')]
    public string $title = '';

    #[Validate('required|in:low,normal,high')]
    public string $priority = 'normal';

    #[Validate('nullable|date')]
    public ?string $due = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function add(): void
    {
        $this->reset('title', 'priority', 'due');
        $this->resetValidation();
        $this->adding = true;
    }

    public function save(): void
    {
        Task::create($this->validate());

        $this->adding = false;
        $this->dispatch('duo-snackbar', message: 'Task added', tone: 'success');
    }

    public function toggle(int $id): void
    {
        $task = Task::findOrFail($id);
        $task->update(['done' => ! $task->done]);
    }

    public function delete(): void
    {
        Task::findOrFail($this->deleting)->delete();

        $this->deleting = null;
        $this->dispatch('duo-snackbar', message: 'Task deleted');
    }

    public function render()
    {
        return view('livewire.tasks', [
            'tasks' => Task::where('title', 'like', "%{$this->search}%")->orderBy('done')->latest('id')->paginate(10),
        ]);
    }
}
```

This demo has no sign-in. In a real app, check in each method that the user may do this.

## 4. The screen

```blade
{{-- resources/views/livewire/tasks.blade.php --}}
<x-duo::page title="Tasks">
    <x-slot:actions>
        <x-duo::button icon="add" wire:click="add">Add task</x-duo::button>
    </x-slot:actions>

    <x-duo::search placeholder="Search tasks" wire:model.live.debounce.300ms="search" />

    @if ($tasks->isEmpty())
        <x-duo::empty title="No tasks found" :picture="$search ? 'search' : 'done'">
            Add one, or search for something else.
        </x-duo::empty>
    @else
        <x-duo::list>
            @foreach ($tasks as $task)
                <x-duo::list-row wire:key="task-{{ $task->id }}">
                    <x-slot:start>
                        <x-duo::icon-button
                            :icon="$task->done ? 'check_circle-fill' : 'check_circle'"
                            :label="$task->done ? 'Mark as not done' : 'Mark as done'"
                            wire:click="toggle({{ $task->id }})"
                        />
                    </x-slot:start>

                    {{ $task->title }}

                    @if ($task->due)
                        <x-slot:secondary>Due {{ $task->due->isoFormat('D MMMM') }}</x-slot:secondary>
                    @endif

                    <x-slot:status>
                        <x-duo::chip size="sm" :tone="['high' => 'error', 'normal' => 'primary'][$task->priority] ?? null">
                            {{ ucfirst($task->priority) }}
                        </x-duo::chip>
                    </x-slot:status>

                    <x-slot:end>
                        <x-duo::menu label="Actions for {{ $task->title }}">
                            <x-duo::menu-item icon="delete" danger wire:click="$set('deleting', {{ $task->id }})">Delete</x-duo::menu-item>
                        </x-duo::menu>
                    </x-slot:end>
                </x-duo::list-row>
            @endforeach
        </x-duo::list>

        <x-duo::pagination :pages="$tasks" />
    @endif

    <x-duo::dialog title="Add task" :open="$adding" wire:submit="save" wire:close="$set('adding', false)">
        <x-duo::input label="What needs doing?" wire:model="title" />
        <x-duo::segmented label="Priority" wire:model="priority" :options="['low' => 'Low', 'normal' => 'Normal', 'high' => 'High']" />
        <x-duo::date label="Due" wire:model="due" optional />

        <x-slot:actions>
            <x-duo::button variant="text" closes>Cancel</x-duo::button>
            <x-duo::button type="submit">Add task</x-duo::button>
        </x-slot:actions>
    </x-duo::dialog>

    <x-duo::dialog title="Delete this task?" size="sm" :open="$deleting !== null" wire:close="$set('deleting', null)">
        <p>This can't be undone.</p>

        <x-slot:actions>
            <x-duo::button variant="text" closes>Cancel</x-duo::button>
            <x-duo::button variant="danger" wire:click="delete">Delete task</x-duo::button>
        </x-slot:actions>
    </x-duo::dialog>
</x-duo::page>
```

## 5. The route

```php
// routes/web.php
use App\Livewire\Tasks;
use Illuminate\Support\Facades\Route;

Route::livewire('/tasks', Tasks::class);
```

Open `/tasks`. Make the window narrow, switch your computer to dark mode, and try it with only the keyboard: all of that already works.

## What happened there

- **`:open="$adding"`** ties the dialog to a property. PHP decides when it opens, and `wire:close` tells PHP when someone closes it. More in [Livewire](livewire.md#dialogs).
- **`wire:submit` on the dialog** puts a form around its fields and buttons, so Enter works.
- **Errors** appear under the right field. The field finds them through `wire:model`.
- **`duo-snackbar`** shows the message at the bottom.

Next: make it yours with [your own colour](theming.md), or look through the [components](README.md).
