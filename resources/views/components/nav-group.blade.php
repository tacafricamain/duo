@use(Duo\Support\Icon)

@props(['label' => null, 'collapsible' => false, 'collapsed' => false])
@php($id = 'duo-nav-'.(\Illuminate\Support\Str::slug($label ?? 'main') ?: md5($label)))
@if ($label && $collapsible)
    <button type="button" class="duo-nav-label duo-nav-fold" id="{{ $id }}" aria-expanded="{{ $collapsed ? 'false' : 'true' }}" aria-controls="{{ $id }}-list"><span>{{ $label }}</span>{{ Icon::svg('keyboard_arrow_down') }}</button>
@elseif ($label)
    <p class="duo-nav-label" id="{{ $id }}">{{ $label }}</p>
@endif
<ul class="duo-nav-list" id="{{ $id }}-list" role="list" @if ($label) aria-labelledby="{{ $id }}" @endif>{{ $slot }}</ul>
