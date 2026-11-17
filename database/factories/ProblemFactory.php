<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Problem>
 */
class ProblemFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'problem_category_id' => ProblemCategory::factory(),
            'slug' => str($title)->slug()->toString(),
            'title' => $title,
            'statement' => fake()->paragraph(),
            'difficulty' => 'facile',
            'is_default' => false,
        ];
    }
}
