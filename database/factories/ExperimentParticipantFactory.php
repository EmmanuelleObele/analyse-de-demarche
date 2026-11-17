<?php

namespace Database\Factories;

use App\Models\ExperimentParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExperimentParticipant>
 */
class ExperimentParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'P'.fake()->unique()->numerify('##'),
            'level' => fake()->randomElement(['debutant', 'intermediaire', 'avance']),
        ];
    }
}
