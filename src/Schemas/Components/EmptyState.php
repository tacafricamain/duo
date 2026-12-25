<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;

/** For a place where there is nothing yet. */
final class EmptyState extends Layout
{
    protected string $view = 'duo::schemas.empty-state';

    private string|Closure|null $description = null;

    private string|Closure $picture = 'nothing';

    private function __construct(private readonly string|Closure $title) {}

    public static function make(string|Closure $title): static
    {
        return new self($title);
    }

    public function description(string|Closure|null $description): static
    {
        $this->description = $description;

        return $this;
    }

    /** @param  'nothing'|'search'|'done'|Closure  $picture */
    public function picture(string|Closure $picture): static
    {
        $this->picture = $picture;

        return $this;
    }

    protected function props(): array
    {
        return ['title' => $this->evaluate($this->title), 'description' => $this->evaluate($this->description), 'picture' => $this->evaluate($this->picture)];
    }
}
