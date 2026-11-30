<?php

namespace App\ExpertSystem;

use App\ExpertSystem\Contracts\CategorySimilarityMatcher;
use App\Models\AnalysisSession;
use App\Models\Answer;
use App\Models\ExperimentParticipant;
use App\Models\ExtractedFeature;
use App\Models\GuidedQuestion;
use App\Models\InferenceResult;
use App\Models\InferenceRule;
use App\Models\Problem;
use App\Models\ProblemCategory;
use Illuminate\Support\Facades\DB;
use Throwable;

class AnalyzeGuidedResponses
{
    public const MATCH_THRESHOLD = 40;

    public function __construct(
        private FeatureExtractor $extractor,
        private ForwardChainingEngine $engine,
        private CategorySimilarityMatcher $matcher,
        private FactEnrichmentService $enrichment,
        private OperationsCatalog $operations,
        private TopologicalSignatureService $topology,
    ) {}

    /**
     * @param  array<string, mixed>  $answers
     * @return array{
     *     session: AnalysisSession,
     *     has_hypothesis: bool,
     *     hypotheses: array<int, array{label: string, score: int, evidence: array<int, string>}>,
     *     confidence_label: string,
     *     ordered_operations: array<int, string>,
     *     listed_data_count: ?int,
     *     listed_data_values: array<int, string>|null,
     *     example_check: array{status: string, message: string},
     *     identified_elements: array<int, string>,
     *     missing_elements: array<int, string>,
     *     hints: array<int, string>,
     *     fired_rules: array<int, string>,
     *     enrichment: array{accepted: int, rejected: int, pending: int},
     *     enrichment_failed: bool,
     *     category_comparison: array{matches: bool, problem_category: string, inferred_category: string}|null,
     *     topological_analysis: array{
     *         version: int,
     *         status: string,
     *         method: string,
     *         point_count: int,
     *         betti_numbers: array{h0: int, h1: int}|null,
     *         diagrams: array{h0: array<int, array{birth: float, death: float}>, h1: array<int, array{birth: float, death: float}>},
     *         message: string|null,
     *         cohort_comparison: array{sample_size: int, median_distance: float|null}
     *     }
     * }
     */
    public function handle(Problem $problem, array $answers, ExperimentParticipant $participant): array
    {
        $memory = $this->extractor->extract($answers);
        $listedCount = $memory->value('listed_data_count');
        $listedValues = $memory->value('listed_data_values');
        $isAverageProblem = $problem->slug === 'moyenne-trois-notes';
        $memory->assert(
            'few_data_for_fixed_triple',
            $isAverageProblem && is_array($listedValues) && count($listedValues) < 3,
        );
        $memory->assert('no_numeric_data_for_fixed_triple', $isAverageProblem && $listedValues === null);
        $rules = InferenceRule::query()->where('is_active', true)->orderBy('priority')->orderBy('id')->get();
        $firedRules = $this->engine->infer($memory, $rules);
        $categories = ProblemCategory::query()->orderBy('name')->get();
        $ranked = $this->matcher->match($memory, $categories);
        $hasHypothesis = isset($ranked[0]) && $ranked[0]['score'] >= self::MATCH_THRESHOLD;
        $topHypotheses = array_slice($ranked, 0, 3);
        $problemCategory = $problem->category;
        $categoryComparison = $hasHypothesis && isset($ranked[0]) && $problemCategory !== null
            ? [
                'matches' => $ranked[0]['category']->id === $problemCategory->id,
                'problem_category' => $problemCategory->name,
                'inferred_category' => $ranked[0]['category']->name,
            ]
            : null;
        $topologicalSignature = $this->topology->analyze($answers['operation_order'] ?? []);
        $topologicalComparison = [
            'sample_size' => 0,
            'median_distance' => null,
        ];

        if ($topologicalSignature['status'] === 'computed') {
            $previousSignatures = AnalysisSession::query()
                ->where('problem_id', $problem->id)
                ->where('experiment_participant_id', '!=', $participant->id)
                ->whereNotNull('topological_signature')
                ->get(['topological_signature']);
            $distances = [];

            foreach ($previousSignatures as $previousSession) {
                $previousSignature = $previousSession->topological_signature;

                if (is_array($previousSignature)
                    && ($previousSignature['version'] ?? null) === $topologicalSignature['version']
                    && ($previousSignature['status'] ?? null) === 'computed') {
                    $distances[] = $this->topology->distance($topologicalSignature, $previousSignature);
                }
            }

            sort($distances, SORT_NUMERIC);
            $distanceCount = count($distances);
            $topologicalComparison = [
                'sample_size' => $distanceCount,
                'median_distance' => $distanceCount === 0
                    ? null
                    : ($distanceCount % 2 === 1
                        ? $distances[intdiv($distanceCount, 2)]
                        : ($distances[intdiv($distanceCount, 2) - 1] + $distances[intdiv($distanceCount, 2)]) / 2),
            ];
        }

        $topologicalAnalysis = [
            ...$topologicalSignature,
            'cohort_comparison' => $topologicalComparison,
        ];

        $session = DB::transaction(function () use ($problem, $answers, $participant, $memory, $topHypotheses, $hasHypothesis, $firedRules, $topologicalSignature) {
            $session = AnalysisSession::query()->create([
                'problem_id' => $problem->id,
                'experiment_participant_id' => $participant->id,
                'declared_confidence' => (int) $answers['confidence'],
                'has_hypothesis' => $hasHypothesis,
                'topological_signature' => $topologicalSignature['status'] === 'computed'
                    ? $topologicalSignature
                    : null,
            ]);

            $this->storeAnswers($session, $answers);
            $this->storeFeatures($session, $memory);
            $this->storeResults($session, $topHypotheses, $hasHypothesis, $firedRules);

            return $session->load(['inferenceResults.problemCategory', 'problem']);
        });

        $enrichmentFailed = false;

        try {
            $enrichment = $this->enrichment->process($session->load('inferenceResults.problemCategory'), $memory);
        } catch (Throwable $exception) {
            report($exception);
            $enrichment = ['accepted' => 0, 'rejected' => 0, 'pending' => 0];
            $enrichmentFailed = true;
        }

        $result = [
            'session' => $session,
            'has_hypothesis' => $hasHypothesis,
            'hypotheses' => array_map(static fn (array $item): array => [
                'label' => match ($item['category']->slug) {
                    'somme_moyenne' => 'Faire un calcul (par exemple une moyenne)',
                    'max_min' => 'Trouver le plus grand ou le plus petit nombre',
                    'comparaison' => 'Comparer des nombres',
                    'comptage' => 'Compter des choses',
                    default => $item['category']->name,
                },
                'score' => $item['score'],
                'evidence' => $item['evidence'],
            ], $topHypotheses),
            'confidence_label' => $this->confidenceLabel((int) $answers['confidence']),
            'ordered_operations' => array_map(
                fn (string $key): string => $this->operations->label($key),
                $answers['operation_order'] ?? [],
            ),
            'listed_data_count' => $memory->value('listed_data_count'),
            'listed_data_values' => $memory->value('listed_data_values'),
            'solution' => $this->solutionFor($problem),
            'possible_errors' => $this->possibleErrors($problem, $memory),
            'example_check' => $this->exampleMessage($memory->value('example_status')),
            'identified_elements' => $this->identifiedElements($memory),
            'missing_elements' => $this->missingElements($memory),
            'hints' => $this->hints($memory, $hasHypothesis),
            'fired_rules' => $firedRules,
            'enrichment' => $enrichment,
            'enrichment_failed' => $enrichmentFailed,
            'category_comparison' => $categoryComparison,
            'topological_analysis' => $topologicalAnalysis,
        ];

        $session->update(['analysis_summary' => collect($result)->except('session')->all()]);

        return $result;
    }

    /**
     * @return array{title: string, steps: array<int, string>}|null
     */
    public function solutionFor(Problem $problem): ?array
    {
        return match ($problem->slug) {
            'moyenne-trois-notes' => [
                'title' => 'Calculer la moyenne de trois notes',
                'steps' => [
                    'Demander la première note et la garder.',
                    'Demander la deuxième note et la garder.',
                    'Demander la troisième note et la garder.',
                    'Additionner les trois notes.',
                    'Diviser la somme par 3.',
                    'Afficher le résultat.',
                ],
            ],
            'plus-grande-de-trois-valeurs' => [
                'title' => 'Trouver la plus grande de trois valeurs',
                'steps' => [
                    'Demander les trois nombres.',
                    'Garder le premier nombre comme plus grand pour le moment.',
                    'Comparer le deuxième nombre avec celui gardé et garder le plus grand.',
                    'Comparer le troisième nombre avec celui gardé et garder le plus grand.',
                    'Afficher le nombre gardé.',
                ],
            ],
            'deux-nombres-plus-grand' => [
                'title' => 'Comparer deux nombres',
                'steps' => [
                    'Demander le premier nombre.',
                    'Demander le deuxième nombre.',
                    'Vérifier si le premier nombre est plus grand que le deuxième.',
                    'Afficher « oui » si c’est vrai, sinon afficher « non ».',
                ],
            ],
            'compter-notes-superieures' => [
                'title' => 'Compter les notes supérieures à 10',
                'steps' => [
                    'Mettre le compteur à 0.',
                    'Prendre chaque note de la liste, une par une.',
                    'Si la note est strictement supérieure à 10, ajouter 1 au compteur.',
                    'Quand toutes les notes ont été regardées, afficher le compteur.',
                ],
            ],
            'somme-de-deux-achats' => [
                'title' => 'Calculer le montant de deux achats',
                'steps' => [
                    'Lire le prix du premier article.',
                    'Lire le prix du deuxième article.',
                    'Additionner les deux prix.',
                    'Afficher le montant total.',
                ],
            ],
            'plus-petite-de-quatre-valeurs' => [
                'title' => 'Trouver la plus petite de quatre valeurs',
                'steps' => [
                    'Lire les quatre nombres.',
                    'Garder le premier nombre comme plus petit pour le moment.',
                    'Comparer les trois autres nombres avec celui gardé et le remplacer si un plus petit est trouvé.',
                    'Afficher le nombre gardé.',
                ],
            ],
            'note-de-reussite' => [
                'title' => 'Vérifier si une note atteint le seuil de réussite',
                'steps' => [
                    'Lire la note sur 20.',
                    'Vérifier si elle est supérieure ou égale à 10.',
                    'Afficher « oui » si le seuil est atteint, sinon afficher « non ».',
                ],
            ],
            'compter-notes-au-moins-dix' => [
                'title' => 'Compter les notes suffisantes',
                'steps' => [
                    'Mettre le compteur à 0.',
                    'Prendre chaque note de la liste, une par une.',
                    'Si la note est supérieure ou égale à 10, ajouter 1 au compteur.',
                    'Quand toutes les notes ont été regardées, afficher le compteur.',
                ],
            ],
            default => null,
        };
    }

    /**
     * @return array<int, array{title: string, explanation: string}>
     */
    public function possibleErrors(Problem $problem, WorkingMemory $memory): array
    {
        $issues = [];

        if ($problem->slug === 'moyenne-trois-notes') {
            if ($memory->equals('has_add', false)) {
                $issues[] = [
                    'title' => 'L’addition n’apparaît pas dans tes étapes.',
                    'explanation' => 'Pour calculer une moyenne, il faut d’abord réunir les notes dans une somme.',
                ];
            }

            if ($memory->equals('pedagogy.missing_division', true)
                || ($memory->equals('has_add', false) && $memory->equals('has_divide', false))) {
                $issues[] = [
                    'title' => 'La division n’apparaît pas dans tes étapes.',
                    'explanation' => 'Une addition seule donne la somme des notes. Pour obtenir la moyenne, il faut ensuite partager cette somme par 3.',
                ];
            }

            if ($memory->equals('pedagogy.incomplete_data', true)
                || $memory->equals('few_data_for_fixed_triple', true)) {
                $issues[] = [
                    'title' => 'Moins de trois notes ont été repérées.',
                    'explanation' => 'L’énoncé demande trois notes. Vérifie que tu as écrit chacune des trois dans les informations de départ.',
                ];
            } elseif ($memory->equals('no_numeric_data_for_fixed_triple', true)) {
                $issues[] = [
                    'title' => 'Aucun nombre n’a été repéré dans les informations de départ.',
                    'explanation' => 'Écrire « trois notes » indique combien il y en a, mais pas leurs valeurs. Tu peux les noter, par exemple, 10, 12 et 15.',
                ];
            }
        }

        if (in_array($problem->slug, ['plus-grande-de-trois-valeurs', 'plus-petite-de-quatre-valeurs'], true)) {
            if ($memory->equals('has_compare', false)) {
                $issues[] = [
                    'title' => 'La comparaison des nombres n’apparaît pas dans tes étapes.',
                    'explanation' => 'Pour trouver la valeur demandée, il faut comparer les nombres entre eux.',
                ];
            }

            if ($memory->equals('has_store', false)) {
                $issues[] = [
                    'title' => 'Tu n’as pas indiqué comment garder la meilleure valeur trouvée.',
                    'explanation' => 'Garder la valeur retenue pour le moment permet de la comparer avec les suivantes.',
                ];
            }
        }

        if (in_array($problem->slug, ['deux-nombres-plus-grand', 'note-de-reussite'], true)
            && $memory->equals('has_condition', false)) {
            $issues[] = [
                'title' => 'La vérification de la condition n’apparaît pas dans tes étapes.',
                'explanation' => $problem->slug === 'note-de-reussite'
                    ? 'La question demande de vérifier si la note atteint ou dépasse le seuil de 10.'
                    : 'La question demande de décider si le premier nombre est plus grand que le deuxième.',
            ];
        }

        if (in_array($problem->slug, ['compter-notes-superieures', 'compter-notes-au-moins-dix'], true)) {
            if ($memory->equals('has_repeat', false)) {
                $issues[] = [
                    'title' => 'Le fait de regarder chaque note n’apparaît pas dans tes étapes.',
                    'explanation' => 'Il faut examiner les notes une par une pour ne pas en oublier.',
                ];
            }

            if ($memory->equals('has_condition', false)) {
                $issues[] = [
                    'title' => 'La vérification du seuil de 10 n’apparaît pas dans tes étapes.',
                    'explanation' => $problem->slug === 'compter-notes-au-moins-dix'
                        ? 'Il faut décider pour chaque note si elle est égale ou supérieure à 10.'
                        : 'Il faut décider pour chaque note si elle est strictement supérieure à 10.',
                ];
            }

            if ($memory->equals('has_count', false)) {
                $issues[] = [
                    'title' => 'Le comptage des notes correspondantes n’apparaît pas dans tes étapes.',
                    'explanation' => 'Chaque note supérieure à 10 doit faire augmenter le compteur de 1.',
                ];
            }
        }

        if ($memory->equals('pedagogy.display_before_compute', true)) {
            $issues[] = [
                'title' => 'L’affichage apparaît avant le calcul.',
                'explanation' => 'Il faut d’abord effectuer les opérations nécessaires, puis afficher le résultat obtenu.',
            ];
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function storeAnswers(AnalysisSession $session, array $answers): void
    {
        $questions = GuidedQuestion::query()->orderBy('position')->get()->keyBy('code');

        $payloads = [
            'problem_statement' => ['text' => $answers['reformulation']],
            'required_data' => [
                'text' => $answers['data'],
            ],
            'data_profile' => [
                'structure' => $answers['data_structure'],
                'type' => $answers['data_type'],
                'type_other' => $answers['data_type_other'] ?? null,
            ],
            'expected_result' => ['text' => $answers['objective']],
            'result_profile' => [
                'result_type' => $answers['result_type'],
                'result_type_other' => $answers['result_type_other'] ?? null,
            ],
            'operations' => [
                'selected' => $answers['operations'],
                'other' => $answers['other_operation'] ?? null,
            ],
            'operation_order' => ['order' => $answers['operation_order'] ?? []],
            'verification' => [
                'example_data' => $answers['example_data'],
                'example_result' => $answers['example_result'],
                'confidence' => (int) $answers['confidence'],
            ],
        ];

        foreach ($payloads as $code => $payload) {
            Answer::query()->create([
                'analysis_session_id' => $session->id,
                'guided_question_id' => $questions[$code]->id,
                'payload' => $payload,
            ]);
        }
    }

    private function storeFeatures(AnalysisSession $session, WorkingMemory $memory): void
    {
        foreach ($memory->all() as $code => $value) {
            ExtractedFeature::query()->create([
                'analysis_session_id' => $session->id,
                'code' => $code,
                'value' => is_bool($value) || is_int($value) || is_string($value) || $value === null
                    ? json_encode($value)
                    : json_encode($value),
            ]);
        }
    }

    /**
     * @param  array<int, array{category: ProblemCategory, score: int, evidence: array<int, string>}>  $ranked
     * @param  array<int, string>  $firedRules
     */
    private function storeResults(AnalysisSession $session, array $ranked, bool $hasHypothesis, array $firedRules): void
    {
        foreach ($ranked as $index => $item) {
            InferenceResult::query()->create([
                'analysis_session_id' => $session->id,
                'problem_category_id' => $item['category']->id,
                'match_score' => $item['score'],
                'is_selected' => $hasHypothesis && $index === 0,
                'evidence' => $item['evidence'],
                'fired_rule_codes' => $firedRules,
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function identifiedElements(WorkingMemory $memory): array
    {
        $items = [];

        if (! $memory->equals('unknown_result', true)) {
            $items[] = 'Tu as choisi ce que tu veux trouver.';
        }

        if ($memory->equals('multiple_values', true)) {
            $items[] = 'Tu as indiqué plusieurs nombres à utiliser.';
        }

        if ($memory->equals('has_arithmetic', true) || $memory->equals('has_compare', true) || $memory->equals('has_count', true)) {
            $items[] = 'Tu as choisi au moins une chose à faire avec ces nombres.';
        }

        return $items;
    }

    /**
     * @return array<int, string>
     */
    private function missingElements(WorkingMemory $memory): array
    {
        $items = [];

        if ($memory->equals('pedagogy.display_before_compute', true)) {
            $items[] = 'Tu as mis « afficher le résultat » avant de faire le calcul.';
        }

        if ($memory->equals('unknown_operations', true) || $memory->equals('unknown_result', true)) {
            $items[] = 'Tu as répondu « Je ne sais pas » à certaines questions : je ne peux pas encore bien deviner ta méthode.';
        }

        return $items;
    }

    /**
     * @return array<int, string>
     */
    private function hints(WorkingMemory $memory, bool $hasHypothesis): array
    {
        $hints = [];

        if ($memory->equals('pedagogy.display_before_compute', true)) {
            $hints[] = 'Fais le calcul avant d’afficher la réponse.';
        }

        if (! $hasHypothesis) {
            $hints[] = 'Dis quels nombres tu vas utiliser, ce que tu veux trouver et ce que tu vas faire.';
        }

        if ($hints === []) {
            $hints[] = 'Vérifie que tes étapes t’aident bien à trouver la réponse demandée.';
        }

        return $hints;
    }

    /**
     * @return array{status: string, message: string}
     */
    private function exampleMessage(string $status): array
    {
        return match ($status) {
            'consistent' => [
                'status' => 'consistent',
                'message' => 'Dans ton exemple, la réponse est l’un des nombres donnés. Cela semble possible, mais ne prouve pas que ta méthode marche toujours.',
            ],
            'review' => [
                'status' => 'review',
                'message' => 'Dans ton exemple, la réponse n’est pas l’un des nombres donnés. Vérifie ton exemple : cela ne veut pas forcément dire que ta réponse est fausse.',
            ],
            'inconclusive' => [
                'status' => 'inconclusive',
                'message' => 'Je n’ai pas trouvé assez de nombres dans ton exemple pour le vérifier.',
            ],
            default => [
                'status' => 'not_applicable',
                'message' => 'Ce petit test sert seulement quand la réponse doit être l’un des nombres donnés.',
            ],
        };
    }

    private function confidenceLabel(int $confidence): string
    {
        return match ($confidence) {
            1 => 'Pas du tout sûr(e)',
            2 => 'Peu sûr(e)',
            3 => 'Moyennement sûr(e)',
            4 => 'Sûr(e)',
            5 => 'Très sûr(e)',
        };
    }
}
