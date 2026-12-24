@props(['name', 'email' => null, 'photo' => null, 'role' => null])
<div data-duo-menu>
    <button type="button" class="duo-account-button" aria-label="{{ __('duo::ui.account', ['name' => $name]) }}"><x-duo::avatar :$name :src="$photo" size="sm" /></button>
    <div popover="manual" class="duo-menu duo-account">
        @if ($email)<p class="duo-account-email">{{ $email }}</p>@endif
        <x-duo::avatar :$name :src="$photo" size="lg" />
        <p class="duo-account-name">{{ $name }}</p>
        @if ($role)<p class="duo-muted">{{ $role }}</p>@endif
        @if ($slot->isNotEmpty())<div class="duo-account-items" role="menu" aria-label="{{ __('duo::ui.account', ['name' => $name]) }}">{{ $slot }}</div>@endif
    </div>
</div>
