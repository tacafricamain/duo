<?php

declare(strict_types=1);

namespace Duo\Ui;

use Illuminate\View\ComponentAttributeBag;

final class Attributes
{
    /**
     * HTML attributes from PHP values. Blade escapes the attributes of a tag before it makes a bag of them, but not
     * those of a bag you make yourself, so that happens here. Null and false are left out.
     *
     * @param  array<array-key, mixed>  $attributes
     */
    public static function make(array $attributes): ComponentAttributeBag
    {
        return new ComponentAttributeBag(array_map(
            fn (mixed $value): mixed => is_bool($value) ? $value : e($value),
            array_filter($attributes, fn (mixed $value): bool => $value !== null && $value !== false),
        ));
    }
}
