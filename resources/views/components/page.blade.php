@props(['title' => null, 'description' => null, 'narrow' => false, 'breadcrumbs' => null, 'actions' => null])
<div {{ $attributes->class(['duo-page', 'is-narrow' => $narrow]) }}>
    @if ($breadcrumbs)<x-duo::breadcrumbs :items="$breadcrumbs" />@endif
    @if ($title !== null)<x-duo::heading :$title :$description level="1">{{ $actions ?? '' }}</x-duo::heading>@endif
    {{ $slot }}
</div>
