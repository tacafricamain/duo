@use(Duo\Support\Icon)
@use(Duo\Support\Format)

@php
    $pages = $table->pages();
    $options = $table->perPageOptions();
    $isNumbered = $pages instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $first = method_exists($pages, 'firstItem') ? (int) $pages->firstItem() : null;
    $numbers = $table->pageNumbers();
    $hasPages = $table->previous() !== null || $table->next() !== null;
@endphp
{{-- Only how many there are isn't navigation. --}}
<{{ $hasPages ? 'nav' : 'div' }} class="duo-pagination" @if ($hasPages) aria-label="{{ __('duo::tables.pages', ['label' => $table->heading() ?? $table->label()]) }}" @endif>
    @if (count($options) > 1 && (! $isNumbered || $pages->total() > min(array_filter(array_keys($options), is_int(...)) ?: [0])))
        <label class="duo-per-page"><span>{{ __('duo::tables.per_page') }}</span>
            <select class="duo-cell-select" wire:model.live="{{ $table->path('perPage') }}">@foreach ($options as $value => $label)<option value="{{ $value }}" @selected((string) $value === (string) $table->value('perPage'))>{{ $label }}</option>@endforeach</select>
        </label>
    @endif
    @if ($first !== null)<p>{{ __($isNumbered ? 'duo::ui.showing' : 'duo::ui.showing_simple', ['from' => Format::number($first), 'to' => Format::number((int) $pages->lastItem()), 'total' => $isNumbered ? Format::number($pages->total()) : '']) }}</p>@endif
    @if ($hasPages)
        <div class="duo-pages">
            <button type="button" class="duo-icon-button" @if ($table->previous()) wire:click="{{ $table->previous() }}" @else disabled @endif aria-label="{{ __('duo::ui.previous') }}">{{ Icon::svg('chevron_left', 'duo-turns') }}</button>
            @foreach ($numbers as $index => $number)
                @if ($number === null)<span class="duo-page-gap" aria-hidden="true">…</span>
                @else<button type="button" class="duo-page-number" wire:key="page-{{ $number }}" wire:click="{{ $table->change('page', $number) }}" aria-label="{{ __('duo::tables.page', ['page' => Format::number($number)]) }}" @if ($number === $pages->currentPage()) aria-current="page" @endif>{{ Format::number($number) }}</button>
                @endif
            @endforeach
            <button type="button" class="duo-icon-button" @if ($table->next()) wire:click="{{ $table->next() }}" @else disabled @endif aria-label="{{ __('duo::ui.next') }}">{{ Icon::svg('chevron_right', 'duo-turns') }}</button>
        </div>
    @endif
</{{ $hasPages ? 'nav' : 'div' }}>
