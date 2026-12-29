@use(Duo\Panels\Hook)
@use(Duo\Panels\Navigation\Builder)
@use(Duo\Panels\Panel)
@use(Duo\Panels\User)

{{-- What surrounds every page of a panel. --}}
@props(['title' => null, 'page' => null, 'width' => null, 'subNavigation' => [], 'subNavigationPosition' => null])
@php
    $panel = Panel::get();
    $user = User::current();
    $menu = $panel->getNavigation();
    $bottomBar = $panel->getBottomBar();
    $subLinks = Builder::links($subNavigation);
    $width ??= $panel->getMaxContentWidth();
    $hook = fn (Hook $at) => $panel->renderHooks($at, $page);
@endphp
<x-duo::shell :$title :brand="$panel->getBrandName()" :logo="$panel->getLogo()" :logo-dark="$panel->getDarkLogo()" :logo-height="$panel->getLogoHeight()"
    :home="$panel->getUrl()" :sidebar="$panel->getSidebar()->value" :class="'duo-width-'.$width->value" {{ $attributes->merge(\Duo\Panels\Behaviour::attributes($panel)) }}>
    <x-slot:head>{{ $hook(Hook::Head) }}</x-slot:head>
    <x-slot:banner>{{ $hook(Hook::Banner) }}</x-slot:banner>
    <x-slot:start>{{ $hook(Hook::TopbarStart) }}</x-slot:start>
    @if ($panel->hasTopNavigation() && $menu !== [])
        <x-slot:top>@include('duo::panels.top-menu', ['groups' => $menu])</x-slot:top>
    @endif
    <x-slot:end>
        {{ $hook(Hook::TopbarEnd) }}
        @if ($user !== null && ($panel->hasDatabaseNotifications() || $panel->hasBroadcasting()))
            <livewire:duo-notifications :list="$panel->hasDatabaseNotifications()" :poll="$panel->getDatabaseNotificationsPolling()" :broadcasting="$panel->hasBroadcasting()" />
        @endif
        @if ($panel->hasUserMenu() && $user !== null)
            <x-duo::account-menu :name="$user->name" :email="$user->email" :photo="$user->avatar" :themes="$panel->hasThemeSwitcher()">
                @if ($panel->hasProfile())<x-duo::menu-item icon="person" :href="$panel->route('auth.profile')">{{ __('duo::panels.profile') }}</x-duo::menu-item>@endif
                @foreach ($panel->getUserMenuItems() as $link)
                    <x-duo::menu-item :icon="$link->icon" :href="$link->url" :target="$link->newTab ? '_blank' : null" :data-duo-reload="$link->reload">{{ $link->label }}</x-duo::menu-item>
                @endforeach
                <x-duo::menu-item icon="logout" type="submit" form="duo-sign-out">{{ __('duo::panels.sign_out') }}</x-duo::menu-item>
            </x-duo::account-menu>
        @elseif ($panel->hasThemeSwitcher())
            <x-duo::theme-switch />
        @endif
    </x-slot:end>
    @if ($menu !== [])
        <x-slot:nav>
            {{ $hook(Hook::NavStart) }}
            @include('duo::panels.menu', ['groups' => $menu])
            {{ $hook(Hook::NavEnd) }}
        </x-slot:nav>
    @endif
    @if ($bottomBar !== [])
        <x-slot:bottom>
            @foreach ($bottomBar as $link)
                <x-duo::bottom-item :href="$link->url" :icon="$link->icon" :active="$link->active" :data-duo-reload="$link->reload">{{ $link->label }}</x-duo::bottom-item>
            @endforeach
        </x-slot:bottom>
    @endif

    {{ $hook(Hook::ContentStart) }}
    @if ($subLinks === [])
        {{ $slot }}
    @else
        <div class="duo-with-sub is-{{ ($subNavigationPosition ?? $panel->getSubNavigationPosition())->value }}">
            <nav class="duo-sub-nav" aria-label="{{ __('duo::panels.section') }}">
                <ul class="duo-nav-list" role="list">
                    @foreach ($subLinks as $link)
                        <x-duo::nav-item :href="$link->url" :icon="$link->icon" :active="$link->active" :badge="$link->badge" :badge-tone="$link->badgeTone" :data-duo-reload="$link->reload">{{ $link->label }}</x-duo::nav-item>
                    @endforeach
                </ul>
            </nav>
            <div class="duo-sub-main">{{ $slot }}</div>
        </div>
    @endif
    {{ $hook(Hook::ContentEnd) }}

    @if ($user !== null)<form id="duo-sign-out" method="post" action="{{ $panel->route('auth.logout') }}" hidden>@csrf</form>@endif
</x-duo::shell>
