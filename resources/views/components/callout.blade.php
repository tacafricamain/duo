@use(Duo\Support\Icon)

@props(['tone' => 'primary', 'title' => null, 'icon' => null])
@php($icon ??= ['success' => 'check_circle', 'warning' => 'warning', 'error' => 'error'][$tone] ?? 'info')
<div {{ $attributes->class(['duo-callout', "duo-tone-{$tone}"])->merge(['role' => $tone === 'error' ? 'alert' : null]) }}>
    {{ Icon::svg($icon) }}
    <div class="duo-callout-text">@if ($title)<strong>{{ $title }}</strong>@endif<div>{{ $slot }}</div></div>
</div>
