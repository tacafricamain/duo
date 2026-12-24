<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables;

use Illuminate\Support\Str;

final class Filter
{
    /** @param array<string, string> $options */
    private function __construct(
        public readonly string $name,
        public readonly array $options,
    ) {}

    /** @param array<string, string> $options */
    public static function make(string $name, array $options): self
    {
        return new self($name, $options);
    }

    public function label(): string
    {
        return Str::of($this->name)->headline()->lower()->ucfirst()->toString();
    }

    /** Only values the developer offered are accepted from the browser. */
    public function accepts(mixed $value): bool
    {
        return is_string($value) && array_key_exists($value, $this->options);
    }
}
