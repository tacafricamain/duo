{{-- The menu in the top bar. A group is a button that opens its links. --}}
@foreach ($groups as $group)
    @if ($group->label === null)
        @foreach ($group->links as $link)
            <a href="{{ $link->url }}" class="duo-top-link" @if ($link->isOpen()) aria-current="page" @endif @if ($link->newTab) target="_blank" @endif @if ($link->reload) data-duo-reload @endif>{{ $link->label }}@if ($link->badge !== null)<x-duo::badge :tone="$link->badgeTone">{{ $link->badge }}</x-duo::badge>@endif</a>
        @endforeach
    @else
        <x-duo::menu :label="$group->label">
            <x-slot:trigger><button type="button" @class(['duo-top-link', 'is-open' => $group->isOpen()])>{{ $group->label }}{{ \Duo\Support\Icon::svg('arrow_drop_down') }}</button></x-slot:trigger>
            @foreach ($group->links as $link)
                @foreach ([$link, ...$link->children] as $item)
                    <x-duo::menu-item :icon="$item->icon" :href="$item->url" :aria-current="$item->active ? 'page' : null" :target="$item->newTab ? '_blank' : null" :data-duo-reload="$item->reload">{{ $item->label }}</x-duo::menu-item>
                @endforeach
            @endforeach
        </x-duo::menu>
    @endif
@endforeach
