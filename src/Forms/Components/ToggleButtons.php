<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use Duo\Forms\Concerns\HasOptions;
use Duo\Schemas\Components\Field;
use Duo\Support\Symbol;

/** A few short options as buttons. */
final class ToggleButtons extends Field
{
    use HasOptions;

    protected string $view = 'duo::forms.toggle-buttons';

    private bool $multiple = false;

    private bool $grouped = false;

    /** @var array<array-key, Symbol|string>|Closure */
    private array|Closure $icons = [];

    /** @var array<array-key, string>|Closure */
    private array|Closure $tones = [];

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    /** Joins them into one bar. Best with two to four short words. */
    public function grouped(bool $grouped = true): static
    {
        $this->grouped = $grouped;

        return $this;
    }

    /** @param  array<array-key, Symbol|string>|Closure  $icons  By value. An enum can have them in an icon() method */
    public function icons(array|Closure $icons): static
    {
        $this->icons = $icons;

        return $this;
    }

    /** @param  array<array-key, string>|Closure  $tones  success, warning, error or primary, by value. An enum can have them in a tone() method */
    public function tones(array|Closure $tones): static
    {
        $this->tones = $tones;

        return $this;
    }

    /** Yes or no, saved as true or false. */
    public function yesNo(?string $yes = null, ?string $no = null): static
    {
        return $this->grouped()->options(fn (): array => [1 => $yes ?? __('duo::forms.yes'), 0 => $no ?? __('duo::forms.no')])->saveStateUsing(fn (mixed $state): ?bool => $state === null ? null : (bool) $state);
    }

    public function isMultiple(): bool
    {
        return $this->multiple;
    }

    protected function props(): array
    {
        return [
            'options' => $this->getFlatOptions(),
            'disabledOptions' => $this->getDisabledOptions(),
            'icons' => (array) $this->evaluate($this->icons) + $this->fromEnum('icon'),
            'tones' => (array) $this->evaluate($this->tones) + $this->fromEnum('tone'),
            'multiple' => $this->multiple,
            'grouped' => $this->grouped,
        ];
    }
}
