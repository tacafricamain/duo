@use(Duo\Panels\Hook)
@use(Duo\Panels\Panel)
@use(Duo\Panels\User)

{{-- What surrounds the screens for signing in, registering and so on. --}}
@props(['title', 'intro' => null, 'page' => null])
@php($panel = Panel::get())
<x-duo::sign-in :$title :$intro :brand="$panel->getBrandName()" :logo="$panel->getLogo()" :logo-dark="$panel->getDarkLogo()" :logo-height="$panel->getLogoHeight()" {{ $attributes->merge(\Duo\Panels\Behaviour::attributes($panel)) }}>
    <x-slot:head>{{ $panel->renderHooks(Hook::Head, $page) }}</x-slot:head>
    {{ $panel->renderHooks(Hook::AccountStart, $page) }}
    {{ $slot }}
    {{ $panel->renderHooks(Hook::AccountEnd, $page) }}
    @if (($user = User::current()) !== null)
        <x-slot:foot>
            <form method="post" action="{{ $panel->route('auth.logout') }}" class="duo-row">@csrf
                <span class="duo-muted">{{ __('duo::panels.signed_in_as', ['name' => $user->email ?? $user->name]) }}</span>
                <x-duo::button type="submit" variant="text">{{ __('duo::panels.sign_out') }}</x-duo::button>
            </form>
        </x-slot:foot>
    @endif
</x-duo::sign-in>
