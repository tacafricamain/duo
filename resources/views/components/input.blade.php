@use(Duo\Support\Icon)

@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'type' => 'text', 'value' => null, 'icon' => null, 'prefix' => null, 'suffix' => null])
@php($control = \Duo\Ui\Control::make($attributes, $error, $hint, $errors ?? null))
<x-duo::field :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    <div class="duo-control">
        {{ Icon::svg($icon) }}
        @if ($prefix !== null)<span class="duo-affix" id="{{ $control->id }}-prefix">{{ $prefix }}</span>@endif
        <input type="{{ $type }}" id="{{ $control->id }}" @if ($type !== 'password' && ($shown = $control->value($value)) !== null) value="{{ $shown }}" @endif @if ($control->error) aria-invalid="true" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $attributes->except(['id', 'class'])->class('duo-input') }}>
        @if ($suffix !== null)<span class="duo-affix">{{ $suffix }}</span>@endif
        @if ($type === 'password')<button type="button" class="duo-icon-button" aria-label="{{ __('duo::ui.show_password') }}" aria-pressed="false" aria-controls="{{ $control->id }}" data-duo-reveal>{{ Icon::svg('visibility') }}</button>@endif
        {{ $actions ?? '' }}
    </div>
</x-duo::field>
