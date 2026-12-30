<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Toy> */
class ToyFactory extends Factory
{
    protected $model = Toy::class;

    public function definition(): array
    {
        return ['name' => 'Ball', 'pet_id' => Pet::factory()];
    }
}
