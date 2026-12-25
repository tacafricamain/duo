<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Duo\Forms\Concerns\HasOptions;
use Duo\Schemas\Components\Field;

/** One from a short list that is all in view, with room to explain each. */
final class Radio extends Field
{
    use HasOptions;

    protected string $view = 'duo::forms.radio';

    private bool $inline = false;

    /** Next to each other. */
    public function inline(bool $inline = true): static
    {
        $this->inline = $inline;

        return $this;
    }

    /** Yes or no, saved as true or false. */
    public function yesNo(?string $yes = null, ?string $no = null): static
    {
        return $this->inline()->options(fn (): array => [1 => $yes ?? __('duo::forms.yes'), 0 => $no ?? __('duo::forms.no')])->saveStateUsing(fn (mixed $state): ?bool => $state === null ? null : (bool) $state);
    }

    protected function props(): array
    {
        return ['options' => $this->getFlatOptions(), 'descriptions' => $this->getDescriptions(), 'disabledOptions' => $this->getDisabledOptions(), 'inline' => $this->inline];
    }
}
