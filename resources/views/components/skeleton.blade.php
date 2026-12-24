@props(['lines' => 1, 'circle' => false])
@for ($line = 1; $line <= $lines; $line++)
    <span aria-hidden="true" {{ $attributes->class(['duo-skeleton', 'is-circle' => $circle])->style(['width: 60%' => $line === $lines && $lines > 1]) }}></span>
@endfor
