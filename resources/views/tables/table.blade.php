@use(Duo\Support\Icon)

@php
    $chips = $table->chips();
    $choices = $table->columnChoices();
    $groups = $table->isReordering() ? [] : $table->groups();
    $hasFilters = $table->hasFilters() && ! $table->isReordering();
    $finds = array_filter($table->columns(), fn ($column) => $column->searchPath !== null);
    $total = $table->total();
    $isAbove = $hasFilters && $table->filtersIn() === 'above';
@endphp
<section id="{{ $table->id }}" wire:key="{{ $table->id }}" aria-label="{{ $table->heading() ?? ucfirst($table->label()) }}" @class(['duo-records', 'is-cards' => $table->isCards(), 'is-striped' => $table->isStriped(), 'is-compact' => $table->isCompact(), 'is-moving' => $table->isReordering()]) data-duo-table="{{ $table->name }}" data-duo-copied="{{ __('duo::tables.copied') }}" data-duo-not-saved="{{ __('duo::tables.not_saved') }}" @if ($table->selectionLimit()) data-duo-most="{{ $table->selectionLimit() }}" data-duo-most-text="{{ __('duo::tables.too_many', ['count' => $table->selectionLimit()]) }}" @endif @if ($table->polling()) wire:poll.{{ $table->polling() }}="loadDuoTable('{{ $table->name }}')" @endif>
    @if ($table->heading())<x-duo::heading :title="$table->heading()" :description="$table->description()" />@endif

    @if ($table->tabs() !== [] && ! $table->isReordering())
        <x-duo::tabs :label="__('duo::tables.tabs', ['label' => $table->label()])">
            @foreach ($table->tabs() as $tab)
                <x-duo::tab wire:key="tab-{{ $tab->name }}" wire:click="{{ $tab->click }}" :active="$tab->isOpen" :icon="$tab->icon">{{ $tab->label }}@if ($tab->badge !== null)<x-duo::badge :tone="$tab->badgeTone">{{ $tab->badge }}</x-duo::badge>@endif</x-duo::tab>
            @endforeach
        </x-duo::tabs>
    @endif

    @if ($table->isSelectable())
        <div class="duo-selection" data-duo-selection role="region" aria-label="{{ __('duo::tables.selected', ['label' => $table->label()]) }}" hidden>
            <x-duo::icon-button icon="close" :label="__('duo::tables.clear_selection')" data-duo-unpick />
            <span class="duo-selection-count" role="status" wire:ignore data-duo-picked="{{ __('duo::ui.selected') }}"></span>
            <button type="button" class="duo-link" wire:ignore data-duo-pick-matching="{{ __('duo::tables.select_matching') }}" hidden></button>
            <div class="duo-actions" data-duo-bulk>{{ $table->bulkActions() }}</div>
        </div>
    @endif

    <div class="duo-records-tools">
        @if ($table->isReordering())
            <x-duo::button icon="check" variant="tonal" wire:click="{{ $table->change('reorders', 0) }}">{{ __('duo::tables.done_moving') }}</x-duo::button>
        @else
            @if ($table->isSearchable())<x-duo::search :label="$table->placeholder()" wire:model.live.debounce.300ms="{{ $table->path('search') }}" />@endif
            @if ($hasFilters || $finds !== [])
                {{-- Filters above the table take a whole phone screen, so there they open with this button. --}}
                <span @class(['duo-phone-only' => $isAbove || ! $hasFilters])><x-duo::icon-button icon="filter_list" :label="__('duo::tables.filters')" :opens="$isAbove ? null : $table->id.'-filters'" :data-duo-above="$isAbove" :aria-expanded="$isAbove ? 'false' : null" :badge="$chips === [] ? null : count($chips)" badge-tone="primary" :badge-label="__('duo::tables.filters_on', ['count' => count($chips)])" /></span>
            @endif
            @if ($groups !== [])
                <x-duo::menu :label="__('duo::tables.group_by')" icon="splitscreen">
                    @foreach (['' => __('duo::tables.no_group'), ...$groups] as $name => $label)
                        <x-duo::menu-item role="menuitemradio" :aria-checked="$table->value('group') === $name ? 'true' : 'false'" :icon="$table->value('group') === $name ? 'check' : null" wire:click="{{ $table->change('group', $name) }}">{{ $label }}</x-duo::menu-item>
                    @endforeach
                </x-duo::menu>
            @endif
            @if ($choices !== [])<x-duo::icon-button icon="view_column" :label="__('duo::tables.columns')" :opens="$table->id.'-columns'" class="duo-wide-only" />@endif
            @if ($table->isReorderable())<x-duo::icon-button icon="swap_vert" :label="__('duo::tables.move_start')" wire:click="{{ $table->change('reorders', 1) }}" />@endif
            @unless ($table->actions()->isEmpty())<div class="duo-actions">{{ $table->actions() }}</div>@endunless
        @endif
    </div>

    @if ($isAbove)
        <div class="duo-records-above">
            @foreach ($finds as $column)
                <x-duo::input class="duo-phone-only" :label="$column->label" wire:model.live.debounce.300ms="{{ $column->searchPath }}" />
            @endforeach
            {{ $table->filters() }}
            @if ($table->isFilteringOnButton())<x-duo::button variant="tonal" wire:click="applyDuoFilters('{{ $table->name }}')">{{ __('duo::tables.apply') }}</x-duo::button>@endif
        </div>
    @endif

    @if ($chips !== [] && ! $table->isReordering())
        <div class="duo-records-chips" role="group" aria-label="{{ __('duo::tables.chosen') }}">
            @foreach ($chips as $name => $text)
                <x-duo::chip wire:key="chip-{{ $name }}">{{ $text }}<x-slot:remove wire:click="clearDuoFilters('{{ $table->name }}', '{{ $name }}')"></x-slot:remove></x-duo::chip>
            @endforeach
            <button type="button" class="duo-link" wire:click="clearDuoFilters('{{ $table->name }}')">{{ __('duo::tables.clear_filters') }}</button>
        </div>
    @endif

    {{ $body }}

    @if (($hasFilters || $finds !== []) && ! $isAbove)
        <x-duo::sheet :id="$table->id.'-filters'" :title="__('duo::tables.filters')" :class="$table->filtersIn() === 'menu' ? 'is-anchored' : 'is-filters'">
            @foreach ($finds as $column)
                <x-duo::input :label="$column->label" wire:model.live.debounce.300ms="{{ $column->searchPath }}" />
            @endforeach
            @if ($hasFilters){{ $table->filters() }}@endif
            <x-slot:actions>
                @if ($chips !== [])<x-duo::button variant="text" wire:click="clearDuoFilters('{{ $table->name }}')">{{ __('duo::tables.clear_filters') }}</x-duo::button>@endif
                @if ($table->isFilteringOnButton())
                    <x-duo::button closes wire:click="applyDuoFilters('{{ $table->name }}')">{{ __('duo::tables.apply') }}</x-duo::button>
                @else
                    <x-duo::button closes>{{ $total === null ? __('duo::ui.close') : __('duo::tables.show', ['count' => \Duo\Support\Format::number($total)]) }}</x-duo::button>
                @endif
            </x-slot:actions>
        </x-duo::sheet>
    @endif

    @if ($choices !== [])
        <x-duo::sheet :id="$table->id.'-columns'" :title="__('duo::tables.columns')" class="is-anchored">
            <ul class="duo-column-choices" @if ($table->canMoveColumns()) wire:sort="moveDuoColumn" wire:sort:group-id="{{ $table->name }}" @endif>
                @foreach ($choices as $name => $choice)
                    <li wire:key="column-{{ $name }}" @if ($table->canMoveColumns()) wire:sort:item="{{ $name }}" @endif data-duo-moves="{{ $name }}">
                        @if ($table->canMoveColumns())<button type="button" class="duo-icon-button is-sm duo-handle" wire:sort:handle data-duo-move="moveDuoColumn" aria-label="{{ __('duo::tables.move', ['name' => $choice['label']]) }}">{{ Icon::svg('drag_indicator') }}</button>@endif
                        @if ($choice['canHide'])<label class="duo-choice"><input type="checkbox" class="duo-checkbox" value="{{ $name }}" wire:model.live="{{ $table->path('shown') }}"><span class="duo-choice-text">{{ $choice['label'] }}</span></label>@else<span class="duo-choice-text">{{ $choice['label'] }}</span>@endif
                    </li>
                @endforeach
            </ul>
        </x-duo::sheet>
    @endif

    @if ($table->isReordering() || $table->canMoveColumns())<p class="duo-sr" role="status" data-duo-moved="{{ __('duo::tables.moved') }}"></p>@endif
</section>
