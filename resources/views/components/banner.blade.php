@use(Duo\Support\Icon)

@props(['tone' => 'primary', 'icon' => null, 'label' => null])
<section aria-label="{{ $label ?? trim(strip_tags($slot)) }}" {{ $attributes->class(['duo-banner', "duo-tone-{$tone}"]) }}>
    {{ Icon::svg($icon ?? 'campaign') }}
    <div class="duo-callout-text">{{ $slot }}</div>
    {{ $actions ?? '' }}
</section>
