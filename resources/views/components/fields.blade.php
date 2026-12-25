@props(['columns' => 1])
<div {{ $attributes->class('duo-fields')->merge(\Duo\Ui\Columns::grid($columns)->getAttributes(), false) }}>{{ $slot }}</div>
