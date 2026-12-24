@use(Duo\Panels\User)
@php($user = request()->hasSession() ? User::current() : null)
<x-duo::document :$title>
    <main class="duo-sign-in">
        <div class="duo-error-page">
            <p class="duo-error-code">{{ $status }}</p>
            <h1>{{ $title }}</h1>
            <p class="duo-muted">{{ $text }}</p>
            <div class="duo-row">
                {{-- The first page of the panel is no help to someone who may not enter. --}}
                @if ($status !== 403 || ($user !== null && $panel->allows(auth()->user())))<x-duo::button :href="url($panel->getPath() ?: '/')">{{ __('duo::panels.go_home', ['panel' => $panel->getBrandName()]) }}</x-duo::button>@endif
                @if ($status === 403 && $user !== null)
                    <form method="post" action="{{ $panel->route('auth.logout') }}">@csrf<x-duo::button type="submit" variant="outlined">{{ __('duo::panels.sign_out') }}</x-duo::button></form>
                @endif
            </div>
            @if ($status === 403 && $user !== null)<p class="duo-muted">{{ __('duo::panels.signed_in_as', ['name' => $user->email ?? $user->name]) }}</p>@endif
        </div>
    </main>
</x-duo::document>
