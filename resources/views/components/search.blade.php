@use(Duo\Support\Icon)

@props(['label' => null, 'placeholder' => null, 'value' => null])
@php($label ??= $placeholder ?? __('duo::ui.search'))
<div role="search" aria-label="{{ $label }}" class="duo-search {{ $attributes->get('class') }}">
    {{ Icon::svg('search') }}
    <input type="search" aria-label="{{ $label }}" placeholder="{{ $placeholder ?? $label }}" @if ($value !== null) value="{{ $value }}" @endif {{ $attributes->except('class')->merge(['autocomplete' => 'off', 'enterkeyhint' => 'search'])->class('duo-input') }}>
    <button type="button" class="duo-icon-button" aria-label="{{ __('duo::ui.clear') }}" data-duo-clear @if (blank($value)) hidden @endif>{{ Icon::svg('close') }}</button>
</div>
