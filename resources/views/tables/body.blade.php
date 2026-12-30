@use(Duo\Support\Icon)

@php
    $columns = $table->columns();
    $sections = $table->sections();
    $rows = $table->rows();
    $total = $table->total();
    $hasStart = $table->hasStart();
    $hasActions = $table->hasActions();
    $isSelectable = $table->isSelectable();
    $isMoving = $table->isReordering();
    $hasAvatars = $table->hasAvatars();
    $finds = array_filter($columns, fn ($column) => $column->searchPath !== null);
    $sorts = array_filter($columns, fn ($column) => $column->sortClick !== null);
    $sorted = array_values(array_filter($columns, fn ($column) => $column->sorted !== null))[0] ?? null;
    $summaries = $table->summaries();
    $labels = ['one' => $table->labelOfOne(), 'many' => $table->label()];
    $isReady = $table->isReady();
@endphp
<div class="duo-records-body" wire:loading.delay.class="is-loading" wire:target="duoTables, clearDuoFilters, applyDuoFilters" data-duo-matches="{{ $table->matches() }}" @if ($total !== null) data-duo-total="{{ $total }}" @endif @unless ($isReady) wire:init="loadDuoTable('{{ $table->name }}')" aria-busy="true" @endunless>
    <p class="duo-sr" role="status">@if (! $isReady){{ __('duo::tables.loading', ['label' => $table->label()]) }}@elseif ($total !== null){{ trans_choice('duo::tables.total', $total, $labels) }}@endif</p>

    @if ($isReady && $rows === [] && $finds === [])
        @include('duo::tables.empty')
    @else
        @if ($rows !== [] && ($sorts !== [] || $isSelectable) && ! $isMoving)
            <div class="duo-records-phone">
                @if ($isSelectable)<label class="duo-choice"><input type="checkbox" class="duo-checkbox" data-duo-pick-page><span class="duo-choice-text">{{ __('duo::tables.select_all') }}</span></label>@endif
                @if ($sorts !== [])
                    {{-- What <x-duo::menu> draws, written out: with many columns that is several times faster. --}}
                    <div class="duo-menu-anchor" data-duo-menu>
                        <button type="button" class="duo-button is-text is-sm" aria-label="{{ __('duo::tables.sort') }}{{ $sorted ? ': '.$sorted->label.', '.__($sorted->sorted === 'asc' ? 'duo::tables.sort_ascending' : 'duo::tables.sort_descending') : '' }}">{{ Icon::svg($sorted === null ? 'swap_vert' : ($sorted->sorted === 'asc' ? 'arrow_upward' : 'arrow_downward')) }}{{ $sorted?->label ?? __('duo::tables.sort') }}</button>
                        <div popover="manual" role="menu" class="duo-menu" aria-label="{{ __('duo::tables.sort') }}">
                        @foreach ($sorts as $column)
                            <button type="button" class="duo-menu-item" role="menuitemradio" tabindex="-1" aria-checked="{{ $column->sorted ? 'true' : 'false' }}" wire:click="{{ $column->sortClick }}">{{ Icon::svg($column->sorted === null ? null : ($column->sorted === 'asc' ? 'arrow_upward' : 'arrow_downward')) }}<span>{{ $column->label }}</span></button>
                        @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="duo-table-wrap">
            <table class="duo-table">
                <thead>
                    @if ($table->hasColumnGroups())
                        <tr>
                            @if ($hasStart)<td></td>@endif
                            @foreach ($table->columnGroups() as $group)
                                @if ($group['label'] === null)<td colspan="{{ $group['span'] }}"></td>@else<th scope="colgroup" colspan="{{ $group['span'] }}" class="duo-column-group">{{ $group['label'] }}</th>@endif
                            @endforeach
                            @if ($hasActions)<td></td>@endif
                        </tr>
                    @endif
                    <tr>
                        @if ($hasStart)<td class="duo-cell-start">@if ($isSelectable)<label class="duo-pick"><input type="checkbox" class="duo-checkbox" data-duo-pick-page aria-label="{{ __('duo::tables.select_all') }}"></label>@endif</td>@endif
                        @foreach ($columns as $column)
                            <th scope="col" class="{{ $column->class }}" @if ($column->width) style="width: {{ $column->width }}" @endif @if ($column->sortClick) aria-sort="{{ $column->getOrder() }}" @endif>
                                @if ($column->sortClick)
                                    <button type="button" class="duo-sort" wire:click="{{ $column->sortClick }}" @if ($column->tooltip) data-duo-tip="{{ $column->tooltip }}" @endif>{{ $column->label }}{{ Icon::svg($column->sorted === 'desc' ? 'arrow_downward' : 'arrow_upward') }}</button>
                                @elseif ($column->tooltip)
                                    <span data-duo-tip="{{ $column->tooltip }}">{{ $column->label }}</span>
                                @else
                                    {{ $column->label }}
                                @endif
                            </th>
                        @endforeach
                        @if ($hasActions)<td></td>@endif
                    </tr>
                    @if ($finds !== [] && ! $isMoving)
                        <tr class="duo-finds">
                            @if ($hasStart)<td></td>@endif
                            @foreach ($columns as $column)
                                <td class="{{ $column->class }}">@if ($column->searchPath)<input type="search" class="duo-cell-input" aria-label="{{ __('duo::tables.search_column', ['label' => $column->label]) }}" placeholder="{{ __('duo::ui.search') }}" wire:model.live.debounce.300ms="{{ $column->searchPath }}">@endif</td>
                            @endforeach
                            @if ($hasActions)<td></td>@endif
                        </tr>
                    @endif
                </thead>
                @if (! $isReady)
                    <tbody>
                        @for ($line = 0; $line < 5; $line++)
                            <tr>
                                @if ($hasStart)<td class="duo-cell-start"><x-duo::skeleton :circle="$hasAvatars" /></td>@endif
                                @foreach ($columns as $column)<td class="{{ $column->class }}"><x-duo::skeleton /></td>@endforeach
                                @if ($hasActions)<td></td>@endif
                            </tr>
                        @endfor
                    </tbody>
                @elseif ($rows === [])
                    <tbody><tr class="duo-row-empty"><td colspan="{{ $table->width() }}">@include('duo::tables.empty')</td></tr></tbody>
                @endif
                @foreach ($rows === [] ? [] : $sections as $section)
                    <tbody wire:key="section-{{ $section->key }}" @if ($section->title !== null) data-duo-section="{{ $section->key }}" @if ($section->startsCollapsed) data-duo-folded @endif @endif @if ($isMoving) wire:sort="moveDuoRecord('{{ $table->name }}', $item, $position)" @endif>
                        @if ($section->title !== null)
                            <tr class="duo-row-group" wire:key="group-{{ $section->key }}">
                                <th scope="rowgroup" colspan="{{ $table->width() }}">
                                    @if ($section->isCollapsible)<button type="button" class="duo-fold" data-duo-fold aria-expanded="{{ $section->startsCollapsed ? 'false' : 'true' }}">{{ Icon::svg('keyboard_arrow_down') }}<span>{{ $section->title }}</span></button>@else<span class="duo-fold">{{ $section->title }}</span>@endif
                                    @if ($section->description)<span class="duo-cell-note">{{ $section->description }}</span>@endif
                                    @foreach ($section->summaries as $name => $sums)
                                        @foreach ($sums as $sum)@if ($sum['text'] !== '–')<span class="duo-group-sum">{{ trim($sum['label']) }} <b>{{ $sum['text'] }}</b></span>@endif @endforeach
                                    @endforeach
                                </th>
                            </tr>
                        @endif
                        {!! implode('', array_map($table->drawRow(...), $section->rows)) !!}
                    </tbody>
                @endforeach
                @if ($summaries !== [])
                    <tfoot>
                        <tr>
                            @if ($hasStart)<td></td>@endif
                            @foreach ($columns as $column)
                                <td class="{{ $column->class }}{{ isset($summaries[$column->name]) ? ' has-sum' : '' }}" data-label="{{ $column->label }}">@foreach ($summaries[$column->name] ?? [] as $sum)<span class="duo-sum">@if ($sum['label'] !== '')<small>{{ $sum['label'] }}</small>@endif<b>{{ $sum['text'] }}</b></span>@endforeach</td>
                            @endforeach
                            @if ($hasActions)<td></td>@endif
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @endif

    @if ($rows !== [] && $table->pages() !== null)
        @include('duo::tables.pages')
    @endif
</div>
