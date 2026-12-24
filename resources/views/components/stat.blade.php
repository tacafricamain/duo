@use(Duo\Support\Icon)

@props(['label', 'value', 'icon' => null, 'tone' => null, 'note' => null])
<div {{ $attributes->class(['duo-stat', "duo-tone-{$tone}" => $tone]) }}>
    @if ($icon)<span class="duo-stat-icon">{{ Icon::svg($icon) }}</span>@endif
    <div class="duo-stat-text"><span class="duo-stat-label">{{ $label }}</span><span class="duo-stat-value">{{ $value }}</span>@if ($note)<span class="duo-stat-note">{{ $note }}</span>@endif{{ $slot }}</div>
</div>
