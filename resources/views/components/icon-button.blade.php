@use(Duo\Support\Icon)

@props(['icon', 'label', 'variant' => null, 'size' => 'md', 'pressedIcon' => null, 'badge' => null, 'badgeTone' => 'error', 'badgeLabel' => null, 'href' => null, 'type' => 'button', 'opens' => null, 'closes' => false, 'disabled' => false])
@php($attributes = $attributes->class(['duo-icon-button', "is-{$variant}" => $variant, "is-{$size}" => $size !== 'md'])->merge(['aria-label' => $badge === null ? $label : "{$label}, ".($badgeLabel ?? $badge), 'data-duo-tip' => $label, 'data-duo-open' => $opens, 'data-duo-close' => $closes]))
@if ($href !== null)
    <a @if (! $disabled) href="{{ $href }}" @else role="link" aria-disabled="true" @endif {{ $attributes }}>{{ Icon::svg($icon, $pressedIcon === null ? '' : 'duo-icon-off') }}{{ Icon::svg($pressedIcon, 'duo-icon-on') }}@if ($badge !== null)<x-duo::badge :tone="$badgeTone">{{ $badge }}</x-duo::badge>@endif</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes }}>{{ Icon::svg($icon, $pressedIcon === null ? '' : 'duo-icon-off') }}{{ Icon::svg($pressedIcon, 'duo-icon-on') }}@if ($badge !== null)<x-duo::badge :tone="$badgeTone">{{ $badge }}</x-duo::badge>@endif</button>
@endif
