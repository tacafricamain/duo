@use(Duo\Support\Icon)

@props(['pages'])
@php
    $live = \Duo\Ui\Page::paginates();
    $total = method_exists($pages, 'total') ? $pages->total() : null;
    $numbers = array_map(\Duo\Ui\Page::number(...), ['from' => (int) $pages->firstItem(), 'to' => (int) $pages->lastItem(), 'total' => (int) $total]);
@endphp
<nav aria-label="{{ __('duo::ui.pages') }}" {{ $attributes->class('duo-pagination') }}>
    <p>{{ __($total === null ? 'duo::ui.showing_simple' : 'duo::ui.showing', $numbers) }}</p>
    @foreach ([['previous', 'chevron_left', $pages->previousPageUrl(), 'previousPage'], ['next', 'chevron_right', $pages->nextPageUrl(), 'nextPage']] as [$text, $icon, $url, $method])
        @if ($live)
            <button type="button" class="duo-icon-button" wire:click="{{ $method }}('{{ $pages->getPageName() }}')" aria-label="{{ __("duo::ui.{$text}") }}" @disabled($url === null)>{{ Icon::svg($icon, 'duo-turns') }}</button>
        @else
            <a class="duo-icon-button" aria-label="{{ __("duo::ui.{$text}") }}" @if ($url) href="{{ $url }}" rel="{{ $text === 'next' ? 'next' : 'prev' }}" @else role="link" aria-disabled="true" @endif>{{ Icon::svg($icon, 'duo-turns') }}</a>
        @endif
    @endforeach
</nav>
