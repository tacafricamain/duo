<div class="duo-summary">
    @foreach ($parts as $summary)
        <section>
            @if ($summary['step'] !== null)
                <x-duo::heading :title="$summary['step']">
                    <x-duo::button variant="text" size="sm" :data-duo-step-to="$summary['token']">{{ __('duo::forms.change') }}<span class="duo-sr">: {{ $summary['step'] }}</span></x-duo::button>
                </x-duo::heading>
            @endif
            <dl class="duo-details">
                @foreach ($summary['values'] as $value)
                    <div><dt>{{ $value['label'] }}</dt><dd>@if ($value['value'] === '')<span class="duo-muted">{{ __('duo::forms.not_filled_in') }}</span>@else{{ $value['value'] }}@endif</dd></div>
                @endforeach
            </dl>
        </section>
    @endforeach
</div>
