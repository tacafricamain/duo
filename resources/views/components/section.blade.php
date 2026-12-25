@use(Duo\Support\Icon)

@props(['title', 'description' => null, 'level' => 2, 'columns' => 1, 'icon' => null, 'collapsible' => false, 'collapsed' => false, 'errors' => 0])
@if ($collapsible)
    <details @if (! $collapsed) open @endif {{ $attributes->class(['duo-section', 'is-collapsible']) }}>
        <summary>
            {{ Icon::svg($icon, 'duo-section-icon') }}
            <x-duo::heading :$title :$description :$level />
            @if ($errors)<span class="duo-mistakes"><span class="duo-sr">({{ trans_choice('duo::forms.errors', $errors) }})</span></span>@endif
            {{ Icon::svg('keyboard_arrow_down', 'duo-section-arrow') }}
        </summary>
        @isset($actions)<div class="duo-row">{{ $actions }}</div>@endisset
        <x-duo::fields :$columns>{{ $slot }}</x-duo::fields>
    </details>
@else
    <section {{ $attributes->class('duo-section') }}>
        @if ($icon)
            <div class="duo-section-head">{{ Icon::svg($icon, 'duo-section-icon') }}<x-duo::heading :$title :$description :$level>{{ $actions ?? '' }}</x-duo::heading></div>
        @else
            <x-duo::heading :$title :$description :$level>{{ $actions ?? '' }}</x-duo::heading>
        @endif
        <x-duo::fields :$columns>{{ $slot }}</x-duo::fields>
    </section>
@endif
