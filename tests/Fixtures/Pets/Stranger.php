<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User;

/** A user model as in a new Laravel app: nothing says who may enter a panel. */
class Stranger extends User
{
    /** @use HasFactory<PetFactory> */
    use HasFactory;

    protected static function newFactory(): PetFactory
    {
        return new PetFactory;
    }
}
