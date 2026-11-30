<?php

namespace Database\Seeders;

use App\Models\GuidedQuestion;
use App\Models\InferenceRule;
use App\Models\KnowledgeFact;
use App\Models\Problem;
use App\Models\ProblemCategory;
use Illuminate\Database\Seeder;

class KnowledgeBaseSeeder extends Seeder
{
    public function run(): void
    {
        $sommeMoyenne = ProblemCategory::query()->firstOrCreate(['slug' => 'somme_moyenne'], [
            'slug' => 'somme_moyenne',
            'name' => 'Calcul (somme ou moyenne)',
            'description' => 'Plusieurs valeurs numériques sont agrégées par une somme ou une moyenne.',
        ]);
        $maxMin = ProblemCategory::query()->firstOrCreate(['slug' => 'max_min'], [
            'slug' => 'max_min',
            'name' => 'Sélection d’une valeur (maximum ou minimum)',
            'description' => 'Le résultat est l’une des valeurs de départ, choisie par comparaison.',
        ]);
        $comparaison = ProblemCategory::query()->firstOrCreate(['slug' => 'comparaison'], [
            'slug' => 'comparaison',
            'name' => 'Comparaison ou décision conditionnelle',
            'description' => 'Le résultat dépend d’un test entre des valeurs.',
        ]);
        $comptage = ProblemCategory::query()->firstOrCreate(['slug' => 'comptage'], [
            'slug' => 'comptage',
            'name' => 'Comptage',
            'description' => 'On dénombre les éléments qui vérifient une condition.',
        ]);

        Problem::query()->firstOrCreate(['slug' => 'moyenne-trois-notes'], [
            'problem_category_id' => $sommeMoyenne->id,
            'slug' => 'moyenne-trois-notes',
            'title' => 'Moyenne de trois notes',
            'statement' => 'Écrire un algorithme qui demande trois notes, calcule leur moyenne et affiche le résultat.',
            'difficulty' => 'facile',
            'is_default' => true,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'plus-grande-de-trois-valeurs'], [
            'problem_category_id' => $maxMin->id,
            'slug' => 'plus-grande-de-trois-valeurs',
            'title' => 'Plus grande de trois valeurs',
            'statement' => 'Écrire un algorithme qui lit trois nombres et affiche le plus grand.',
            'difficulty' => 'moyen',
            'is_default' => false,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'deux-nombres-plus-grand'], [
            'problem_category_id' => $comparaison->id,
            'slug' => 'deux-nombres-plus-grand',
            'title' => 'Comparer deux nombres',
            'statement' => 'Écrire un algorithme qui lit deux nombres et indique si le premier est plus grand que le second.',
            'difficulty' => 'facile',
            'is_default' => false,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'compter-notes-superieures'], [
            'problem_category_id' => $comptage->id,
            'slug' => 'compter-notes-superieures',
            'title' => 'Compter les notes au-dessus d’un seuil',
            'statement' => 'Écrire un algorithme qui lit une suite de notes et compte combien sont strictement supérieures à 10.',
            'difficulty' => 'difficile',
            'is_default' => false,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'somme-de-deux-achats'], [
            'problem_category_id' => $sommeMoyenne->id,
            'slug' => 'somme-de-deux-achats',
            'title' => 'Calculer le prix de deux achats',
            'statement' => 'Écrire un algorithme qui lit le prix de deux articles, calcule le montant total et l’affiche.',
            'difficulty' => 'facile',
            'is_default' => false,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'plus-petite-de-quatre-valeurs'], [
            'problem_category_id' => $maxMin->id,
            'slug' => 'plus-petite-de-quatre-valeurs',
            'title' => 'Trouver la plus petite de quatre valeurs',
            'statement' => 'Écrire un algorithme qui lit quatre nombres et affiche le plus petit.',
            'difficulty' => 'moyen',
            'is_default' => false,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'note-de-reussite'], [
            'problem_category_id' => $comparaison->id,
            'slug' => 'note-de-reussite',
            'title' => 'Vérifier si une note est suffisante',
            'statement' => 'Écrire un algorithme qui lit une note sur 20 et indique si elle atteint au moins 10.',
            'difficulty' => 'moyen',
            'is_default' => false,
        ]);
        Problem::query()->firstOrCreate(['slug' => 'compter-notes-au-moins-dix'], [
            'problem_category_id' => $comptage->id,
            'slug' => 'compter-notes-au-moins-dix',
            'title' => 'Compter les notes suffisantes',
            'statement' => 'Écrire un algorithme qui parcourt une liste de notes et compte celles qui sont égales ou supérieures à 10.',
            'difficulty' => 'difficile',
            'is_default' => false,
        ]);

        foreach ([
            'moyenne-trois-notes' => 'facile',
            'plus-grande-de-trois-valeurs' => 'moyen',
            'deux-nombres-plus-grand' => 'facile',
            'compter-notes-superieures' => 'difficile',
            'somme-de-deux-achats' => 'facile',
            'plus-petite-de-quatre-valeurs' => 'moyen',
            'note-de-reussite' => 'moyen',
            'compter-notes-au-moins-dix' => 'difficile',
        ] as $problemSlug => $difficulty) {
            Problem::query()
                ->where('slug', $problemSlug)
                ->update(['difficulty' => $difficulty]);
        }

        $questions = [
            [1, 'problem_statement', 'Quel est le problème à résoudre ?', 'Vérifier que l’étudiant reformule l’énoncé.', 'text'],
            [2, 'required_data', 'Quelles données sont nécessaires ?', 'Identifier les informations d’entrée.', 'text'],
            [3, 'data_profile', 'Quelle est la structure et le type des données ?', 'Caractériser les entrées.', 'choice'],
            [4, 'expected_result', 'Quel résultat doit-on obtenir ?', 'Clarifier l’objectif avant les traitements.', 'text'],
            [5, 'result_profile', 'Quelle est la nature du résultat ?', 'Caractériser la sortie attendue.', 'choice'],
            [6, 'operations', 'Quelles opérations faut-il effectuer ?', 'Recueillir les traitements envisagés.', 'choice'],
            [7, 'operation_order', 'Dans quel ordre faut-il effectuer les opérations ?', 'Observer l’organisation des étapes.', 'order'],
            [8, 'verification', 'Comment vérifier le résultat et quel est le degré de confiance ?', 'Évaluer la capacité à contrôler la solution.', 'mixed'],
        ];

        foreach ($questions as [$position, $code, $prompt, $objective, $answerType]) {
            GuidedQuestion::query()->firstOrCreate(['code' => $code], [
                'position' => $position,
                'code' => $code,
                'prompt' => $prompt,
                'objective' => $objective,
                'answer_type' => $answerType,
            ]);
        }

        $this->fact($sommeMoyenne, 'typical.data_type', 'number', 'Les données d’une moyenne sont numériques.');
        $this->fact($sommeMoyenne, 'typical.result_type', 'computed', 'Le résultat est calculé, ce n’est pas une des notes brutes.');
        $this->fact($maxMin, 'typical.result_type', 'source_value', 'Le maximum ou le minimum est l’une des valeurs lues.');
        $this->fact($comparaison, 'typical.result_type', 'conditional', 'Le résultat est une décision selon une condition.');
        $this->fact($comptage, 'typical.result_type', 'count', 'Le résultat est un effectif.');

        $this->rule(
            'R01',
            'Signal calcul agrégé',
            'category',
            10,
            [
                ['fact' => 'result_type', 'equals' => 'computed'],
                ['fact' => 'has_arithmetic', 'equals' => true],
            ],
            [['fact' => 'signal.somme_moyenne', 'value' => true]],
            'Un résultat calculé avec une opération arithmétique évoque une somme ou une moyenne.',
        );
        $this->rule(
            'R02',
            'Signal maximum ou minimum',
            'category',
            10,
            [
                ['fact' => 'result_type', 'equals' => 'source_value'],
                ['fact' => 'has_compare', 'equals' => true],
            ],
            [['fact' => 'signal.max_min', 'value' => true]],
            'Si le résultat est une valeur de départ obtenue par comparaison, on vise souvent un extrême.',
        );
        $this->rule(
            'R03',
            'Signal comparaison conditionnelle',
            'category',
            10,
            [
                ['fact' => 'result_type', 'equals' => 'conditional'],
                ['fact' => 'has_condition', 'equals' => true],
            ],
            [['fact' => 'signal.comparaison', 'value' => true]],
            'Un résultat conditionnel avec un test décrit une décision, pas un calcul agrégé.',
        );
        $this->rule(
            'R04',
            'Signal comptage',
            'category',
            10,
            [
                ['fact' => 'result_type', 'equals' => 'count'],
                ['fact' => 'has_count', 'equals' => true],
            ],
            [['fact' => 'signal.comptage', 'value' => true]],
            'Un effectif obtenu en comptant pointe vers un problème de dénombrement.',
        );
        $this->rule(
            'R05',
            'Division manquante pour une moyenne',
            'pedagogy',
            20,
            [
                ['fact' => 'result_type', 'equals' => 'computed'],
                ['fact' => 'has_add', 'equals' => true],
                ['fact' => 'has_divide', 'equals' => false],
            ],
            [['fact' => 'pedagogy.missing_division', 'value' => true]],
            'Additionner sans diviser produit une somme, pas une moyenne.',
        );
        $this->rule(
            'R06',
            'Données incomplètes pour trois notes',
            'pedagogy',
            20,
            [
                ['fact' => 'few_data_for_fixed_triple', 'equals' => true],
            ],
            [['fact' => 'pedagogy.incomplete_data', 'value' => true]],
            'L’énoncé de démonstration demande trois notes ; en lister moins est une analyse incomplète.',
        );
        $this->rule(
            'R07',
            'Affichage avant traitement',
            'pedagogy',
            20,
            [
                ['fact' => 'display_before_compute', 'equals' => true],
            ],
            [['fact' => 'pedagogy.display_before_compute', 'value' => true]],
            'Afficher avant de calculer révèle un ordre d’étapes incohérent.',
        );
    }

    private function fact(ProblemCategory $category, string $code, string $value, string $justification): void
    {
        $fingerprint = hash('sha256', $category->id.'|'.$code.'|'.mb_strtolower($value));

        KnowledgeFact::query()->firstOrCreate(['fingerprint' => $fingerprint], [
            'code' => $code,
            'value' => $value,
            'problem_category_id' => $category->id,
            'origin' => 'designer',
            'status' => 'active',
            'fingerprint' => $fingerprint,
            'justification' => $justification,
        ]);
    }

    /**
     * @param  array<int, array{fact: string, equals: mixed}>  $conditions
     * @param  array<int, array{fact: string, value: mixed}>  $conclusions
     */
    private function rule(
        string $code,
        string $name,
        string $domain,
        int $priority,
        array $conditions,
        array $conclusions,
        string $justification,
    ): void {
        InferenceRule::query()->firstOrCreate(['code' => $code], [
            'name' => $name,
            'domain' => $domain,
            'priority' => $priority,
            'conditions' => $conditions,
            'conclusions' => $conclusions,
            'pedagogical_justification' => $justification,
            'is_active' => true,
        ]);
    }
}
