@use(Duo\Support\Icon)

@props(['label' => null, 'icon' => 'more_vert'])
<div {{ $attributes->class('duo-menu-anchor') }} data-duo-menu>
    @isset($trigger){{ $trigger }}@else<x-duo::icon-button :$icon :label="$label ?? __('duo::ui.more')" />@endisset
    <div popover="manual" role="menu" class="duo-menu" @if ($label) aria-label="{{ $label }}" @endif>{{ $slot }}</div>
</div>
