@props(['legend', 'columns' => 1])
<fieldset {{ $attributes->class('duo-field') }}><legend>{{ $legend }}</legend><x-duo::fields :$columns>{{ $slot }}</x-duo::fields></fieldset>
