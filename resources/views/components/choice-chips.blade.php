@use(Duo\Ui\Control)
@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'options' => [], 'value' => null, 'multiple' => false])
@php
    $control = Control::make($attributes, $error, $hint, $errors ?? null);
    $chosen = $control->value($value);
@endphp
<x-duo::field group :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    <div class="duo-row">
        @foreach (\Duo\Support\Options::from($options) as $key => $text)
            <label class="duo-chip"><input type="{{ $multiple ? 'checkbox' : 'radio' }}" value="{{ $key }}" @checked(Control::has($chosen, $key)) {{ $attributes->except(['id', 'class']) }}>{{ \Duo\Support\Icon::svg('check', 'duo-chip-check') }}{{ $text }}</label>
        @endforeach
    </div>
</x-duo::field>
