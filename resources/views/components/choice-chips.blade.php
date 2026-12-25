@use(Duo\Ui\Control)
@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'options' => [], 'value' => null, 'multiple' => false, 'disabledOptions' => [], 'icons' => [], 'tones' => []])
@php
    $control = Control::make($attributes, $error, $hint, $errors ?? null);
    $chosen = $control->value($value);
@endphp
<x-duo::field group :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')" :role="$multiple ? null : 'radiogroup'" :aria-required="$multiple ? null : $attributes->get('aria-required')" :aria-invalid="$multiple || ! $control->error ? null : 'true'">
    <div class="duo-row">
        @foreach (\Duo\Support\Options::from($options) as $key => $text)
            <label @class(['duo-chip', 'has-tone' => isset($tones[$key]), "duo-tone-".($tones[$key] ?? '') => isset($tones[$key])])><input type="{{ $multiple ? 'checkbox' : 'radio' }}" value="{{ $key }}" @checked(Control::has($chosen, $key)) @disabled(Control::has($disabledOptions, $key)) {{ $control->rest($attributes)->except('aria-required') }}>{{ \Duo\Support\Icon::svg('check', 'duo-chip-check') }}{{ \Duo\Support\Icon::svg($icons[$key] ?? null) }}{{ $text }}</label>
        @endforeach
    </div>
</x-duo::field>
