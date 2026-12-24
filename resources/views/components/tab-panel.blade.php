@props(['name', 'active' => false])
<div role="tabpanel" id="panel-{{ $name }}" aria-labelledby="tab-{{ $name }}" tabindex="0" @if (! $active) hidden @endif {{ $attributes->class('duo-tab-panel') }}>{{ $slot }}</div>
