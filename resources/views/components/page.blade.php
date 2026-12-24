@props(['title' => null, 'description' => null, 'narrow' => false])
<div {{ $attributes->class(['duo-page', 'is-narrow' => $narrow]) }}>
    @if ($title !== null)<x-duo::heading :$title :$description level="1">{{ $actions ?? '' }}</x-duo::heading>@endif
    {{ $slot }}
</div>
