@props(['size' => 'md', 'label' => null])
<span role="status" {{ $attributes }}><span class="duo-spinner @if ($size === 'sm') is-sm @endif"></span><span class="duo-sr">{{ $label ?? __('duo::ui.loading') }}</span></span>
