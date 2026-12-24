@foreach ($groups as $group)
    <x-duo::nav-group :label="$group->label" :collapsible="$group->collapsible" :collapsed="$group->collapsed && ! $group->isOpen()">
        @foreach ($group->links as $link)
            <x-duo::nav-item :href="$link->url" :icon="$link->icon" :active="$link->active" :badge="$link->badge" :badge-tone="$link->badgeTone" :target="$link->newTab ? '_blank' : null" :data-duo-reload="$link->reload">
                {{ $link->label }}
                @if ($link->children !== [] && $link->isOpen())
                    <x-slot:items>
                        @foreach ($link->children as $child)
                            <x-duo::nav-item :href="$child->url" :icon="$child->icon" :active="$child->active" :badge="$child->badge" :badge-tone="$child->badgeTone" :target="$child->newTab ? '_blank' : null" :data-duo-reload="$child->reload">{{ $child->label }}</x-duo::nav-item>
                        @endforeach
                    </x-slot:items>
                @endif
            </x-duo::nav-item>
        @endforeach
    </x-duo::nav-group>
@endforeach
