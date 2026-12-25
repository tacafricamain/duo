<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;

final class Image extends Component
{
    protected string $view = 'duo::schemas.image';

    private int|Closure|null $width = null;

    private int|Closure|null $height = null;

    private function __construct(private readonly string|Closure $url, private readonly string|Closure $alt) {}

    /** @param  string|Closure  $alt  What is on it. Empty for a picture that is only decoration */
    public static function make(string|Closure $url, string|Closure $alt): static
    {
        return new self($url, $alt);
    }

    /** In pixels, so that the page doesn't jump when the picture arrives. It is never wider than there is room. */
    public function size(int|Closure $width, int|Closure $height): static
    {
        $this->width = $width;
        $this->height = $height;

        return $this;
    }

    protected function props(): array
    {
        return ['url' => $this->evaluate($this->url), 'alt' => $this->evaluate($this->alt), 'width' => $this->evaluate($this->width), 'height' => $this->evaluate($this->height)];
    }
}
