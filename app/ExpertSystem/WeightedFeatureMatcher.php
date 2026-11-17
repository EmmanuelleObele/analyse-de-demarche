<?php

namespace App\ExpertSystem;

use App\ExpertSystem\Contracts\CategorySimilarityMatcher;
use Illuminate\Support\Collection;

class WeightedFeatureMatcher implements CategorySimilarityMatcher
{
    /**
     * Score the percentage of weighted criteria that match the inferred category.
     * R01 combines result type and arithmetic operations as one independent signal.
     */
    public function match(WorkingMemory $memory, Collection $categories): array
    {
        $ranked = [];

        foreach ($categories as $category) {
            $criteria = $this->criteriaFor($category->slug, $memory);
            $matchedWeight = 0;
            $totalWeight = 0;
            $evidence = [];

            foreach ($criteria as $criterion) {
                $totalWeight += $criterion['weight'];

                if ($criterion['matches']) {
                    $matchedWeight += $criterion['weight'];
                    $evidence[] = $criterion['label'];
                }
            }

            if ($matchedWeight === 0 || $totalWeight === 0) {
                continue;
            }

            $ranked[] = [
                'category' => $category,
                'score' => (int) round(($matchedWeight / $totalWeight) * 100),
                'evidence' => $evidence,
            ];
        }

        usort($ranked, static fn (array $first, array $second): int => $second['score'] <=> $first['score']);

        return $ranked;
    }

    /**
     * @return array<int, array{label: string, weight: int, matches: bool}>
     */
    private function criteriaFor(string $slug, WorkingMemory $memory): array
    {
        $signal = $memory->equals('signal.'.$slug, true);

        return match ($slug) {
            'somme_moyenne' => [
                ['label' => 'Tu as indiqué que la réponse se trouve en faisant un calcul avec les nombres donnés.', 'weight' => 2, 'matches' => $signal],
                ['label' => 'Tu as indiqué que les choses à utiliser sont des nombres.', 'weight' => 1, 'matches' => $memory->equals('data_type', 'number')],
                ['label' => 'Tu as indiqué qu’il faut utiliser plusieurs nombres.', 'weight' => 1, 'matches' => $memory->equals('multiple_values', true)],
            ],
            'max_min' => [
                ['label' => 'Il faut trouver le plus grand ou le plus petit nombre.', 'weight' => 2, 'matches' => $signal],
                ['label' => 'Tu as indiqué que la réponse sera l’un des nombres donnés.', 'weight' => 2, 'matches' => $memory->equals('result_type', 'source_value')],
                ['label' => 'Tu as indiqué qu’il faut utiliser plusieurs nombres.', 'weight' => 1, 'matches' => $memory->equals('multiple_values', true)],
                ['label' => 'Tu as choisi de comparer les nombres.', 'weight' => 1, 'matches' => $memory->equals('has_compare', true)],
                ['label' => 'Tu as choisi de garder un nombre de côté pour la suite.', 'weight' => 1, 'matches' => $memory->equals('has_store', true)],
            ],
            'comparaison' => [
                ['label' => 'La réponse dépend de ce que l’on trouve en comparant les nombres.', 'weight' => 2, 'matches' => $signal],
                ['label' => 'Tu as indiqué que la réponse dépend d’un choix, comme oui ou non.', 'weight' => 2, 'matches' => $memory->equals('result_type', 'conditional')],
                ['label' => 'Tu as choisi de comparer des nombres.', 'weight' => 1, 'matches' => $memory->equals('has_compare', true)],
                ['label' => 'Tu as choisi de vérifier si quelque chose est vrai ou faux.', 'weight' => 1, 'matches' => $memory->equals('has_condition', true)],
                ['label' => 'Tu as indiqué qu’il y a un seul nombre ou un nombre précis de nombres à regarder.', 'weight' => 1, 'matches' => in_array($memory->value('data_structure'), ['single', 'fixed_multiple'], true)],
            ],
            'comptage' => [
                ['label' => 'Il faut compter des choses.', 'weight' => 2, 'matches' => $signal],
                ['label' => 'Tu as indiqué que la réponse doit dire combien il y en a.', 'weight' => 2, 'matches' => $memory->equals('result_type', 'count')],
                ['label' => 'Tu as indiqué qu’il peut y avoir plus ou moins de choses à compter.', 'weight' => 1, 'matches' => $memory->equals('data_structure', 'variable')],
                ['label' => 'Tu as choisi de compter.', 'weight' => 1, 'matches' => $memory->equals('has_count', true)],
                ['label' => 'Tu as choisi de refaire la même chose pour chaque nombre.', 'weight' => 1, 'matches' => $memory->equals('has_repeat', true)],
                ['label' => 'Tu as choisi de vérifier si quelque chose est vrai ou faux.', 'weight' => 1, 'matches' => $memory->equals('has_condition', true)],
            ],
            default => [
                ['label' => 'Signal de règle pour cette catégorie.', 'weight' => 1, 'matches' => $signal],
            ],
        };
    }
}
