<?php

namespace App\ExpertSystem;

use App\Models\Problem;

class GuidedQuestionChoices
{
    /**
     * @return array{
     *     fields: array<string, array<int, array{value: string, label: string, coherent: bool, expected_result: string|null}>>,
     *     operations: array<int, string>,
     *     coherent_operations: array<int, string>,
     *     plans: array<int, array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}>,
     *     order_choices: array<int, array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}>
     * }
     */
    public function for(Problem $problem): array
    {
        return match ($problem->slug) {
            'moyenne-trois-notes' => $this->choices(
                ['fixed_multiple', 'number', 'computed'],
                ['read', 'add', 'divide', 'display'],
                [
                    'Une moyenne se calcule en additionnant les trois notes puis en divisant par trois.',
                    'Il faut chercher la note la plus élevée parmi les trois.',
                    'Je ne sais pas encore reformuler le problème.',
                ],
                ['10, 12, 14', '10, 12', '10, 12, 14, 16'],
                [
                    'Calculer la moyenne des trois notes et afficher ce résultat.',
                    'Afficher seulement la somme des trois notes.',
                    'Afficher la note la plus élevée.',
                    'Je ne sais pas encore quel résultat afficher.',
                ],
                ['12', '10', '36', '11', '13', 'Je ne sais pas'],
                [
                    '10, 12, 14' => '12',
                    '10, 12' => '11',
                    '10, 12, 14, 16' => '13',
                ],
                [
                    $this->plan('average', 'Additionner les trois notes, garder leur somme, diviser par trois puis afficher la moyenne.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'add', 'store', 'divide', 'display'], true),
                    $this->plan('sum', 'Additionner les trois notes et afficher directement la somme.', ['read', 'add', 'display'], ['read', 'add', 'display'], false),
                    $this->plan('maximum', 'Comparer les trois notes et afficher la plus grande.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], false),
                    $this->plan('count', 'Parcourir les notes et compter celles qui dépassent dix.', ['read', 'repeat', 'condition', 'count', 'display'], ['read', 'repeat', 'condition', 'count', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
                [
                    $this->plan('average', 'Lire → additionner → garder la somme → diviser par 3 → afficher la moyenne.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'add', 'store', 'divide', 'display'], true),
                    $this->plan('sum', 'Lire → additionner → afficher la somme sans la diviser.', ['read', 'add', 'display'], ['read', 'add', 'display'], false),
                    $this->plan('maximum', 'Lire → comparer → garder la plus grande valeur → afficher.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], false),
                    $this->plan('count', 'Lire → parcourir → tester chaque note → compter → afficher.', ['read', 'repeat', 'condition', 'count', 'display'], ['read', 'repeat', 'condition', 'count', 'display'], false),
                    $this->plan('wrong-order', 'Lire → afficher → additionner → diviser par 3 → garder la somme.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'display', 'add', 'divide', 'store'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
            ),
            'plus-grande-de-trois-valeurs' => $this->choices(
                ['fixed_multiple', 'number', 'source_value'],
                ['read', 'compare', 'store', 'display'],
                [
                    'Lire trois nombres puis afficher le plus grand.',
                    'Calculer la moyenne des trois nombres.',
                    'Je ne sais pas encore reformuler le problème.',
                ],
                ['8, 14, 11', '8, 14', '8, 14, 11, 5'],
                [
                    'Afficher la plus grande des trois valeurs données.',
                    'Afficher la somme des trois valeurs.',
                    'Afficher le nombre de valeurs supérieures à dix.',
                    'Je ne sais pas encore quel résultat afficher.',
                ],
                ['14', '12', '8', 'Je ne sais pas'],
                ['8, 14, 11' => '14', '8, 14' => '14', '8, 14, 11, 5' => '14'],
                [
                    $this->plan('maximum', 'Lire les trois nombres, comparer et garder le plus grand, puis l’afficher.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], true),
                    $this->plan('average', 'Additionner les nombres, diviser la somme par trois et afficher la moyenne.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'add', 'store', 'divide', 'display'], false),
                    $this->plan('sum', 'Additionner les nombres et afficher leur somme.', ['read', 'add', 'display'], ['read', 'add', 'display'], false),
                    $this->plan('count', 'Parcourir les nombres et compter ceux qui dépassent dix.', ['read', 'repeat', 'condition', 'count', 'display'], ['read', 'repeat', 'condition', 'count', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
                [
                    $this->plan('maximum', 'Lire → garder le premier nombre → comparer les suivants et remplacer le maximum si besoin → afficher le maximum.', ['read', 'store', 'compare', 'display'], ['read', 'store', 'compare', 'display'], true),
                    $this->plan('average', 'Lire → additionner → garder la somme → diviser par 3 → afficher la moyenne.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'add', 'store', 'divide', 'display'], false),
                    $this->plan('sum', 'Lire → additionner → afficher la somme.', ['read', 'add', 'display'], ['read', 'add', 'display'], false),
                    $this->plan('count', 'Lire → parcourir → tester chaque nombre → compter ceux qui dépassent dix → afficher.', ['read', 'repeat', 'condition', 'count', 'display'], ['read', 'repeat', 'condition', 'count', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
            ),
            'deux-nombres-plus-grand' => $this->choices(
                ['fixed_multiple', 'number', 'conditional'],
                ['read', 'condition', 'display'],
                [
                    'Comparer deux nombres pour dire si le premier est plus grand.',
                    'Additionner les deux nombres et afficher leur somme.',
                    'Je ne sais pas encore reformuler le problème.',
                ],
                ['12, 7', '12', '12, 7, 9'],
                [
                    'Indiquer si le premier nombre est supérieur au second.',
                    'Afficher la somme des deux nombres.',
                    'Afficher lequel est le plus grand.',
                    'Je ne sais pas encore quel résultat afficher.',
                ],
                ['Oui', 'Non', 'Je ne sais pas'],
                ['12, 7' => 'Oui', '12' => 'Non', '12, 7, 9' => 'Oui'],
                [
                    $this->plan('compare', 'Lire les deux nombres, tester si le premier est supérieur au second, puis afficher oui ou non.', ['read', 'condition', 'display'], ['read', 'condition', 'display'], true),
                    $this->plan('sum', 'Lire les deux nombres, les additionner et afficher leur somme.', ['read', 'add', 'display'], ['read', 'add', 'display'], false),
                    $this->plan('maximum', 'Lire les deux nombres, garder le plus grand et l’afficher sans répondre oui ou non.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], false),
                    $this->plan('count', 'Parcourir les deux nombres et compter combien dépassent dix.', ['read', 'repeat', 'condition', 'count', 'display'], ['read', 'repeat', 'condition', 'count', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
                [
                    $this->plan('compare', 'Lire le premier et le second nombre → tester « premier supérieur au second ? » → afficher oui ou non.', ['read', 'condition', 'display'], ['read', 'condition', 'display'], true),
                    $this->plan('sum', 'Lire → additionner les deux nombres → afficher la somme.', ['read', 'add', 'display'], ['read', 'add', 'display'], false),
                    $this->plan('reverse', 'Lire → tester si le second est supérieur au premier → afficher oui ou non.', ['read', 'condition', 'display'], ['read', 'condition', 'display'], false),
                    $this->plan('maximum', 'Lire → comparer → garder le plus grand → afficher cette valeur.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
            ),
            'compter-notes-superieures' => $this->choices(
                ['variable', 'number', 'count'],
                ['read', 'repeat', 'condition', 'count', 'display'],
                [
                    'Parcourir une liste de notes et compter celles qui dépassent dix.',
                    'Calculer la moyenne de toutes les notes.',
                    'Je ne sais pas encore reformuler le problème.',
                ],
                ['4, 12, 15', '4, 12', '4, 12, 15, 9'],
                [
                    'Afficher combien de notes sont strictement supérieures à dix.',
                    'Afficher la note la plus élevée.',
                    'Afficher la moyenne des notes.',
                    'Je ne sais pas encore quel résultat afficher.',
                ],
                ['2', '0', '3', '1', 'Je ne sais pas'],
                ['4, 12, 15' => '2', '4, 12' => '1', '4, 12, 15, 9' => '2'],
                [
                    $this->plan('count', 'Parcourir chaque note, tester si elle est supérieure à dix, incrémenter le compteur, puis l’afficher.', ['read', 'store', 'repeat', 'condition', 'count', 'display'], ['read', 'store', 'repeat', 'condition', 'count', 'display'], true),
                    $this->plan('average', 'Additionner les notes, diviser la somme par trois et afficher la moyenne.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'add', 'store', 'divide', 'display'], false),
                    $this->plan('maximum', 'Comparer les notes, garder la plus grande et l’afficher.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], false),
                    $this->plan('count-all', 'Parcourir la liste et compter toutes les notes, sans vérifier leur valeur.', ['read', 'repeat', 'count', 'display'], ['read', 'repeat', 'count', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
                [
                    $this->plan('count', 'Lire la liste → mettre le compteur à zéro → parcourir chaque note → tester si elle dépasse 10 → incrémenter si oui → afficher le compteur.', ['read', 'store', 'repeat', 'condition', 'count', 'display'], ['read', 'store', 'repeat', 'condition', 'count', 'display'], true),
                    $this->plan('average', 'Lire → additionner → garder la somme → diviser par 3 → afficher la moyenne.', ['read', 'add', 'store', 'divide', 'display'], ['read', 'add', 'store', 'divide', 'display'], false),
                    $this->plan('maximum', 'Lire → comparer → garder la plus grande note → afficher le maximum.', ['read', 'compare', 'store', 'display'], ['read', 'compare', 'store', 'display'], false),
                    $this->plan('count-all', 'Lire → parcourir la liste → compter toutes les notes sans condition → afficher le total.', ['read', 'repeat', 'count', 'display'], ['read', 'repeat', 'count', 'display'], false),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
            ),
            default => $this->choices(
                ['unknown', 'unknown', 'unknown'],
                ['read', 'display'],
                [
                    'Lire les informations de départ et déterminer ce que demande le problème.',
                    'Je ne sais pas encore reformuler le problème.',
                ],
                ['Je ne sais pas'],
                [
                    'Afficher le résultat demandé par le problème.',
                    'Je ne sais pas encore quel résultat afficher.',
                ],
                ['Je ne sais pas'],
                null,
                [],
                [
                    $this->plan('generic', 'Lire les informations, effectuer le traitement nécessaire puis afficher le résultat.', ['read', 'display'], ['read', 'display'], true),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
                [
                    $this->plan('generic', 'Lire → effectuer le traitement nécessaire → afficher le résultat.', ['read', 'display'], ['read', 'display'], true),
                    $this->plan('unknown', 'Je ne sais pas encore.', ['unknown'], [], false),
                ],
            ),
        };
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $expectedProfiles
     * @param  array<int, string>  $coherentOperations
     * @param  array<int, string>  $reformulations
     * @param  array<int, string>  $dataChoices
     * @param  array<int, string>  $objectives
     * @param  array<int, string>  $exampleResults
     * @param  array<string, string>  $expectedExampleResults
     * @param  array<int, array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}>  $plans
     * @param  array<int, array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}>  $orderChoices
     * @return array{
     *     fields: array<string, array<int, array{value: string, label: string, coherent: bool, expected_result: string|null}>>,
     *     operations: array<int, string>,
     *     coherent_operations: array<int, string>,
     *     plans: array<int, array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}>,
     *     order_choices: array<int, array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}>
     * }
     */
    private function choices(
        array $expectedProfiles,
        array $coherentOperations,
        array $reformulations,
        array $dataChoices,
        array $objectives,
        array $exampleResults,
        array $expectedExampleResults,
        array $plans,
        array $orderChoices,
    ): array {
        $allOperations = array_keys((new OperationsCatalog)->all());
        $allOperations = array_values(array_diff($allOperations, ['other']));
        $distractorOperations = match (true) {
            in_array('divide', $coherentOperations, true) => ['compare', 'count', 'repeat', 'condition', 'store', 'subtract', 'multiply', 'search'],
            in_array('compare', $coherentOperations, true) => ['add', 'divide', 'count', 'repeat', 'condition', 'store', 'subtract', 'multiply', 'search'],
            in_array('condition', $coherentOperations, true) => ['add', 'divide', 'compare', 'count', 'repeat', 'store', 'subtract', 'multiply', 'search'],
            default => ['add', 'divide', 'compare', 'store', 'subtract', 'multiply', 'search'],
        };
        $relevantOperations = array_values(array_unique([
            ...$coherentOperations,
            ...$distractorOperations,
            'unknown',
        ]));
        $relevantOperations = array_values(array_intersect($relevantOperations, $allOperations));

        return [
            'fields' => [
                'reformulation' => $this->textChoices($reformulations, 0),
                'data' => $this->dataChoices($dataChoices, 'Valeurs : ', $expectedExampleResults),
                'data_structure' => $this->profileChoices(
                    ['single', 'fixed_multiple', 'variable', 'unknown'],
                    [
                        'single' => 'Une seule valeur',
                        'fixed_multiple' => 'Un nombre fixe de valeurs',
                        'variable' => 'Une liste de longueur variable',
                        'unknown' => 'Je ne sais pas',
                    ],
                    $expectedProfiles[0],
                ),
                'data_type' => $this->profileChoices(
                    ['number', 'text', 'unknown'],
                    ['number' => 'Des nombres', 'text' => 'Des mots ou des phrases', 'unknown' => 'Je ne sais pas'],
                    $expectedProfiles[1],
                ),
                'objective' => $this->textChoices($objectives, 0),
                'result_type' => $this->profileChoices(
                    ['computed', 'source_value', 'conditional', 'count', 'unknown'],
                    [
                        'computed' => 'Un nombre calculé',
                        'source_value' => 'Une des valeurs fournies',
                        'conditional' => 'Une réponse selon une condition',
                        'count' => 'Le nombre d’éléments qui respectent une règle',
                        'unknown' => 'Je ne sais pas',
                    ],
                    $expectedProfiles[2],
                ),
                'example_data' => $this->exampleDataChoices($dataChoices, $expectedExampleResults),
                'example_result' => $this->dataChoices($exampleResults),
            ],
            'operations' => $relevantOperations,
            'coherent_operations' => $coherentOperations,
            'plans' => $plans,
            'order_choices' => $orderChoices,
        ];
    }

    /**
     * @param  array<int, string>  $operations
     * @param  array<int, string>  $order
     * @return array{value: string, label: string, sequence: string, operations: array<int, string>, order: array<int, string>, coherent: bool}
     */
    private function plan(string $value, string $label, array $operations, array $order, bool $coherent): array
    {
        return [
            'value' => $value,
            'label' => $label,
            'sequence' => $label,
            'operations' => $operations,
            'order' => $order,
            'coherent' => $coherent,
        ];
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, array{value: string, label: string, coherent: bool, expected_result: string|null}>
     */
    private function textChoices(array $values, int $coherentIndex): array
    {
        $choices = [];

        foreach ($values as $index => $value) {
            $choices[] = [
                'value' => $value,
                'label' => $value,
                'coherent' => $index === $coherentIndex,
            ];
        }

        return $choices;
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, array{value: string, label: string, coherent: bool, expected_result: string|null}>
     */
    private function dataChoices(array $values, string $labelPrefix = '', array $expectedResults = []): array
    {
        return array_map(static function (string $value, int $index) use ($labelPrefix, $expectedResults): array {
            return [
                'value' => $value,
                'label' => $value === 'Je ne sais pas' ? $value : $labelPrefix.$value,
                'coherent' => $index === 0,
                'expected_result' => $expectedResults[$value] ?? null,
            ];
        }, $values, array_keys($values));
    }

    /**
     * @param  array<int, string>  $values
     * @param  array<string, string>  $expectedResults
     * @return array<int, array{value: string, label: string, coherent: bool, expected_result: string|null}>
     */
    private function exampleDataChoices(array $values, array $expectedResults): array
    {
        return array_map(static function (array $choice) use ($expectedResults): array {
            $choice['expected_result'] = $expectedResults[$choice['value']] ?? null;

            return $choice;
        }, $this->dataChoices($values, 'Valeurs : ', $expectedResults));
    }

    /**
     * @param  array<int, string>  $values
     * @param  array<string, string>  $labels
     * @return array<int, array{value: string, label: string, coherent: bool, expected_result: string|null}>
     */
    private function profileChoices(array $values, array $labels, string $expected): array
    {
        return array_map(static fn (string $value): array => [
            'value' => $value,
            'label' => $labels[$value],
            'coherent' => $value === $expected,
            'expected_result' => null,
        ], $values);
    }
}
