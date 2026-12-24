<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class Column
{
    private ?string $label = null;

    private ?Closure $format = null;

    private ?Closure $visible = null;

    private ?Closure $tone = null;

    public bool $isSearchable = false;

    public bool $isSortable = false;

    public ?string $role = null;

    private function __construct(public readonly string $name) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function searchable(): self
    {
        $this->isSearchable = true;

        return $this;
    }

    public function sortable(): self
    {
        $this->isSortable = true;

        return $this;
    }

    /** Main line of the row when the table is shown as a list on a phone. */
    public function primary(): self
    {
        $this->role = 'primary';

        return $this;
    }

    /** Second line of the row on a phone. */
    public function secondary(): self
    {
        $this->role = 'secondary';

        return $this;
    }

    /** @param Closure(mixed, Model): string $tone returns success, warning, error or neutral */
    public function chip(Closure $tone): self
    {
        $this->tone = $tone;
        $this->role = 'chip';

        return $this;
    }

    /** @param Closure(mixed, Model): (string|null) $format */
    public function format(Closure $format): self
    {
        $this->format = $format;

        return $this;
    }

    /** @param Closure(): bool $visible decided once per request, not per row */
    public function visibleWhen(Closure $visible): self
    {
        $this->visible = $visible;

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible === null || ($this->visible)();
    }

    public function getLabel(): string
    {
        return $this->label ?? Str::of($this->name)->before('.')->headline()->lower()->ucfirst()->toString();
    }

    /** The relation to load for a name such as "doctor.name". */
    public function relation(): ?string
    {
        return str_contains($this->name, '.') ? Str::beforeLast($this->name, '.') : null;
    }

    /** The cell as escaped HTML. Built as a string: no Blade component per cell. */
    public function render(Model $record): string
    {
        $value = str_contains($this->name, '.')
            ? data_get($record, $this->name)
            : $record->getAttribute($this->name);

        $text = $this->format === null ? $value : ($this->format)($value, $record);
        $html = e(is_scalar($text) || $text === null ? (string) $text : json_encode($text, JSON_THROW_ON_ERROR));

        if ($this->tone === null || $html === '') {
            return $html;
        }

        return '<span class="duo-chip is-'.e(($this->tone)($value, $record)).'">'.$html.'</span>';
    }
}
