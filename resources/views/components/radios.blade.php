@use(Duo\Ui\Control)
@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'options' => [], 'value' => null, 'inline' => false, 'descriptions' => [], 'disabledOptions' => []])
@php
    $control = Control::make($attributes, $error, $hint, $errors ?? null);
    $chosen = $control->value($value);
@endphp
<x-duo::field group :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')" role="radiogroup" :aria-required="$attributes->get('aria-required')" :aria-invalid="$control->error ? 'true' : null">
    <div class="duo-choices {{ $inline ? 'is-inline' : '' }}">
        @foreach (\Duo\Support\Options::from($options) as $key => $text)
            <label class="duo-choice"><input type="radio" value="{{ $key }}" @checked(Control::has($chosen, $key)) @disabled(Control::has($disabledOptions, $key)) {{ $control->rest($attributes)->except('aria-required')->class('duo-radio') }}><span class="duo-choice-text"><span>{{ $text }}</span>@isset($descriptions[$key])<small>{{ $descriptions[$key] }}</small>@endisset</span></label>
        @endforeach
    </div>
</x-duo::field>
