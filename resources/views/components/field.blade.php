@use(Duo\Support\Icon)

@props(['label' => null, 'hint' => null, 'error' => null, 'for' => null, 'optional' => false, 'group' => false])
@php($tag = $group ? 'fieldset' : 'div')
<{{ $tag }} {{ $attributes->class('duo-field') }} @if ($group && ($hint || $error)) aria-describedby="{{ trim(($hint ? "{$for}-hint" : '').' '.($error ? "{$for}-error" : '')) }}" @endif>
    @if ($label !== null)
        <{{ $group ? 'legend' : 'label' }} @if (! $group && $for) for="{{ $for }}" id="{{ $for }}-label" @endif>{{ $label }}@if ($optional) <span class="duo-field-optional">({{ __('duo::ui.optional') }})</span>@endif</{{ $group ? 'legend' : 'label' }}>
    @endif
    {{ $slot }}
    @if ($hint !== null)<p class="duo-field-hint" id="{{ $for }}-hint">{{ $hint }}</p>@endif
    @if ($error !== null)<p class="duo-field-error" id="{{ $for }}-error">{{ Icon::svg('error') }}<span>{{ $error }}</span></p>@endif
</{{ $tag }}>
