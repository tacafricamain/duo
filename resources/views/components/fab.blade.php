@use(Duo\Support\Icon)

@props(['icon' => 'add', 'label', 'extended' => false, 'fixed' => true, 'href' => null, 'opens' => null])
@php($attributes = $attributes->class(['duo-fab', 'is-fixed' => $fixed])->merge(['aria-label' => $extended ? null : $label, 'data-duo-tip' => $extended ? null : $label, 'data-duo-open' => $opens]))
@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes }}>{{ Icon::svg($icon) }}@if ($extended)<span>{{ $label }}</span>@endif</a>
@else
    <button type="button" {{ $attributes }}>{{ Icon::svg($icon) }}@if ($extended)<span>{{ $label }}</span>@endif</button>
@endif
