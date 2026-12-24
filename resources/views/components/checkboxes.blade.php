@use(Duo\Ui\Control)
@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'options' => [], 'value' => null, 'inline' => false])
@php
    $control = Control::make($attributes, $error, $hint, $errors ?? null);
    $chosen = $control->value($value);
@endphp
<x-duo::field group :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    <div class="duo-choices {{ $inline ? 'is-inline' : '' }}">
        @foreach (\Duo\Support\Options::from($options) as $key => $text)
            <label class="duo-choice"><input type="checkbox" value="{{ $key }}" @checked(Control::has($chosen, $key)) {{ $attributes->except(['id', 'class'])->class('duo-checkbox') }}><span class="duo-choice-text">{{ $text }}</span></label>
        @endforeach
    </div>
</x-duo::field>
