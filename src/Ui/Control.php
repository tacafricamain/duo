<?php

declare(strict_types=1);

namespace Duo\Ui;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;

/**
 * What every form control needs to know about itself: its id, its error and what describes it.
 * Taken from the name="" or wire:model="" the developer already wrote.
 */
final readonly class Control
{
    private function __construct(
        public string $id,
        public ?string $name,
        public ?string $error,
        public ?string $describedBy,
        private bool $usesOldInput,
    ) {}

    public static function make(ComponentAttributeBag $attributes, ?string $error, ?string $hint, ViewErrorBag|MessageBag|null $errors): self
    {
        $model = $attributes->whereStartsWith('wire:model')->first();
        $name = $attributes->get('name');
        $key = self::key((string) ($name ?? $model));
        $error ??= $key === '' ? null : ($errors?->first($key) ?: null);
        $id = (string) $attributes->get('id', 'duo-'.($key === '' ? 'field' : str_replace(['.', '*'], '-', $key)));

        return new self(
            id: $id,
            name: is_string($name) ? $name : null,
            error: $error,
            describedBy: implode(' ', array_unique(array_filter([
                ...explode(' ', (string) $attributes->get('aria-describedby')),
                $hint === null ? '' : "{$id}-hint",
                $error === null ? '' : "{$id}-error",
            ]))) ?: null,
            usesOldInput: is_string($name) && $model === null,
        );
    }

    /** The attributes that go on the control as they are. The others are taken care of. */
    public function rest(ComponentAttributeBag $attributes): ComponentAttributeBag
    {
        return $attributes->except(['id', 'class', 'aria-invalid', 'aria-describedby']);
    }

    /** The value to show: what the user typed before a failed submit, or else the given one. */
    public function value(mixed $value): mixed
    {
        return $this->usesOldInput ? old(self::key((string) $this->name), $value) : $value;
    }

    /** Whether an option is among the chosen ones. Compares as text, because forms and databases disagree on types. */
    public static function has(mixed $value, string|int $option): bool
    {
        $text = fn (mixed $item): string => (string) ($item instanceof \BackedEnum ? $item->value : (is_bool($item) ? (int) $item : $item));

        return $value !== null && in_array((string) $option, array_map($text, is_iterable($value) ? [...$value] : [$value]), true);
    }

    /** address[city] in HTML is address.city in Laravel. */
    private static function key(string $name): string
    {
        return rtrim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    }
}
