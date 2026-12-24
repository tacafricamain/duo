@props(['label'])
{{-- Wide tables scroll inside this box. It can be focused so that the arrow keys scroll it too. --}}
<div class="duo-table-wrap" role="region" aria-label="{{ $label }}" tabindex="0">
    <table {{ $attributes->class('duo-table') }}>
        @isset($head)<thead><tr>{{ $head }}</tr></thead>@endisset
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
