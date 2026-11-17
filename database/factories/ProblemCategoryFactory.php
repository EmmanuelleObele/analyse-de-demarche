<?php

namespace Database\Factories;

use App\Models\ProblemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemCategory>
 */
class ProblemCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => str($name)->slug()->toString(),
            'name' => $name,
            'description' => fake()->sentence(),
        ];
    }
}
