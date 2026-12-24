@use(Duo\Support\Icon)

@props(['title', 'open' => false, 'group' => null])
<details @if ($group) name="{{ $group }}" @endif @if ($open) open @endif {{ $attributes->class('duo-accordion') }}>
    <summary>{{ $title }}{{ Icon::svg('keyboard_arrow_down') }}</summary>
    <div class="duo-accordion-body">{{ $slot }}</div>
</details>
