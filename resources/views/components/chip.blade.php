@use(Duo\Support\Icon)

@props(['tone' => null, 'size' => 'md', 'icon' => null, 'href' => null, 'button' => false, 'disabled' => false, 'removeLabel' => null, 'remove' => null])
@php($attributes = $attributes->class(['duo-chip', "duo-tone-{$tone}" => $tone, "is-{$size}" => $size !== 'md']))
@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes }}>{{ Icon::svg($icon) }}{{ $slot }}</a>
@elseif ($button)
    <button type="button" @disabled($disabled) {{ $attributes }}>{{ Icon::svg($icon) }}{{ $slot }}</button>
@else
    <span {{ $attributes }}>{{ Icon::svg($icon) }}{{ $slot }}@isset($remove)<button type="button" aria-label="{{ $removeLabel ?? __('duo::ui.remove', ['name' => trim(strip_tags($slot))]) }}" {{ $remove->attributes }}>{{ Icon::svg('close') }}</button>@endisset</span>
@endif
