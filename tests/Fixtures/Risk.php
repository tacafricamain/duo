<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures;

enum Risk: int
{
    case Low = 1;
    case High = 2;

    public function label(): string
    {
        return strtolower($this->name).' risk';
    }
}
