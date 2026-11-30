<?php

namespace Tests\Feature;

use App\ExpertSystem\FactEnrichmentService;
use App\ExpertSystem\GuidedQuestionChoices;
use App\Models\AnalysisSession;
use App\Models\Answer;
use App\Models\CandidateFact;
use App\Models\GuidedQuestion;
use App\Models\InferenceRule;
use App\Models\KnowledgeFact;
use App\Models\Problem;
use App\Models\ProblemCategory;
use App\Models\User;
use Database\Seeders\KnowledgeBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuestionnaireTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KnowledgeBaseSeeder::class);
    }

    public function test_questionnaire_page_displays_eight_guided_questions(): void
    {
        $this->get(route('analyse.create'))
            ->assertOk()
            ->assertSee('Quel est le but de l’exercice ?')
            ->assertSee('Choisis la phrase qui dit le mieux ce qu’on te demande de faire.')
            ->assertSee('Choisis un exemple de valeurs pour essayer de résoudre le problème.')
            ->assertSee('S’agit-il de nombres ou de mots ?')
            ->assertSee('Par exemple : un nombre calculé, une valeur de départ, une réponse oui ou non, ou un nombre d’éléments.')
            ->assertSee('Aucune réponse écrite n’est demandée')
            ->assertSee('id="reformulation" name="reformulation" required', false)
            ->assertDontSee('<textarea', false)
            ->assertSee('name="operation_choice"', false)
            ->assertSee('name="operation_order_choice"', false)
            ->assertDontSee('name="operations[]"', false)
            ->assertSee('id="example_data" name="example_data" type="hidden"', false)
            ->assertSee('Dans quel ordre faut-il faire ces actions ?')
            ->assertSee('Avec l’exemple choisi à la question 2, quelle réponse obtiens-tu ?')
            ->assertSee('À quel point es-tu sûr ou sûre de ta réponse ?')
            ->assertSee('Ton code de participation')
            ->assertSee('J’ai compris les informations ci-dessus et j’accepte de participer à cette expérimentation.')
            ->assertSee('Moyenne de trois notes');
    }

    public function test_questionnaire_page_displays_the_difficulty_of_each_problem(): void
    {
        $this->get(route('analyse.create'))
            ->assertOk()
            ->assertSee('id="difficulte-probleme-selectionne">Facile</strong>', false)
            ->assertSee('id="badge-difficulte-probleme" class="badge difficulte-badge difficulte-facile"', false)
            ->assertDontSee('Difficulté du problème choisi')
            ->assertSee('Moyenne de trois notes — Facile')
            ->assertSee('Plus grande de trois valeurs — Moyen')
            ->assertSee('Comparer deux nombres — Facile')
            ->assertSee('Compter les notes au-dessus d’un seuil — Difficile')
            ->assertSee('Calculer le prix de deux achats — Facile')
            ->assertSee('Trouver la plus petite de quatre valeurs — Moyen')
            ->assertSee('Vérifier si une note est suffisante — Moyen')
            ->assertSee('Compter les notes suffisantes — Difficile')
            ->assertSee('data-difficulty="Moyen"', false)
            ->assertSee('data-difficulty="Difficile"', false);
    }

    public function test_questionnaire_page_recommends_problems_for_each_experience_level(): void
    {
        $this->get(route('analyse.create'))
            ->assertOk()
            ->assertSee('Ton expérience en algorithmique')
            ->assertSee('Les niveaux décrivent la difficulté en algorithmique, pas ta classe.')
            ->assertSee('data-learning-level="debutant"', false)
            ->assertSee('data-learning-level="intermediaire"', false)
            ->assertSee('data-learning-level="avance"', false)
            ->assertSee('id="choisir-probleme-recommande"', false)
            ->assertSee('Repère d’abord les informations données')
            ->assertSee('Examine les conditions, les répétitions et les cas limites');
    }

    public function test_questionnaire_page_displays_the_progressive_predicate_graph_modal(): void
    {
        $this->get(route('analyse.create'))
            ->assertOk()
            ->assertSee('id="ouvrir-graphe"', false)
            ->assertSee('<dialog id="modale-graphe"', false)
            ->assertSee('Schéma de tes réponses')
            ->assertSee('En informatique, un prédicat est une information que le système vérifie')
            ->assertSee('Les flèches indiquent seulement l’ordre des questions')
            ->assertSee('id="canvas-graphe"', false)
            ->assertSee('data-graphe-question="8"', false)
            ->assertSee('description-graphe', false);
    }

    public function test_problem_specific_choices_are_rendered_and_other_problem_choices_are_rejected(): void
    {
        $this->get(route('analyse.create'))
            ->assertOk()
            ->assertSee('Une moyenne se calcule en additionnant les trois notes puis en divisant par trois.')
            ->assertSee('data-choice-catalog=', false)
            ->assertSee('data-coherent="true"', false)
            ->assertSee('data-expected-result="12"', false);

        $largestProblemId = Problem::query()->where('slug', 'plus-grande-de-trois-valeurs')->value('id');
        $this->from(route('analyse.create'))
            ->post(route('analyse.store'), $this->validAnswers([
                'problem_id' => $largestProblemId,
                'data' => '4, 12, 15',
            ]))
            ->assertRedirect(route('analyse.create'))
            ->assertSessionHasErrors('data');

        $this->assertDatabaseCount('analysis_sessions', 0);
    }

    public function test_each_problem_has_exactly_one_coherent_choice_for_every_question(): void
    {
        $catalog = app(GuidedQuestionChoices::class);

        foreach (Problem::query()->get() as $problem) {
            $choices = $catalog->for($problem);

            foreach ($choices['fields'] as $field => $options) {
                $this->assertSame(
                    1,
                    count(array_filter($options, static fn (array $option): bool => $option['coherent'])),
                    "Expected one correct answer for {$problem->slug}:{$field}",
                );
            }

            foreach (['plans', 'order_choices'] as $field) {
                $this->assertSame(
                    1,
                    count(array_filter($choices[$field], static fn (array $option): bool => $option['coherent'])),
                    "Expected one correct answer for {$problem->slug}:{$field}",
                );
            }

            $resultValues = array_column($choices['fields']['example_result'], 'value');

            foreach ($choices['fields']['data'] as $dataChoice) {
                $this->assertSame(
                    1,
                    count(array_filter(
                        $resultValues,
                        static fn (string $result): bool => $result === $dataChoice['expected_result'],
                    )),
                    "Expected a verification result for {$problem->slug}:{$dataChoice['value']}",
                );
            }
        }
    }

    public function test_problem_specific_distractor_choices_are_accepted_for_feedback(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'reformulation' => 'Il faut chercher la note la plus élevée parmi les trois.',
            'data' => '10, 12',
            'data_structure' => 'single',
            'data_type' => 'text',
            'objective' => 'Afficher seulement la somme des trois notes.',
            'result_type' => 'source_value',
            'operation_choice' => 'sum',
            'operation_order_choice' => 'sum',
            'example_result' => '11',
        ]));

        $response->assertRedirect();
        $this->assertDatabaseCount('analysis_sessions', 1);
    }

    public function test_selected_demarche_and_order_choices_are_saved_as_analysis_operations(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'operation_choice' => 'average',
            'operation_order_choice' => 'average',
            'example_data' => '10, 12',
        ]));
        $session = AnalysisSession::query()->firstOrFail();
        $questions = GuidedQuestion::query()->get()->keyBy('code');

        $this->assertSame(
            ['read', 'add', 'store', 'divide', 'display'],
            Answer::query()->where('analysis_session_id', $session->id)
                ->where('guided_question_id', $questions['operations']->id)
                ->firstOrFail()->payload['selected'],
        );
        $this->assertSame(
            ['read', 'add', 'store', 'divide', 'display'],
            Answer::query()->where('analysis_session_id', $session->id)
                ->where('guided_question_id', $questions['operation_order']->id)
                ->firstOrFail()->payload['order'],
        );
        $this->assertSame(
            '10, 12, 14',
            Answer::query()->where('analysis_session_id', $session->id)
                ->where('guided_question_id', $questions['verification']->id)
                ->firstOrFail()->payload['example_data'],
        );
        $response->assertRedirect();
    }

    public function test_unlisted_demarche_choice_is_rejected(): void
    {
        $this->get(route('analyse.create'));

        $this->from(route('analyse.create'))
            ->post(route('analyse.store'), $this->validAnswers([
                'operation_choice' => 'not-a-problem-choice',
                'operation_order_choice' => 'average',
            ]))
            ->assertRedirect(route('analyse.create'))
            ->assertSessionHasErrors('operation_choice');

        $this->assertDatabaseCount('analysis_sessions', 0);
    }

    public function test_knowledge_base_seeder_fills_missing_problem_difficulties(): void
    {
        Problem::query()
            ->where('slug', 'moyenne-trois-notes')
            ->update(['difficulty' => '']);

        $this->seed(KnowledgeBaseSeeder::class);

        $this->assertDatabaseHas('problems', [
            'slug' => 'moyenne-trois-notes',
            'difficulty' => 'facile',
        ]);
    }

    public function test_knowledge_base_seeder_can_be_repeated_without_duplicating_records(): void
    {
        $originalCounts = [
            'problem_categories' => ProblemCategory::query()->count(),
            'problems' => Problem::query()->count(),
            'guided_questions' => GuidedQuestion::query()->count(),
            'knowledge_facts' => KnowledgeFact::query()->count(),
            'inference_rules' => InferenceRule::query()->count(),
        ];

        $this->seed(KnowledgeBaseSeeder::class);

        $this->assertSame($originalCounts, [
            'problem_categories' => ProblemCategory::query()->count(),
            'problems' => Problem::query()->count(),
            'guided_questions' => GuidedQuestion::query()->count(),
            'knowledge_facts' => KnowledgeFact::query()->count(),
            'inference_rules' => InferenceRule::query()->count(),
        ]);
    }

    public function test_consent_is_required_before_answers_are_stored(): void
    {
        $this->get(route('analyse.create'));

        $this->from(route('analyse.create'))
            ->post(route('analyse.store'), $this->validAnswers(['consent' => '']))
            ->assertRedirect(route('analyse.create'))
            ->assertSessionHasErrors('consent');

        $this->assertDatabaseCount('analysis_sessions', 0);
        $this->assertDatabaseCount('experiment_participants', 0);
    }

    public function test_the_same_questionnaire_can_analyze_a_selected_problem(): void
    {
        $this->get(route('analyse.create'));
        $problem = Problem::query()->where('slug', 'plus-grande-de-trois-valeurs')->firstOrFail();
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'problem_id' => $problem->id,
            'data' => '8, 14, 11',
            'result_type' => 'source_value',
            'operations' => ['read', 'compare', 'store', 'display'],
            'operation_order' => ['read', 'compare', 'store', 'display'],
            'example_data' => '8, 14, 11',
            'example_result' => '14',
        ]));

        $session = AnalysisSession::query()->firstOrFail();
        $this->assertSame($problem->id, $session->problem_id);
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee($problem->title)
            ->assertSee($problem->statement);
    }

    public function test_analysis_result_uses_a_private_uuid_route_key_and_requires_the_same_visitor(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers());
        $analysisSession = AnalysisSession::query()->firstOrFail();
        $resultPath = parse_url((string) $response->headers->get('Location'), PHP_URL_PATH);

        $response->assertRedirect();
        $this->assertSame('/analyse/'.$analysisSession->uuid, $resultPath);
        $this->assertNotSame((string) $analysisSession->id, $analysisSession->uuid);

        $this->get(route('analyse.show', $analysisSession))->assertOk();
        $this->withSession(['experiment_participant_code' => 'another-visitor'])
            ->get(route('analyse.show', $analysisSession))
            ->assertNotFound();
        $this->withSession(['experiment_participant_code' => 'another-visitor'])
            ->get('/analyse/'.$analysisSession->id)
            ->assertNotFound();
    }

    public function test_analysis_saves_and_displays_the_experimental_topological_signature(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertSame('computed', $analysisSession->topological_signature['status']);
        $this->assertSame(3, $analysisSession->topological_signature['point_count']);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Afficher l’analyse mathématique expérimentale (facultative)')
            ->assertSee('Ce calcul de recherche représente l’ordre de tes étapes')
            ->assertSee('Voir les détails mathématiques')
            ->assertSee('Vietoris–Rips')
            ->assertSee('ne doit pas servir à classer ou sélectionner des candidats');
    }

    public function test_topological_comparison_uses_only_other_participants_with_the_same_problem(): void
    {
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers([
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));
        $firstSession = AnalysisSession::query()->firstOrFail();
        $secondParticipantCode = (string) Str::uuid();
        $this->withSession(['experiment_participant_code' => $secondParticipantCode]);
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));

        $secondSession = AnalysisSession::query()
            ->where('experiment_participant_id', '!=', $firstSession->experiment_participant_id)
            ->firstOrFail();

        $this->assertSame(
            1,
            $secondSession->analysis_summary['topological_analysis']['cohort_comparison']['sample_size'],
        );
        $this->assertSame(
            0,
            $secondSession->analysis_summary['topological_analysis']['cohort_comparison']['median_distance'],
        );

        $this->post(route('analyse.store'), $this->validAnswers([
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));
        $latestSession = AnalysisSession::query()->latest('id')->firstOrFail();

        $this->assertSame(
            1,
            $latestSession->analysis_summary['topological_analysis']['cohort_comparison']['sample_size'],
        );

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Comparaison anonyme avec 1 autre(s) réponse(s) au même problème')
            ->assertSee('Afficher l’analyse mathématique expérimentale (facultative)');
    }

    #[DataProvider('problemSolutions')]
    public function test_result_displays_a_solution_for_each_available_problem(
        string $problemSlug,
        string $resultType,
        array $operations,
        string $expectedStep,
    ): void {
        $this->get(route('analyse.create'));
        $problem = Problem::query()->where('slug', $problemSlug)->firstOrFail();
        $exampleByProblem = [
            'moyenne-trois-notes' => ['10, 12, 14', '12'],
            'plus-grande-de-trois-valeurs' => ['8, 14, 11', '14'],
            'deux-nombres-plus-grand' => ['12, 7', 'Oui'],
            'compter-notes-superieures' => ['4, 12, 15', '2'],
            'somme-de-deux-achats' => ['12, 8', '20'],
            'plus-petite-de-quatre-valeurs' => ['8, 14, 11, 5', '5'],
            'note-de-reussite' => ['10', 'Oui'],
            'compter-notes-au-moins-dix' => ['8, 10, 12, 6', '2'],
        ];
        [$exampleData, $exampleResult] = $exampleByProblem[$problemSlug];

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'problem_id' => $problem->id,
            'data' => $exampleData,
            'data_structure' => match ($problemSlug) {
                'compter-notes-superieures', 'compter-notes-au-moins-dix' => 'variable',
                'note-de-reussite' => 'single',
                default => 'fixed_multiple',
            },
            'data_type' => 'number',
            'result_type' => $resultType,
            'operations' => $operations,
            'operation_order' => $operations,
            'example_data' => $exampleData,
            'example_result' => $exampleResult,
        ]));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Voici une façon possible de résoudre le problème.')
            ->assertSee($expectedStep);
    }

    #[DataProvider('educationLevels')]
    public function test_analysis_result_offers_guidance_for_the_participants_experience_level(
        string $level,
        string $label,
        string $guidance,
    ): void {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'education_level' => $level,
        ]));
        $participant = AnalysisSession::query()->with('participant')->firstOrFail()->participant;

        $this->assertSame($level, $participant->level);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Conseil pour progresser · '.$label)
            ->assertSee($guidance);
    }

    public function test_result_explains_the_answers_and_places_graphs_after_the_guidance(): void
    {
        $this->get(route('analyse.create'));
        $analysisResponse = $this->post(route('analyse.store'), $this->validAnswers([
            'data' => '10, 12, 14',
            'example_result' => '12',
        ]));

        $this->get($analysisResponse->headers->get('Location'))
            ->assertOk()
            ->assertSee('Comprendre ton résultat')
            ->assertSee('Les éléments de ta démarche')
            ->assertSee('Données de départ')
            ->assertSee('Résultat recherché')
            ->assertSee('Étapes choisies, dans l’ordre')
            ->assertSee('canvas-graphe-resultat')
            ->assertSee('Afficher l’analyse mathématique expérimentale (facultative)')
            ->assertSeeInOrder([
                'Les éléments de ta démarche',
                'Ce que tu as bien compris',
                'Voici une façon possible de résoudre le problème.',
                'Ta démarche en un coup d’œil',
                'Afficher l’analyse mathématique expérimentale (facultative)',
            ]);
    }

    public function test_result_explains_distractors_and_compares_the_selected_step_order(): void
    {
        $this->get(route('analyse.create'));
        $analysisResponse = $this->post(route('analyse.store'), $this->validAnswers([
            'reformulation' => 'Il faut chercher la note la plus élevée parmi les trois.',
            'operation_choice' => 'sum',
            'operation_order_choice' => 'wrong-order',
            'example_result' => '11',
        ]));

        $this->get($analysisResponse->headers->get('Location'))
            ->assertOk()
            ->assertSee('Comparer tes étapes avec une démarche de référence')
            ->assertSee('À replacer')
            ->assertSee('Dans la démarche de référence, cette étape vient à la position 5.')
            ->assertSee('Comprendre pourquoi chaque réponse est cohérente ou à revoir')
            ->assertSee('Il faut chercher la note la plus élevée parmi les trois.')
            ->assertSee('Réponse de référence :')
            ->assertSee('Une moyenne se calcule en additionnant les trois notes puis en divisant par trois.')
            ->assertSee('Additionner les trois notes et afficher directement la somme.')
            ->assertSee('Additionner les trois notes, garder leur somme, diviser par trois puis afficher la moyenne.')
            ->assertSee('À la bonne place');
    }

    /**
     * @return array<string, array{string, string, array<int, string>, string}>
     */
    public static function problemSolutions(): array
    {
        return [
            'average of three grades' => [
                'moyenne-trois-notes',
                'computed',
                ['read', 'add', 'divide', 'display'],
                'Diviser la somme par 3.',
            ],
            'largest of three values' => [
                'plus-grande-de-trois-valeurs',
                'source_value',
                ['read', 'compare', 'store', 'display'],
                'Garder le premier nombre comme plus grand pour le moment.',
            ],
            'compare two numbers' => [
                'deux-nombres-plus-grand',
                'conditional',
                ['read', 'condition', 'display'],
                'Vérifier si le premier nombre est plus grand que le deuxième.',
            ],
            'count grades above ten' => [
                'compter-notes-superieures',
                'count',
                ['read', 'repeat', 'condition', 'count', 'display'],
                'Mettre le compteur à 0.',
            ],
            'sum two purchases' => [
                'somme-de-deux-achats',
                'computed',
                ['read', 'add', 'display'],
                'Additionner les deux prix.',
            ],
            'smallest of four values' => [
                'plus-petite-de-quatre-valeurs',
                'source_value',
                ['read', 'compare', 'store', 'display'],
                'Garder le premier nombre comme plus petit pour le moment.',
            ],
            'passing grade threshold' => [
                'note-de-reussite',
                'conditional',
                ['read', 'condition', 'display'],
                'Vérifier si elle est supérieure ou égale à 10.',
            ],
            'count grades at least ten' => [
                'compter-notes-au-moins-dix',
                'count',
                ['read', 'repeat', 'condition', 'count', 'display'],
                'Si la note est supérieure ou égale à 10, ajouter 1 au compteur.',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function educationLevels(): array
    {
        return [
            'beginner' => [
                'debutant',
                'Débutant',
                'Repère d’abord les informations données, ce que le problème demande et le résultat à afficher.',
            ],
            'intermediate' => [
                'intermediaire',
                'Intermédiaire',
                'Essaie d’organiser les opérations dans le bon ordre et de justifier le choix de chacune.',
            ],
            'advanced' => [
                'avance',
                'Avancé',
                'Examine les conditions, les répétitions et les cas limites avant de choisir ta démarche.',
            ],
        ];
    }

    public function test_saved_results_created_before_guidance_was_added_show_the_solution_and_possible_errors(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'data' => '10, 12',
            'data_structure' => 'fixed_multiple',
            'result_type' => 'computed',
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));
        $session = AnalysisSession::query()->firstOrFail();
        $summary = $session->analysis_summary;
        unset($summary['solution'], $summary['possible_errors']);
        $session->update(['analysis_summary' => $summary]);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Voici une façon possible de résoudre le problème.')
            ->assertSee('Diviser la somme par 3.')
            ->assertSee('Erreurs possibles à vérifier')
            ->assertSee('La division n’apparaît pas dans tes étapes.')
            ->assertSee('Moins de trois notes ont été repérées.');
    }

    public function test_guided_answers_are_persisted_and_result_survives_redirect(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'data' => '10, 12, 14',
            'data_structure' => 'fixed_multiple',
            'data_type' => 'number',
            'result_type' => 'computed',
            'operations' => ['read', 'add', 'store', 'divide', 'display'],
            'operation_order' => ['read', 'add', 'store', 'divide', 'display'],
            'example_result' => '12',
        ]));

        $response->assertRedirect();
        $session = AnalysisSession::query()->with('participant')->firstOrFail();
        $this->assertNotEmpty($session->participant->code);
        $this->assertSame('intermediaire', $session->participant->level);
        $this->assertNotNull($session->participant->consent_at);
        $this->assertDatabaseCount('answers', 8);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Pourquoi cette piste ?')
            ->assertSee('Les indices observés dans tes choix sont')
            ->assertSee('Le pourcentage indique une ressemblance avec le modèle, pas une note')
            ->assertSee('Tu as indiqué que la réponse se trouve en faisant un calcul')
            ->assertSee('Tu as choisi de garder un nombre de côté pour la suite')
            ->assertSee('100 % de correspondance')
            ->assertSee('10, 12, 14')
            ->assertSee('Ce que tu as bien compris')
            ->assertSee('Tu as choisi ce que tu veux trouver.')
            ->assertSee('Tu as indiqué plusieurs nombres à utiliser.')
            ->assertSee('Tu as choisi au moins une chose à faire avec ces nombres.')
            ->assertSee('Un petit conseil pour avancer')
            ->assertSee('Faire un calcul (par exemple une moyenne)')
            ->assertSee('canvas-graphe-resultat')
            ->assertDontSee('Tu as indiqué moins de trois notes.')
            ->assertDontSee('name="reformulation"');
    }

    public function test_average_feedback_detects_a_selected_data_example_with_too_few_values(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'data' => '10, 12',
            'data_structure' => 'fixed_multiple',
            'result_type' => 'computed',
            'operations' => ['read', 'add', 'divide', 'display'],
            'operation_order' => ['read', 'add', 'divide', 'display'],
        ]));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Erreurs possibles à vérifier')
            ->assertSee('Moins de trois notes ont été repérées.')
            ->assertSee('L’énoncé demande trois notes.');
    }

    public function test_analysis_displays_missing_steps_as_feedback(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'data' => '10, 12',
            'result_type' => 'computed',
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Erreurs possibles à vérifier')
            ->assertSee('La division n’apparaît pas dans tes étapes.')
            ->assertSee('Une addition seule donne la somme des notes.')
            ->assertSee('Moins de trois notes ont été repérées.')
            ->assertSee('L’énoncé demande trois notes.');
    }

    public function test_rule_r05_drives_missing_division_feedback(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertContains('R05', $analysisSession->analysis_summary['fired_rules']);
        $this->assertContains(
            'La division n’apparaît pas dans tes étapes.',
            array_column($analysisSession->analysis_summary['possible_errors'], 'title'),
        );
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('La division n’apparaît pas dans tes étapes.');
    }

    public function test_rule_r06_drives_incomplete_data_feedback(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'data' => '10, 12',
            'operations' => ['read', 'add', 'divide', 'display'],
            'operation_order' => ['read', 'add', 'divide', 'display'],
        ]));
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertContains('R06', $analysisSession->analysis_summary['fired_rules']);
        $this->assertContains(
            'Moins de trois notes ont été repérées.',
            array_column($analysisSession->analysis_summary['possible_errors'], 'title'),
        );
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Moins de trois notes ont été repérées.');
    }

    public function test_rule_r07_drives_display_order_feedback(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'operations' => ['read', 'add', 'divide', 'display'],
            'operation_order' => ['read', 'display', 'add', 'divide'],
        ]));
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertContains('R07', $analysisSession->analysis_summary['fired_rules']);
        $this->assertContains(
            'L’affichage apparaît avant le calcul.',
            array_column($analysisSession->analysis_summary['possible_errors'], 'title'),
        );
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('L’affichage apparaît avant le calcul.');
    }

    public function test_arbitrary_written_answers_are_rejected_instead_of_being_saved(): void
    {
        $this->get(route('analyse.create'));
        $response = $this->from(route('analyse.create'))
            ->post(route('analyse.store'), $this->validAnswers([
                'data' => '10, 12 et 15',
            ]));

        $response
            ->assertRedirect(route('analyse.create'))
            ->assertSessionHasErrors('data');
        $this->assertDatabaseCount('analysis_sessions', 0);
    }

    public function test_inferred_category_is_compared_with_the_problem_category(): void
    {
        $this->get(route('analyse.create'));
        $problem = Problem::query()->where('slug', 'moyenne-trois-notes')->firstOrFail();
        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'problem_id' => $problem->id,
            'result_type' => 'source_value',
            'operations' => ['read', 'compare', 'store', 'display'],
            'operation_order' => ['read', 'compare', 'store', 'display'],
        ]));
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertFalse($analysisSession->analysis_summary['category_comparison']['matches']);
        $this->assertSame(
            'Calcul (somme ou moyenne)',
            $analysisSession->analysis_summary['category_comparison']['problem_category'],
        );
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('La piste proposée ne correspond pas au type de problème');
    }

    public function test_score_does_not_count_result_type_and_arithmetic_twice(): void
    {
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers([
            'data_structure' => 'single',
            'data_type' => 'text',
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
        ]));
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertSame(75, $analysisSession->analysis_summary['hypotheses'][0]['score']);
    }

    public function test_enrichment_failure_does_not_prevent_saving_or_viewing_the_summary(): void
    {
        $this->mock(FactEnrichmentService::class)
            ->shouldReceive('process')
            ->once()
            ->andThrow(new \RuntimeException('Enrichment failed.'));
        $this->get(route('analyse.create'));
        $response = $this->post(route('analyse.store'), $this->validAnswers());
        $analysisSession = AnalysisSession::query()->firstOrFail();

        $this->assertTrue($analysisSession->analysis_summary['enrichment_failed']);
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Comprendre ton résultat')
            ->assertSee('Ta démarche en un coup d’œil');
    }

    public function test_variable_list_with_counting_operations_matches_the_counting_profile(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'problem_id' => Problem::query()->where('slug', 'compter-notes-superieures')->value('id'),
            'data_structure' => 'variable',
            'data_type' => 'number',
            'result_type' => 'count',
            'operations' => ['read', 'repeat', 'condition', 'count', 'display'],
            'operation_order' => ['read', 'repeat', 'condition', 'count', 'display'],
            'example_data' => '4, 12, 15',
            'example_result' => '2',
        ]));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Compter des choses')
            ->assertSee('100 %');
    }

    public function test_a_source_value_example_is_checked_without_claiming_proof(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'problem_id' => Problem::query()->where('slug', 'plus-grande-de-trois-valeurs')->value('id'),
            'data_structure' => 'fixed_multiple',
            'result_type' => 'source_value',
            'operations' => ['read', 'compare', 'store', 'display'],
            'operation_order' => ['read', 'compare', 'store', 'display'],
            'data' => '8, 14, 11',
            'example_data' => '8, 14, 11',
            'example_result' => '14',
        ]));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Cela semble possible, mais ne prouve pas que ta méthode marche toujours.');
    }

    public function test_unknown_answers_do_not_create_a_category_hypothesis(): void
    {
        $this->get(route('analyse.create'));

        $response = $this->post(route('analyse.store'), $this->validAnswers([
            'data_structure' => 'unknown',
            'data_type' => 'unknown',
            'result_type' => 'unknown',
            'operations' => ['unknown'],
            'operation_order' => [],
            'example_result' => 'Je ne sais pas',
        ]));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Je n’ai pas assez d’éléments pour proposer une idée');
    }

    public function test_declared_confidence_does_not_change_the_profile_score(): void
    {
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers([
            'confidence' => '1',
        ]));
        $lowSession = AnalysisSession::query()->latest('id')->firstOrFail();
        $this->assertSame(100, $lowSession->analysis_summary['hypotheses'][0]['score']);
        $this->assertSame('Pas du tout sûr(e)', $lowSession->analysis_summary['confidence_label']);

        $this->flushSession();
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers([
            'confidence' => '5',
        ]));
        $highSession = AnalysisSession::query()->latest('id')->firstOrFail();
        $this->assertSame(100, $highSession->analysis_summary['hypotheses'][0]['score']);
        $this->assertSame('Très sûr(e)', $highSession->analysis_summary['confidence_label']);
        $this->assertNotSame($lowSession->participant->id, $highSession->participant->id);
    }

    public function test_unknown_operation_cannot_be_selected_with_other_operations(): void
    {
        $this->get(route('analyse.create'));
        $this->from(route('analyse.create'))
            ->post(route('analyse.store'), $this->validAnswers([
                'operations' => ['unknown', 'add'],
                'operation_order' => ['add'],
            ]))
            ->assertRedirect(route('analyse.create'))
            ->assertSessionHasErrors([
                'operations' => '« Je ne sais pas » ne peut pas être coché avec une autre opération.',
            ]);
    }

    public function test_repeated_submissions_by_one_participant_only_count_once_for_fact_enrichment(): void
    {
        $this->get(route('analyse.create'));
        $answers = $this->validAnswers();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $response = $this->post(route('analyse.store'), $answers);
            $response->assertRedirect();
        }

        $this->assertSame(1, CandidateFact::query()->where('code', 'observed.data_type')->value('occurrence_count'));
        $this->assertDatabaseCount('candidate_fact_observations', 3);
    }

    public function test_candidate_fact_is_added_automatically_after_three_distinct_participants(): void
    {
        for ($participant = 0; $participant < 3; $participant++) {
            $this->flushSession();
            $this->get(route('analyse.create'));
            $this->post(route('analyse.store'), $this->validAnswers())->assertRedirect();
        }

        $candidate = CandidateFact::query()->where('code', 'observed.data_type')->firstOrFail();
        $this->assertSame(3, $candidate->occurrence_count);
        $this->assertSame('accepted', $candidate->status);
        $this->assertDatabaseHas('knowledge_facts', [
            'fingerprint' => $candidate->fingerprint,
            'origin' => 'automatic_experiment',
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('candidate_fact_observations', 9);
        $this->assertDatabaseHas('knowledge_change_logs', [
            'action' => 'candidate_fact_auto_accepted',
            'entity_id' => $candidate->id,
        ]);
    }

    public function test_conflicting_candidate_facts_remain_pending_instead_of_being_added_automatically(): void
    {
        for ($participant = 0; $participant < 3; $participant++) {
            $this->flushSession();
            $this->get(route('analyse.create'));
            $this->post(route('analyse.store'), $this->validAnswers([
                'data_type' => $participant < 2 ? 'number' : 'text',
            ]))->assertRedirect();
        }

        $numberCandidate = CandidateFact::query()
            ->where('code', 'observed.data_type')
            ->where('value', 'number')
            ->firstOrFail();
        $textCandidate = CandidateFact::query()
            ->where('code', 'observed.data_type')
            ->where('value', 'text')
            ->firstOrFail();

        $this->assertSame('pending', $numberCandidate->status);
        $this->assertSame('pending', $textCandidate->status);
        $this->assertNotNull($numberCandidate->rejection_reason);
        $this->assertNotNull($textCandidate->rejection_reason);
        $this->assertSame(0, KnowledgeFact::query()->where('code', 'observed.data_type')->count());
    }

    public function test_new_fact_conflicting_with_an_active_fact_stays_pending(): void
    {
        for ($participant = 0; $participant < 3; $participant++) {
            $this->flushSession();
            $this->get(route('analyse.create'));
            $this->post(route('analyse.store'), $this->validAnswers())->assertRedirect();
        }

        $this->flushSession();
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers([
            'data_type' => 'text',
        ]))->assertRedirect();

        $textCandidate = CandidateFact::query()
            ->where('code', 'observed.data_type')
            ->where('value', 'text')
            ->firstOrFail();

        $this->assertSame('pending', $textCandidate->status);
        $this->assertSame(
            'Une réponse différente existe pour ce fait. À examiner avant tout ajout automatique.',
            $textCandidate->rejection_reason,
        );
        $this->assertDatabaseMissing('knowledge_facts', ['fingerprint' => $textCandidate->fingerprint]);
    }

    public function test_knowledge_manager_requires_a_configured_admin_account(): void
    {
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers())->assertRedirect();

        $this->get(route('connaissances.index'))
            ->assertRedirect(route('login'));

        $admin = User::factory()->create();
        config(['app.knowledge_admin_emails' => [$admin->email]]);

        $this->actingAs($admin)
            ->get(route('connaissances.index'))
            ->assertOk()
            ->assertSee('Base de connaissances')
            ->assertSee('Observations candidates')
            ->assertSee('elles ne participent pas actuellement au calcul des catégories ni des scores')
            ->assertSee('Réponses pseudonymisées')
            ->assertSee('Quel est le problème à résoudre ?');

        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)
            ->get(route('connaissances.index'))
            ->assertForbidden();
    }

    public function test_unverified_account_cannot_manage_the_knowledge_base(): void
    {
        $admin = User::factory()->unverified()->create();
        config(['app.knowledge_admin_emails' => [$admin->email]]);

        $this->actingAs($admin)
            ->get(route('connaissances.index'))
            ->assertForbidden();
    }

    public function test_changing_to_an_admin_email_does_not_grant_privileges_before_verification(): void
    {
        $user = User::factory()->create(['email' => 'visitor@example.com']);
        config(['app.knowledge_admin_emails' => ['admin@example.com']]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'admin@example.com',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($user->refresh()->email_verified_at);
        $this->actingAs($user)
            ->get(route('connaissances.index'))
            ->assertForbidden();
    }

    public function test_admin_can_validate_a_candidate_with_an_audit_record(): void
    {
        $this->get(route('analyse.create'));
        $this->post(route('analyse.store'), $this->validAnswers())->assertRedirect();
        $candidate = CandidateFact::query()->where('code', 'observed.data_type')->firstOrFail();
        $admin = User::factory()->create();
        config(['app.knowledge_admin_emails' => [$admin->email]]);

        $this->actingAs($admin)
            ->post(route('connaissances.observations.valider', $candidate), [
                'justification' => 'Vérifié par comparaison avec les réponses pseudonymisées.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('knowledge_facts', [
            'fingerprint' => $candidate->fingerprint,
            'origin' => 'validated_experiment',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('candidate_facts', ['id' => $candidate->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('knowledge_change_logs', [
            'action' => 'candidate_fact_validated',
            'entity_id' => $candidate->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validAnswers(array $overrides = []): array
    {
        $problemId = $overrides['problem_id'] ?? Problem::query()->where('is_default', true)->value('id');
        $problem = Problem::query()->findOrFail($problemId);
        $choices = app(GuidedQuestionChoices::class)->for($problem);
        $coherentValue = static function (array $options): string {
            foreach ($options as $option) {
                if ($option['coherent'] === true) {
                    return $option['value'];
                }
            }

            return $options[0]['value'];
        };

        return array_replace([
            'problem_id' => $problemId,
            'consent' => '1',
            'education_level' => 'intermediaire',
            'reformulation' => $coherentValue($choices['fields']['reformulation']),
            'data' => $coherentValue($choices['fields']['data']),
            'data_structure' => 'fixed_multiple',
            'data_type' => 'number',
            'objective' => $coherentValue($choices['fields']['objective']),
            'result_type' => $coherentValue($choices['fields']['result_type']),
            'operations' => ['read', 'add', 'display'],
            'operation_order' => ['read', 'add', 'display'],
            'example_data' => $coherentValue($choices['fields']['example_data']),
            'example_result' => $coherentValue($choices['fields']['example_result']),
            'confidence' => '4',
        ], $overrides);
    }
}
