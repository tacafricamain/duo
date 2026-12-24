@props(['label', 'hint' => null, 'error' => null, 'checked' => false, 'value' => '1', 'end' => false])
@php
    $control = \Duo\Ui\Control::make($attributes, $error, $hint, $errors ?? null);
    // After a failed submit an unticked box is missing from the old input, so the old input as a whole decides.
    $checked = session()->hasOldInput() && $control->name ? \Duo\Ui\Control::has($control->value(null), $value) : $checked;
@endphp
<div>
    <label class="duo-choice{{ $end ? ' is-end' : '' }} {{ $attributes->get('class') }}">
        <input type="checkbox" role="switch" id="{{ $control->id }}" value="{{ $value }}" @checked($checked) @if ($control->error) aria-invalid="true" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $attributes->except(['id', 'class'])->class('duo-switch') }}>
        <span class="duo-choice-text"><span>{{ $label }}</span>@if ($hint)<small id="{{ $control->id }}-hint">{{ $hint }}</small>@endif</span>
    </label>
    @if ($control->error)<p class="duo-field-error" id="{{ $control->id }}-error">{{ \Duo\Support\Icon::svg('error') }}<span>{{ $control->error }}</span></p>@endif
</div>
