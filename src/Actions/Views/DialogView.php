<?php

declare(strict_types=1);

namespace Duo\Actions\Views;

use Duo\Schemas\Views\SchemaView;
use Illuminate\Contracts\Support\Htmlable;

/** An open dialog, as a screen may see it. */
final class DialogView implements Htmlable
{
    /**
     * @param  string  $id  Different every time a dialog opens
     * @param  string  $name  Of what it holds: "dialog-0" for the lowest one
     * @param  Htmlable|null  $content  What is above the fields
     * @param  list<Htmlable>  $actions  Other buttons than the ones that send and close it
     * @param  string|null  $submitLabel  Null if there is nothing to send, or if a wizard does that
     * @param  array<string, string>  $extraSubmits  Labels, by the call to Livewire that they make
     * @param  bool  $isQuestion  Whether it only asks for a yes
     * @param  string|null  $side  Null if it is in the middle of the screen
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $title,
        public readonly ?string $text,
        public readonly ?Htmlable $content,
        public readonly ?SchemaView $form,
        public readonly array $actions,
        public readonly ?string $submitLabel,
        public readonly array $extraSubmits,
        public readonly string $cancelLabel,
        public readonly bool $isDanger,
        public readonly bool $isQuestion,
        public readonly string $size,
        public readonly ?string $side,
        public readonly bool $isDismissible,
    ) {}

    public function toHtml(): string
    {
        return trim(view('duo::actions.dialog', ['dialog' => $this])->render());
    }

    /**
     * Different whenever something would look different, besides the parts of the form.
     *
     * @internal
     */
    public function fingerprint(): string
    {
        return hash('xxh32', (string) json_encode([
            $this->id, $this->title, $this->text, $this->content?->toHtml(), $this->submitLabel, $this->extraSubmits, $this->cancelLabel, $this->isDanger, $this->isDismissible,
            array_map(fn (Htmlable $action): string => $action instanceof ActionView || $action instanceof GroupView ? $action->fingerprint() : $action->toHtml(), $this->actions),
        ], JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
