<?php

namespace App\Http\Controllers;

use App\ExpertSystem\AnalyzeGuidedResponses;
use App\ExpertSystem\GuidedQuestionChoices;
use App\ExpertSystem\OperationsCatalog;
use App\ExpertSystem\WorkingMemory;
use App\Http\Requests\StoreGuidedAnalysisRequest;
use App\Models\AnalysisSession;
use App\Models\Answer;
use App\Models\ExperimentParticipant;
use App\Models\Problem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class QuestionnaireController extends Controller
{
    public function create(OperationsCatalog $operations, GuidedQuestionChoices $guidedChoices): View
    {
        $problem = Problem::query()->isDefault()->firstOrFail();
        $participantCode = session('experiment_participant_code');

        if (! is_string($participantCode)) {
            $participantCode = (string) Str::uuid();
            session(['experiment_participant_code' => $participantCode]);
        }

        $problems = Problem::query()->orderBy('id')->get();

        return view('analyse', [
            'problem' => $problem,
            'problems' => $problems,
            'problemChoices' => $problems->mapWithKeys(
                fn (Problem $availableProblem): array => [$availableProblem->slug => $guidedChoices->for($availableProblem)],
            )->all(),
            'choices' => $guidedChoices->for($problem),
            'participantCode' => $participantCode,
            'educationLevelGuidance' => $this->educationLevelGuidance(),
            'operations' => array_filter(
                $operations->all(),
                fn (string $key): bool => in_array($key, $guidedChoices->for($problem)['operations'], true),
                ARRAY_FILTER_USE_KEY,
            ),
            'answers' => [],
            'analysis' => null,
        ]);
    }

    public function store(StoreGuidedAnalysisRequest $request, AnalyzeGuidedResponses $analyzer): RedirectResponse
    {
        $answers = $request->validated();
        $problem = Problem::query()->findOrFail($answers['problem_id']);
        $participantCode = session('experiment_participant_code');

        if (! is_string($participantCode)) {
            abort(419, 'La session du questionnaire a expiré. Recharge la page avant de répondre.');
        }

        $participant = ExperimentParticipant::query()->updateOrCreate(
            ['code' => $participantCode],
            [
                'level' => $answers['education_level'],
                'consent_at' => now(),
            ],
        );
        $analysis = $analyzer->handle($problem, $answers, $participant);

        return redirect()
            ->route('analyse.show', $analysis['session']);
    }

    public function show(
        AnalysisSession $analysisSession,
        OperationsCatalog $operations,
        AnalyzeGuidedResponses $analyzer,
        GuidedQuestionChoices $guidedChoices,
    ): View {
        $analysisSession->load([
            'participant',
            'problem',
            'answers.guidedQuestion',
            'inferenceResults.problemCategory',
            'extractedFeatures',
        ]);
        $participantCode = session('experiment_participant_code');

        abort_unless(
            is_string($participantCode)
                && $analysisSession->participant !== null
                && hash_equals($analysisSession->participant->code, $participantCode),
            404,
        );

        $summary = $analysisSession->analysis_summary;

        if (! is_array($summary)) {
            abort(404);
        }

        $memory = new WorkingMemory;

        foreach ($analysisSession->extractedFeatures as $feature) {
            $memory->assert($feature->code, json_decode($feature->value, true, flags: JSON_THROW_ON_ERROR));
        }

        $summary['solution'] ??= $analyzer->solutionFor($analysisSession->problem);
        $summary['possible_errors'] ??= $analyzer->possibleErrors($analysisSession->problem, $memory);
        $summary['session'] = $analysisSession;
        $submittedAnswers = $analysisSession->answers
            ->filter(fn (Answer $answer): bool => $answer->guidedQuestion !== null)
            ->mapWithKeys(fn (Answer $answer): array => [$answer->guidedQuestion->code => $answer->payload])
            ->all();
        $choiceCatalog = $guidedChoices->for($analysisSession->problem);

        return view('analyse', [
            'problem' => $analysisSession->problem,
            'problems' => Problem::query()->orderBy('id')->get(),
            'operations' => $operations->all(),
            'answers' => [],
            'answerExplanations' => $this->answerExplanations($choiceCatalog, $submittedAnswers),
            'stepComparison' => $this->stepComparison($choiceCatalog, $submittedAnswers, $operations),
            'submittedAnswers' => $submittedAnswers,
            'analysis' => $summary,
            'participantCode' => $participantCode,
            'educationLevel' => $analysisSession->participant?->level,
            'educationLevelGuidance' => $this->educationLevelGuidance(),
        ]);
    }

    /**
     * @return array<string, array{label: string, guidance: string, challenge: string}>
     */
    private function educationLevelGuidance(): array
    {
        return [
            'debutant' => [
                'label' => 'Débutant',
                'guidance' => 'Repère d’abord les informations données, ce que le problème demande et le résultat à afficher. Tu peux prendre le temps de suivre chaque question.',
                'challenge' => 'Pour progresser, explique avec tes mots pourquoi chaque donnée et chaque étape sont utiles.',
            ],
            'intermediaire' => [
                'label' => 'Intermédiaire',
                'guidance' => 'Essaie d’organiser les opérations dans le bon ordre et de justifier le choix de chacune.',
                'challenge' => 'Pour progresser, vérifie si ta démarche fonctionne aussi avec un autre jeu de données.',
            ],
            'avance' => [
                'label' => 'Avancé',
                'guidance' => 'Examine les conditions, les répétitions et les cas limites avant de choisir ta démarche.',
                'challenge' => 'Pour progresser, teste les cas particuliers, notamment une valeur exactement égale au seuil.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $choiceCatalog
     * @param  array<string, mixed>  $submittedAnswers
     * @return array<int, array{question: string, answer: string, reference: string, matches: bool, explanation: string}>
     */
    private function answerExplanations(array $choiceCatalog, array $submittedAnswers): array
    {
        $fields = [
            'reformulation' => [
                'question' => '1. Reformulation',
                'answer' => $submittedAnswers['problem_statement']['text'] ?? null,
                'reason' => 'Une bonne reformulation reprend l’action principale demandée dans l’énoncé.',
            ],
            'data' => [
                'question' => '2. Données de départ',
                'answer' => $submittedAnswers['required_data']['text'] ?? null,
                'reason' => 'Les données doivent contenir les valeurs sur lesquelles le traitement va agir.',
            ],
            'data_structure' => [
                'question' => '3a. Nombre de données',
                'answer' => $submittedAnswers['data_profile']['structure'] ?? null,
                'reason' => 'La structure décrit combien de valeurs l’algorithme reçoit et si leur nombre peut varier.',
            ],
            'data_type' => [
                'question' => '3b. Type de données',
                'answer' => $submittedAnswers['data_profile']['type'] ?? null,
                'reason' => 'Le type doit correspondre à la nature des informations lues par l’algorithme.',
            ],
            'objective' => [
                'question' => '4. Résultat recherché',
                'answer' => $submittedAnswers['expected_result']['text'] ?? null,
                'reason' => 'L’objectif indique ce que le programme doit finalement produire.',
            ],
            'result_type' => [
                'question' => '5. Nature du résultat',
                'answer' => $submittedAnswers['result_profile']['result_type'] ?? null,
                'reason' => 'La nature du résultat précise si l’on attend un calcul, une valeur, une décision ou un comptage.',
            ],
        ];
        $explanations = [];

        foreach ($fields as $field => $details) {
            if (! is_string($details['answer'])) {
                continue;
            }

            $options = $choiceCatalog['fields'][$field] ?? [];
            $selectedOption = collect($options)->firstWhere('value', $details['answer']);
            $referenceOption = collect($options)->firstWhere('coherent', true);

            if ($selectedOption === null || $referenceOption === null) {
                continue;
            }

            $matches = $selectedOption['coherent'];
            $explanations[] = [
                'question' => $details['question'],
                'answer' => $selectedOption['label'],
                'reference' => $referenceOption['label'],
                'matches' => $matches,
                'explanation' => $matches
                    ? $details['reason']
                    : 'À comparer avec la consigne : la réponse de référence est « '.$referenceOption['label'].' ». '.$details['reason'],
            ];
        }

        $operationAnswers = [
            [
                'question' => '6. Démarche choisie',
                'options' => $choiceCatalog['plans'] ?? [],
                'answer' => $submittedAnswers['operations']['selected'] ?? null,
                'key' => 'operations',
                'reason' => 'Une démarche cohérente contient les opérations nécessaires pour atteindre le résultat demandé.',
            ],
            [
                'question' => '7. Ordre des étapes',
                'options' => $choiceCatalog['order_choices'] ?? [],
                'answer' => $submittedAnswers['operation_order']['order'] ?? null,
                'key' => 'order',
                'reason' => 'L’ordre doit permettre d’utiliser les données avant le traitement et de produire le résultat à la fin.',
            ],
        ];

        foreach ($operationAnswers as $details) {
            if (! is_array($details['answer'])) {
                continue;
            }

            $selectedOption = collect($details['options'])->first(
                static fn (array $option): bool => $option[$details['key']] === $details['answer'],
            );
            $referenceOption = collect($details['options'])->firstWhere('coherent', true);

            if ($selectedOption === null || $referenceOption === null) {
                continue;
            }

            $matches = $selectedOption['coherent'];
            $explanations[] = [
                'question' => $details['question'],
                'answer' => $selectedOption['label'],
                'reference' => $referenceOption['label'],
                'matches' => $matches,
                'explanation' => $matches
                    ? $details['reason']
                    : 'À comparer avec la démarche de référence : « '.$referenceOption['label'].' ». '.$details['reason'],
            ];
        }

        $selectedExampleData = $submittedAnswers['verification']['example_data'] ?? null;
        $selectedExampleResult = $submittedAnswers['verification']['example_result'] ?? null;
        $dataOption = collect($choiceCatalog['fields']['data'] ?? [])->firstWhere('value', $selectedExampleData);
        $expectedExampleResult = $dataOption['expected_result'] ?? null;

        if (is_string($selectedExampleResult) && is_string($expectedExampleResult)) {
            $matches = $selectedExampleResult === $expectedExampleResult;
            $explanations[] = [
                'question' => '8. Vérification sur un exemple',
                'answer' => $selectedExampleResult,
                'reference' => $expectedExampleResult,
                'matches' => $matches,
                'explanation' => $matches
                    ? 'Avec les données choisies, ton résultat correspond au calcul de référence.'
                    : 'Avec les données choisies, le résultat de référence est « '.$expectedExampleResult.' ». Reprends les étapes du calcul pour trouver l’écart.',
            ];
        }

        return $explanations;
    }

    /**
     * @param  array<string, mixed>  $choiceCatalog
     * @param  array<string, mixed>  $submittedAnswers
     * @return array{rows: array<int, array{position: int, expected: string, selected: string, status: string, explanation: string}>, matches: bool}
     */
    private function stepComparison(
        array $choiceCatalog,
        array $submittedAnswers,
        OperationsCatalog $operations,
    ): array {
        $referenceOrderChoice = collect($choiceCatalog['order_choices'])
            ->firstWhere('coherent', true);
        $referenceOrder = $referenceOrderChoice['order'] ?? [];
        $selectedOrder = $submittedAnswers['operation_order']['order'] ?? [];
        $rows = [];
        $rowCount = max(count($referenceOrder), count($selectedOrder));

        for ($index = 0; $index < $rowCount; $index++) {
            $expectedOperation = $referenceOrder[$index] ?? null;
            $selectedOperation = $selectedOrder[$index] ?? null;
            $expectedLabel = is_string($expectedOperation) ? $operations->label($expectedOperation) : 'Aucune étape attendue';
            $selectedLabel = is_string($selectedOperation) ? $operations->label($selectedOperation) : 'Aucune étape choisie';

            if ($expectedOperation === $selectedOperation && $expectedOperation !== null) {
                $status = 'À la bonne place';
                $explanation = 'Cette étape correspond à celle attendue à cette position.';
            } elseif ($expectedOperation === null) {
                $status = 'À examiner';
                $explanation = 'La démarche de référence est terminée ; vérifie si cette étape supplémentaire est nécessaire.';
            } elseif ($selectedOperation === null) {
                $status = 'Étape manquante';
                $explanation = 'Cette étape apparaît à la position '.($index + 1).' dans la démarche de référence.';
            } else {
                $referencePosition = array_search($selectedOperation, $referenceOrder, true);

                if ($referencePosition !== false) {
                    $status = 'À replacer';
                    $explanation = 'Dans la démarche de référence, cette étape vient à la position '.($referencePosition + 1).'.';
                } else {
                    $status = 'Étape différente';
                    $explanation = 'À cette position, la démarche de référence utilise « '.$expectedLabel.' ».';
                }
            }

            $rows[] = [
                'position' => $index + 1,
                'expected' => $expectedLabel,
                'selected' => $selectedLabel,
                'status' => $status,
                'explanation' => $explanation,
            ];
        }

        return [
            'rows' => $rows,
            'matches' => $referenceOrder === $selectedOrder,
        ];
    }
}
