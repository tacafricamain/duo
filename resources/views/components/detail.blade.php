@props(['label'])
<div {{ $attributes }}><dt>{{ $label }}</dt><dd>{{ $slot->isEmpty() ? '–' : $slot }}</dd></div>
