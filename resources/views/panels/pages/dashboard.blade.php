<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    @if ($widgets === [])
        <x-duo::empty :title="__('duo::panels.no_widgets')">{{ __('duo::panels.no_widgets_text') }}</x-duo::empty>
    @else
        <div class="duo-widgets" style="--duo-columns: {{ $columns }}">
            @foreach ($widgets as $widget)
                @php($span = $widget::getSpan())
                <div @class(['duo-widget', 'is-wide' => $span !== 1]) @if (is_int($span) && $span > 1) style="--duo-span: {{ min($span, $columns) }}" @endif wire:key="{{ $widget }}">@livewire($widget, key($widget))</div>
            @endforeach
        </div>
    @endif
</x-duo::page>
