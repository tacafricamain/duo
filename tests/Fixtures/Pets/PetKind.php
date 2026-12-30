<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

enum PetKind: string
{
    case Cat = 'cat';
    case Dog = 'dog';
}
