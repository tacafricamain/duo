@props(['title', 'picture' => 'nothing'])
<div {{ $attributes->class('duo-empty') }}>
    <svg viewBox="0 0 220 140" fill="none" aria-hidden="true">
        <ellipse cx="110" cy="126" rx="84" ry="8" fill="var(--duo-hover)"/>
        @if ($picture === 'search')
            <rect x="42" y="30" width="100" height="84" rx="12" fill="var(--duo-sheet)" stroke="var(--duo-hairline)" stroke-width="2"/>
            <path d="M58 52h52M58 68h68M58 84h40" stroke="var(--duo-track)" stroke-width="6" stroke-linecap="round"/>
            <circle cx="146" cy="78" r="26" fill="var(--duo-primary-soft)" stroke="var(--duo-primary)" stroke-width="5"/>
            <path d="m165 97 16 16" stroke="var(--duo-primary)" stroke-width="8" stroke-linecap="round"/>
        @elseif ($picture === 'done')
            <circle cx="110" cy="70" r="46" fill="var(--duo-success-soft)"/>
            <path d="m89 71 15 15 28-31" stroke="var(--duo-success)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M44 40v12M38 46h12M176 32v10M171 37h10M184 88v8M180 92h8" stroke="var(--duo-hairline)" stroke-width="3" stroke-linecap="round"/>
        @else
            <rect x="70" y="18" width="80" height="60" rx="8" fill="var(--duo-primary-soft)"/>
            <rect x="60" y="30" width="100" height="64" rx="8" fill="var(--duo-sheet)" stroke="var(--duo-hairline)" stroke-width="2"/>
            <path d="M76 48h44M76 62h28" stroke="var(--duo-track)" stroke-width="6" stroke-linecap="round"/>
            <path d="M42 74h38l8 14h44l8-14h38v38a10 10 0 0 1-10 10H52a10 10 0 0 1-10-10z" fill="var(--duo-active)"/>
        @endif
    </svg>
    <p class="duo-empty-title">{{ $title }}</p>
    @if ($slot->isNotEmpty())<div>{{ $slot }}</div>@endif
    @isset($actions)<div class="duo-empty-actions duo-row">{{ $actions }}</div>@endisset
</div>
