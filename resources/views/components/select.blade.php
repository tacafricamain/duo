@use(Duo\Support\Icon)

@use(Duo\Ui\Control)
@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'options' => [], 'value' => null, 'placeholder' => null, 'searchable' => false, 'multiple' => false, 'disabledOptions' => [], 'remote' => null])
@php
    $control = Control::make($attributes, $error, $hint, $errors ?? null);
    $chosen = $control->value($value);
    $options = \Duo\Support\Options::from($options);
    $custom = $searchable || $multiple;
    $placeholder ??= __('duo::ui.choose');
@endphp
<x-duo::field :$label :$hint :error="$control->error" :for="$control->id.($custom ? '-button' : '')" :$optional :class="$attributes->get('class')">
    @isset($actions)<div class="duo-control-row">@endisset
    <div @class(['duo-control', 'duo-combo' => $custom]) @if ($custom) data-duo-select @if ($searchable) data-duo-searchable @endif @if ($remote) data-duo-remote="{{ json_encode($remote) }}" @endif data-duo-texts="{{ json_encode(['none' => __('duo::ui.no_matches'), 'search' => __('duo::ui.search'), 'loading' => __('duo::ui.loading')]) }}" @endif>
        <select id="{{ $control->id }}" @if ($multiple) multiple @endif @if ($custom) tabindex="-1" aria-hidden="true" @endif @if ($control->error) aria-invalid="true" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif {{ $control->rest($attributes)->except('placeholder')->class(['duo-input' => ! $custom]) }}>
            @unless ($multiple)<option value="">{{ $placeholder }}</option>@endunless
            @foreach ($options as $key => $text)
                @if (is_iterable($text))
                    <optgroup label="{{ $key }}">
                        @foreach ($text as $value => $name)<option value="{{ $value }}" @selected(Control::has($chosen, $value)) @disabled(Control::has($disabledOptions, $value))>{{ $name }}</option>@endforeach
                    </optgroup>
                @else
                    <option value="{{ $key }}" @selected(Control::has($chosen, $key)) @disabled(Control::has($disabledOptions, $key))>{{ $text }}</option>
                @endif
            @endforeach
        </select>
        @if ($custom)
            <button type="button" class="duo-input duo-combo-button is-placeholder" id="{{ $control->id }}-button" aria-haspopup="listbox" aria-expanded="false" @if ($label !== null) aria-labelledby="{{ $control->id }}-button-label {{ $control->id }}-button" @endif @if ($control->describedBy) aria-describedby="{{ $control->describedBy }}" @endif data-duo-placeholder="{{ $placeholder }}">{{ $placeholder }}</button>
        @endif
        {{ Icon::svg('keyboard_arrow_down', 'duo-select-arrow') }}
    </div>
    @isset($actions){{ $actions }}</div>@endisset
</x-duo::field>
