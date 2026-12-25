@props(['name', 'active' => false])
<div role="tabpanel" id="panel-{{ $name }}" aria-labelledby="tab-{{ $name }}" @if (! $active) hidden @endif {{ $attributes->merge(['tabindex' => 0])->class('duo-tab-panel') }}>{{ $slot }}</div>
