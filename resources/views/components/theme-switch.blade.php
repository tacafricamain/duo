@use(Duo\Support\Icon)

<div role="group" aria-label="{{ __('duo::ui.theme') }}" {{ $attributes->class('duo-segmented') }} wire:ignore>
    @foreach (['light' => 'light_mode', 'dark' => 'dark_mode', 'system' => 'computer'] as $theme => $icon)
        <button type="button" class="duo-segment" data-duo-theme-set="{{ $theme }}" data-duo-tip="{{ __("duo::ui.{$theme}") }}" aria-label="{{ __("duo::ui.{$theme}") }}" aria-pressed="{{ \Duo\Support\Appearance::current()->theme() === $theme ? 'true' : 'false' }}">{{ Icon::svg($icon) }}</button>
    @endforeach
</div>
