@use(Duo\Support\Icon)

<div class="duo-inbox" @if ($list && $poll !== null) data-duo-poll="{{ $poll }}" @endif @if ($channel !== null) data-duo-echo="{{ $channel }}" @endif>
    @if ($list)
        <x-duo::icon-button icon="notifications" :label="__('duo::notifications.title')" :$badge :badge-label="$badge === null ? null : __('duo::notifications.unread', ['count' => $badge])" opens="duo-notifications" />

        {{-- inbox.ts asks for the list when this opens, also if someone was quicker than Livewire. --}}
        <x-duo::sheet :title="__('duo::notifications.title')" id="duo-notifications" class="duo-inbox-sheet">
            @if (! $isOpen)
                <x-duo::skeleton lines="6" />
            @elseif ($days->isEmpty())
                <x-duo::empty picture="done" :title="__('duo::notifications.empty')">{{ __('duo::notifications.empty_text') }}</x-duo::empty>
            @else
                <div class="duo-inbox-tools">
                    @if ($unread > 0)<x-duo::button variant="text" size="sm" icon="done_all" wire:key="all" wire:click="markAllAsRead">{{ __('duo::notifications.all_read') }}</x-duo::button>@endif
                    <x-duo::button variant="text" size="sm" wire:key="clear" wire:click="removeRead">{{ __('duo::notifications.clear_read') }}</x-duo::button>
                </div>
                @foreach ($days as $day => $items)
                    <section wire:key="{{ $day }}">
                        <h3 class="duo-inbox-day">{{ $day }}</h3>
                        <ul class="duo-inbox-list" role="list">
                            @foreach ($items as $item)
                                <li wire:key="{{ $item->id }}" @class(['duo-inbox-item', "duo-tone-{$item->tone}" => $item->tone, 'is-unread' => ! $item->isRead])>
                                    {{ Icon::svg($item->icon) }}
                                    <div class="duo-inbox-text">
                                        <p class="duo-inbox-title">{{ $item->title }}@unless ($item->isRead)<span class="duo-sr"> ({{ __('duo::notifications.unread_one') }})</span>@endunless</p>
                                        @if ($item->text !== null)<p>{{ $item->text }}</p>@endif
                                        <p class="duo-inbox-time">{{ $item->time }}</p>
                                        @if ($item->buttons !== [])
                                            <div class="duo-actions">
                                                @foreach ($item->buttons as $button)
                                                    @if (isset($button['url']) && ! empty($button['newTab']))
                                                        <x-duo::link :href="$button['url']" target="_blank" rel="noopener" wire:click="markAsRead('{{ $item->id }}')">{{ $button['label'] }}</x-duo::link>
                                                    @elseif (isset($button['url']))
                                                        <x-duo::link :href="$button['url']" wire:click.prevent="follow('{{ $item->id }}', {{ $loop->index }})">{{ $button['label'] }}</x-duo::link>
                                                    @elseif (isset($button['event']))
                                                        <x-duo::link data-duo-event="{{ $button['event'] }}" data-duo-detail="{{ json_encode($button['detail'] ?? (object) []) }}" wire:click="markAsRead('{{ $item->id }}')">{{ $button['label'] }}</x-duo::link>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    <x-duo::icon-button :icon="$item->isRead ? 'mail' : 'check'" size="sm" :label="$item->isRead ? __('duo::notifications.unread_again') : __('duo::notifications.read')" wire:click="toggleRead('{{ $item->id }}')" />
                                    <x-duo::icon-button icon="close" size="sm" :label="__('duo::notifications.remove')" wire:click="remove('{{ $item->id }}')" data-duo-removes />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                @if ($hasMore)<x-duo::button variant="text" wire:click="showMore">{{ __('duo::notifications.more') }}</x-duo::button>@endif
            @endif
        </x-duo::sheet>
    @endif
</div>
