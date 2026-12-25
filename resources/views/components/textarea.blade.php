@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'value' => null, 'rows' => 4, 'count' => null])
@php($control = \Duo\Ui\Control::make($attributes, $error, $hint, $errors ?? null))
<x-duo::field :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    <div class="duo-control">
        <textarea id="{{ $control->id }}" rows="{{ $rows }}" style="--duo-rows: {{ $rows }}" @if ($control->error) aria-invalid="true" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $control->rest($attributes)->class('duo-input') }}>{{ $control->value($value) }}</textarea>
    </div>
    @if ($count !== null)<p class="duo-field-count" data-duo-count="{{ $control->id }}" @if ($count) data-duo-max="{{ $count }}" @endif aria-hidden="true"></p>@endif
</x-duo::field>
