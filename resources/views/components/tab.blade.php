@use(Duo\Support\Icon)

@props(['href' => null, 'panel' => null, 'active' => null, 'icon' => null])
@if ($panel !== null)
    <button type="button" role="tab" id="tab-{{ $panel }}" aria-controls="panel-{{ $panel }}" aria-selected="{{ $active ? 'true' : 'false' }}" tabindex="{{ $active ? 0 : -1 }}" {{ $attributes->class('duo-tab') }}>{{ Icon::svg($icon) }}{{ $slot }}</button>
@elseif ($href !== null)
    <a href="{{ $href }}" @if ($active ?? \Duo\Ui\Page::isCurrent($href)) aria-current="page" @endif {{ $attributes->class('duo-tab') }}>{{ Icon::svg($icon) }}{{ $slot }}</a>
@else
    <button type="button" @if ($active) aria-current="true" @endif {{ $attributes->class('duo-tab') }}>{{ Icon::svg($icon) }}{{ $slot }}</button>
@endif
