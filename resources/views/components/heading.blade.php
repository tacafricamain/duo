@props(['title', 'description' => null, 'level' => 2])
<div {{ $attributes->class('duo-heading') }}>
    <div class="duo-heading-text"><h{{ $level }}>{{ $title }}</h{{ $level }}>@if ($description)<p>{{ $description }}</p>@endif</div>
    @if ($slot->isNotEmpty())<div class="duo-heading-end">{{ $slot }}</div>@endif
</div>
