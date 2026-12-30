<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Illuminate\Database\Eloquent\Model;

/** A colour as a small dot, with its code beside it. */
final class ColorColumn extends Column
{
    private bool $showsCode = true;

    /** Whether the code of the colour is beside it. Screen readers always hear it. */
    public function code(bool $shows = true): static
    {
        $this->showsCode = $shows;

        return $this;
    }

    protected function draw(mixed $state, Model $record): string
    {
        $color = self::toText($state);

        // Only colours, because this ends up in a style.
        if (preg_match('/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|hsl|oklch|oklab|lab|lch|hwb)a?\([\d.,%\/ a-z-]+\))$/i', $color) !== 1) {
            return e($color);
        }

        return '<span class="duo-cell-icon"><span class="duo-swatch" style="--duo-swatch: '.e($color).'"></span><span'.($this->showsCode ? ' class="duo-mono"' : ' class="duo-sr"').'>'.e($color).'</span></span>';
    }
}
