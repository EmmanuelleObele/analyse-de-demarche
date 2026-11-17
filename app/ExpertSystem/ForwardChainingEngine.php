<?php

namespace App\ExpertSystem;

use App\Models\InferenceRule;
use Illuminate\Support\Collection;

class ForwardChainingEngine
{
    /**
     * Apply every matching rule until no new conclusion appears.
     *
     * @param  Collection<int, InferenceRule>  $rules
     * @return array<int, string>
     */
    public function infer(WorkingMemory $memory, Collection $rules): array
    {
        $fired = [];
        $pending = $rules
            ->sortBy('priority')
            ->values();

        $progress = true;

        while ($progress) {
            $progress = false;

            foreach ($pending as $rule) {
                if (in_array($rule->code, $fired, true)) {
                    continue;
                }

                if (! $this->conditionsMatch($memory, $rule->conditions)) {
                    continue;
                }

                $this->applyConclusions($memory, $rule->conclusions);
                $fired[] = $rule->code;
                $progress = true;
            }
        }

        return $fired;
    }

    /**
     * @param  array<int, array{fact: string, equals: mixed}>  $conditions
     */
    private function conditionsMatch(WorkingMemory $memory, array $conditions): bool
    {
        foreach ($conditions as $condition) {
            if (! $memory->equals($condition['fact'], $condition['equals'])) {
                return false;
            }
        }

        return $conditions !== [];
    }

    /**
     * @param  array<int, array{fact: string, value: mixed}>  $conclusions
     */
    private function applyConclusions(WorkingMemory $memory, array $conclusions): void
    {
        foreach ($conclusions as $conclusion) {
            $memory->assert($conclusion['fact'], $conclusion['value']);
        }
    }
}
