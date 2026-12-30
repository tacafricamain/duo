<?php

declare(strict_types=1);

namespace Duo\Actions\Views;

use Illuminate\View\ComponentAttributeBag;

/**
 * Draws the same buttons for many records. Drawing one with Blade takes much longer than everything else about a row, so
 * that happens once for each look, with marks in place of what is different for every record. Those are filled in here.
 *
 * What it makes is exactly what the buttons would have drawn themselves.
 */
final class Stencil
{
    /** Characters that nothing else uses, so that no text can look like a mark. */
    private const string MARK = "\u{E0D0}";

    /** @var array<string, string> */
    private array $known = [];

    /** @var array<string, string> */
    private array $values = [];

    public function draw(ActionView|GroupView $view): string
    {
        $this->values = [];
        $form = $this->mark($view);
        $html = $this->known[$form->fingerprint()] ??= self::tidy($form->toHtml());

        return $this->values === [] ? $html : strtr($html, $this->values);
    }

    /** Without the marks that Livewire puts around conditions. Buttons have a key, so it doesn't need them to know which is which. */
    private static function tidy(string $html): string
    {
        $html = str_replace('data-duo-action="data-duo-action"', 'data-duo-action', $html);

        return trim((string) preg_replace(['/<!--\[if (END)?BLOCK\]><!\[endif\]-->/', '/>\s+</', '/\s{2,}/'], ['', '><', ' '], $html));
    }

    private function mark(ActionView|GroupView $view): ActionView|GroupView
    {
        if ($view instanceof GroupView) {
            return new GroupView($this->replace(e($view->label)), $view->icon, $view->variant, $view->isJoined, array_map($this->mark(...), $view->actions));
        }

        // These are escaped already.
        $attributes = $view->attributes->getAttributes();

        if (isset($attributes['wire:click'])) {
            $attributes['wire:click'] = $this->replace($attributes['wire:click']);
        }

        return new ActionView(...[
            ...get_object_vars($view),
            'label' => $this->replace(e($view->label)),
            'tooltip' => $view->tooltip === null ? null : $this->replace(e($view->tooltip)),
            'url' => $view->url === null ? null : $this->replace(e($view->url)),
            'attributes' => new ComponentAttributeBag($attributes),
        ]);
    }

    private function replace(string $value): string
    {
        $mark = self::MARK.count($this->values).self::MARK;
        $this->values[$mark] = $value;

        return $mark;
    }
}
