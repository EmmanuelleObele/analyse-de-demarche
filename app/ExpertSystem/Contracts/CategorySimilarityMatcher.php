<?php

namespace App\ExpertSystem\Contracts;

use App\ExpertSystem\WorkingMemory;
use Illuminate\Support\Collection;

interface CategorySimilarityMatcher
{
    /**
     * Compare working-memory signals with known categories.
     * The score is a weighted correspondence, not a statistical probability.
     *
     * @param  Collection<int, \App\Models\ProblemCategory>  $categories
     * @return array<int, array{category: \App\Models\ProblemCategory, score: int, evidence: array<int, string>}>
     */
    public function match(WorkingMemory $memory, Collection $categories): array;
}
