<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Workbench\App\Models\User;

class PersonWithFactory extends User
{
    /** @use HasFactory<Factory<PersonWithFactory>> */
    use HasFactory;

    protected $table = 'users';

    protected static function newFactory(): Factory
    {
        return new class extends Factory
        {
            protected $model = PersonWithFactory::class;

            public function definition(): array
            {
                return ['name' => 'Ada', 'email' => uniqid().'@example.com', 'password' => 'secret'];
            }
        };
    }
}
