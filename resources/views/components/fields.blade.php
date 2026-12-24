@props(['columns' => 1])
<div {{ $attributes->class('duo-fields')->style("--duo-columns: {$columns}") }}>{{ $slot }}</div>
