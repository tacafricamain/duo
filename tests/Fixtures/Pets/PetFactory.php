<?php

declare(strict_types=1);

namespace Duo\Tests\Fixtures\Pets;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pet> */
class PetFactory extends Factory
{
    protected $model = Pet::class;

    public function definition(): array
    {
        return ['name' => 'Rex', 'kind' => PetKind::Dog, 'chip_number' => uniqid(), 'weight' => 4.5, 'born_on' => '2020-01-02'];
    }
}
