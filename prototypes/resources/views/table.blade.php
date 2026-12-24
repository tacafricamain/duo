{{-- The default screen. It only uses the view model, exactly like a hand-written one. --}}
<div class="duo-page">
    <header class="duo-header">
        <h1 tabindex="-1" data-duo-heading>{{ $this->tableView()->heading }}</h1>
        @foreach ($this->tableView()->actions as $action)
            <button {{ $action->attributes() }} class="duo-btn is-filled">{{ $action->label }}</button>
        @endforeach
    </header>

    <div class="duo-toolbar">
        <input type="search" class="duo-search" placeholder="Search" aria-label="Search"
               wire:model.live.debounce.300ms="search" wire:island="table">
        @foreach ($this->tableView()->filters as $filter)
            <select class="duo-chip-select" aria-label="{{ $filter->label }}" wire:model.live="filters.{{ $filter->name }}" wire:island="table">
                <option value="">{{ $filter->label }}: any</option>
                @foreach ($filter->options as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        @endforeach
    </div>

    @island(name: 'table', with: ['table' => $this->tableView()])
        <div class="duo-table-wrap">
            <table class="duo-table">
                <thead>
                    <tr>
                        @foreach ($table->columns as $column)
                            <th scope="col" @if ($column->sorted) aria-sort="{{ $column->sorted }}" @endif>
                                @if ($column->sortable)
                                    <button type="button" wire:click="sortBy('{{ $column->name }}')">{{ $column->label }}</button>
                                @else
                                    {{ $column->label }}
                                @endif
                            </th>
                        @endforeach
                        <th><span class="duo-sr">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($table->rows as $row)
                        <tr wire:key="row-{{ $row->key }}">
                            @foreach ($row->cells as $name => $cell)
                                <td @if ($table->columns[$name]->role) class="is-{{ $table->columns[$name]->role }}" @endif>{!! $cell !!}</td>
                            @endforeach
                            <td class="is-actions">
                                @foreach ($row->actions as $action)
                                    <button {{ $action->attributes() }} class="duo-btn is-text">{{ $action->label }}</button>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($table->rows === [])
                <p class="duo-empty">No {{ strtolower($table->heading) }} match.</p>
            @endif
        </div>
        <nav class="duo-pager" aria-label="Pages">
            <span>{{ $table->from }}–{{ $table->to }} of {{ $table->total }}</span>
            <button type="button" class="duo-btn is-text" wire:click="goToPage({{ $table->page - 1 }})" @disabled($table->page <= 1)>Previous</button>
            <button type="button" class="duo-btn is-text" wire:click="goToPage({{ $table->page + 1 }})" @disabled($table->page >= $table->lastPage)>Next</button>
        </nav>
    @endisland

    @include('duo-prototypes::dialogs')
</div>
