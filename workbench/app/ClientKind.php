<?php

declare(strict_types=1);

namespace Workbench\App;

enum ClientKind: string
{
    case Person = 'person';
    case Company = 'company';

    public function label(): string
    {
        return $this === self::Person ? 'A person' : 'A company';
    }

    public function description(): string
    {
        return $this === self::Person ? 'Comes in for themselves.' : 'Sends its staff, and pays for them.';
    }

    public function icon(): string
    {
        return $this === self::Person ? 'person' : 'groups';
    }

    public function tone(): string
    {
        return $this === self::Person ? 'primary' : 'success';
    }
}
