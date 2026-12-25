<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use Closure;

/** How much room something takes in the columns around it. */
trait HasPlace
{
    /** @var int|string|array<string, int|string>|Closure|null */
    private int|string|array|Closure|null $span = null;

    /** @var int|array<string, int>|Closure|null */
    private int|array|Closure|null $start = null;

    private bool $grows = false;

    /** Takes all columns unless it is told otherwise. resources/css/containers.css has the same list. */
    protected bool $isWide = false;

    /**
     * How many columns wide: 2, 'full', or ['md' => 2, 'xl' => 'full'].
     *
     * @param  int|string|array<string, int|string>|Closure|null  $span
     */
    public function columnSpan(int|string|array|Closure|null $span): static
    {
        $this->span = $span;

        return $this;
    }

    public function columnSpanFull(): static
    {
        return $this->columnSpan('full');
    }

    /**
     * The column it begins in, to leave the ones before it empty.
     *
     * @param  int|array<string, int>|Closure|null  $column
     */
    public function columnStart(int|array|Closure|null $column): static
    {
        $this->start = $column;

        return $this;
    }

    /** Takes the room that others leave, in a Flex. */
    public function grow(bool $grow = true): static
    {
        $this->grows = $grow;

        return $this;
    }

    /** @return array{span: int|string|array<string, int|string>|null, start: int|array<string, int>|null, isWide: bool, grows: bool} */
    protected function getPlace(): array
    {
        return ['span' => $this->evaluate($this->span), 'start' => $this->evaluate($this->start), 'isWide' => $this->isWide, 'grows' => $this->grows];
    }
}
