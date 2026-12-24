@props(['title', 'description' => null, 'level' => 2, 'columns' => 1])
<section {{ $attributes->class('duo-section') }}>
    <x-duo::heading :$title :$description :$level>{{ $actions ?? '' }}</x-duo::heading>
    <x-duo::fields :$columns>{{ $slot }}</x-duo::fields>
</section>
