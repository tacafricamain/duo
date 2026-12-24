@props(['tone' => 'error', 'label' => null])
<span {{ $attributes->class(['duo-badge', "duo-tone-{$tone}"]) }}>{{ $slot }}@if ($label)<span class="duo-sr"> {{ $label }}</span>@endif</span>
