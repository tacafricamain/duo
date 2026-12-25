@use(Duo\Ui\Control)
@props(['label' => null, 'hint' => null, 'error' => null, 'optional' => false, 'options' => [], 'value' => null, 'inline' => false, 'descriptions' => [], 'disabledOptions' => [], 'columns' => 1, 'searchable' => false, 'selectsAll' => false])
@php
    $control = Control::make($attributes, $error, $hint, $errors ?? null);
    $chosen = $control->value($value);
@endphp
<x-duo::field group :$label :$hint :error="$control->error" :for="$control->id" :$optional :class="$attributes->get('class')">
    @if ($searchable || $selectsAll)
        <div class="duo-choices-tools">
            @if ($searchable)<div class="duo-control"><input type="search" class="duo-input" placeholder="{{ __('duo::ui.search') }}" aria-label="{{ __('duo::forms.search_options', ['label' => $label ?? '']) }}" data-duo-choices-search autocomplete="off"></div>@endif
            @if ($selectsAll)<x-duo::button variant="text" size="sm" data-duo-choices-all data-duo-text="{{ json_encode([__('duo::forms.select_all'), __('duo::forms.clear_all')]) }}" :disabled="$attributes->get('disabled')">{{ __('duo::forms.select_all') }}</x-duo::button>@endif
        </div>
    @endif
    <div @class(['duo-choices', 'is-inline' => $inline, 'has-list-columns' => $columns > 1]) @if ($columns > 1) style="--duo-list-columns: {{ $columns }}" @endif>
        @foreach (\Duo\Support\Options::from($options) as $key => $text)
            <label class="duo-choice" data-duo-option><input type="checkbox" value="{{ $key }}" @checked(Control::has($chosen, $key)) @disabled(Control::has($disabledOptions, $key)) {{ $control->rest($attributes)->except('aria-required')->class('duo-checkbox') }}><span class="duo-choice-text"><span>{{ $text }}</span>@isset($descriptions[$key])<small>{{ $descriptions[$key] }}</small>@endisset</span></label>
        @endforeach
    </div>
    @if ($searchable)<p class="duo-muted" role="status" data-duo-choices-none data-duo-text="{{ __('duo::ui.no_matches') }}"></p>@endif
</x-duo::field>
