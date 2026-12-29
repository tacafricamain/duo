<?php

declare(strict_types=1);

namespace Duo\Actions;

use Exception;

/** Thrown by halt(), cancel() and fail() of an action, and caught before anyone else sees it. */
final class Stop extends Exception
{
    public function __construct(string $message = '', public readonly bool $closes = false)
    {
        parent::__construct($message);
    }
}
