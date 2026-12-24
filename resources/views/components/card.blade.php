@props(['title' => null, 'description' => null, 'level' => 2, 'tinted' => false, 'flush' => false, 'href' => null])
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['duo-card', 'is-tinted' => $tinted, 'is-flush' => $flush]) }}>
    @if ($title !== null)<x-duo::heading :$title :$description :$level>{{ $actions ?? '' }}</x-duo::heading>@endif
    {{ $slot }}
</{{ $href ? 'a' : 'div' }}>
