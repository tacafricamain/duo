<?php

declare(strict_types=1);

namespace Duo\Schemas\Contracts;

use Duo\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Something that a component holds without being a component itself, such as a button in a field.
 *
 * Schemas know nothing about buttons and what they do. This is all they need to draw one, and to find it again
 * when it is pressed.
 */
interface Part
{
    public function attachTo(Component $component): void;

    public function getName(): string;

    /** What a screen may see of it, or null if this user may not see it. */
    public function toView(): ?Htmlable;
}
