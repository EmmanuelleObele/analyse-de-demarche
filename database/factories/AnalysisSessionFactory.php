<?php

namespace Database\Factories;

use App\Models\AnalysisSession;
use App\Models\Problem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnalysisSession>
 */
class AnalysisSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'experiment_participant_id' => null,
            'declared_confidence' => 3,
            'has_hypothesis' => false,
        ];
    }
}
