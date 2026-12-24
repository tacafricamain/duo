{{-- Written by hand: cards instead of a table. Same engine, same rules, no query or permission check in sight. --}}
<div class="duo-page">
    <header class="duo-header">
        <h1 tabindex="-1" data-duo-heading>Our clients</h1>
        @foreach ($this->tableView()->actions as $action)
            <button {{ $action->attributes() }} class="duo-btn is-tonal">+ {{ $action->label }}</button>
        @endforeach
    </header>

    <div class="duo-toolbar">
        <input type="search" class="duo-search" placeholder="Who are you looking for?" aria-label="Search clients"
               wire:model.live.debounce.300ms="search" wire:island="table">
        <div class="duo-segments" role="group" aria-label="Status">
            @foreach (['' => 'All', ...$this->tableView()->filters[0]->options] as $value => $label)
                <label><input type="radio" value="{{ $value }}" wire:model.live="filters.status" wire:island="table"><span>{{ $label }}</span></label>
            @endforeach
        </div>
    </div>

    @island(name: 'table', with: ['table' => $this->tableView()])
        <p class="duo-muted">{{ $table->total }} people</p>
        <ul class="duo-cards">
            @foreach ($table->rows as $row)
                <li wire:key="card-{{ $row->key }}">
                    <h2>{{ $row->cell('name') }}</h2>
                    <p>{{ $row->cell('phone') }} · {{ $row->cell('city') }}</p>
                    <p>Sees {{ $row->cell('doctor.name') }}</p>
                    @if ($table->shows('balance'))
                        <p>Owes {{ $row->cell('balance') }}</p>
                    @endif
                    <footer>
                        {{ $row->cell('status') }}
                        @foreach ($row->actions as $action)
                            <button {{ $action->attributes() }} class="duo-btn is-text">{{ $action->label }}</button>
                        @endforeach
                    </footer>
                </li>
            @endforeach
        </ul>
        @if ($table->lastPage > 1)
            <button type="button" class="duo-btn is-outlined" wire:click="goToPage({{ $table->page % $table->lastPage + 1 }})">More people</button>
        @endif
    @endisland

    @include('duo-prototypes::dialogs')
</div>
