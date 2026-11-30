<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Questionnaire guidé - Analyse des démarches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/accueil.css') }}" rel="stylesheet">
</head>
<body class="questionnaire-page">
    @php
        foreach (['reformulation', 'data', 'data_structure', 'data_type', 'objective', 'result_type', 'example_data', 'example_result'] as $field) {
            $value = old($field, $answers[$field] ?? '');
            $answers[$field] = is_string($value) ? $value : '';
        }

        $confidence = old('confidence', $answers['confidence'] ?? '');
        $answers['confidence'] = is_scalar($confidence) ? (string) $confidence : '';
        $operationChoice = old('operation_choice', '');
        $operationOrderChoice = old('operation_order_choice', '');
        $selectedEducationLevel = $analysis
            ? ($educationLevel ?? '')
            : old('education_level', '');
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark barre-nav">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('accueil') }}">Analyse des démarches</a>
            <a class="btn btn-outline-light btn-sm" href="{{ route('accueil') }}">Retour à l’accueil</a>
        </div>
    </nav>

    <header class="questionnaire-entete py-5">
        <div class="container">
            <span class="etiquette">{{ $analysis ? 'Ton analyse est terminée' : 'Version d’essai · 8 questions' }}</span>
            <h1 class="display-5 fw-bold mt-3">{{ $analysis ? 'Comprendre ton résultat' : 'Raconte comment tu t’y prends' }}</h1>
            <p class="lead mb-0">
                @if ($analysis)
                    Voici ce que tes choix indiquent, les étapes qui peuvent t’aider et une représentation visuelle de ta démarche.
                @else
                    Choisis un problème adapté à ton expérience, puis avance question par question. Aucune réponse écrite n’est demandée. Le niveau sert à te proposer un point de départ et des conseils, pas à te noter ; tous les problèmes restent accessibles.
                @endif
            </p>
            <div class="encart-probleme mt-4 rounded-3 bg-white bg-opacity-10 p-3">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <h2 id="titre-probleme" class="h5 mb-0">{{ $problem->title }}</h2>
                    <span id="badge-difficulte-probleme" class="badge difficulte-badge difficulte-{{ $problem->difficulty }}" aria-live="polite">
                        {{ ucfirst($problem->difficulty) }}
                    </span>
                </div>
                <p id="texte-probleme" class="mb-0">{{ $problem->statement }}</p>
            </div>
        </div>
    </header>

    <main class="container py-5">
        <div class="alert alert-info" role="note">
            <p class="mb-2"><strong>Ton code de participation :</strong> {{ $participantCode ?? 'attribué à ta session' }}. Il permet d’enregistrer tes réponses sans utiliser ton nom. Nous ne te demandons ni ton nom ni ton adresse e-mail.</p>
            <p class="mb-2">Le résultat t’aide à réfléchir à ta démarche. Ce n’est pas une note et il ne te juge pas.</p>
            <p class="mb-2">N’écris pas d’informations personnelles, comme ton nom, ton adresse ou ton numéro de téléphone.</p>
            <p class="mb-0">Si tu es mineur ou mineure, demande l’accord de ton établissement et de tes responsables légaux avant de participer.</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Vérifie les réponses suivantes :</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($analysis)
            <section class="resultat-analyse mb-5" aria-labelledby="titre-resultat" aria-live="polite">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
                    <div>
                        <p class="text-uppercase small fw-bold mb-1">Retour sur tes réponses</p>
                        <h2 id="titre-resultat" class="h3 mb-0">
                            @if ($analysis['has_hypothesis'])
                                Une idée pour résoudre le problème
                            @else
                                Je n’ai pas assez d’éléments pour proposer une idée
                            @endif
                        </h2>
                    </div>
                    <span class="badge text-bg-light align-self-md-start">Tu as dit te sentir : {{ $analysis['confidence_label'] }}</span>
                </div>

                <p class="resultat-introduction">Cette analyse met en évidence des indices dans tes réponses. Elle t’aide à comprendre une démarche possible, mais ne remplace pas la vérification de chaque étape.</p>

                @if (isset($educationLevelGuidance[$educationLevel ?? '']))
                    <aside class="niveau-conseil resultat-niveau mb-4" aria-labelledby="titre-conseil-resultat">
                        <h3 id="titre-conseil-resultat" class="h6">Conseil pour progresser · {{ $educationLevelGuidance[$educationLevel]['label'] }}</h3>
                        <p class="mb-2">{{ $educationLevelGuidance[$educationLevel]['guidance'] }}</p>
                        <p class="mb-0"><strong>Prochaine étape :</strong> {{ $educationLevelGuidance[$educationLevel]['challenge'] }}</p>
                    </aside>
                @endif

                @if (! empty($analysis['hypotheses']))
                    @php
                        $mainHypothesis = $analysis['hypotheses'][0];
                    @endphp
                    <section class="resultat-piste mb-4" aria-labelledby="titre-piste-principale">
                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                            <div>
                                <p class="text-uppercase small fw-bold mb-1">La piste qui ressemble le plus à tes réponses</p>
                                <h3 id="titre-piste-principale" class="h4 mb-2">{{ $mainHypothesis['label'] }}</h3>
                            </div>
                            <span class="badge text-bg-primary align-self-sm-start">{{ $mainHypothesis['score'] }} % de correspondance</span>
                        </div>
                        <p class="mb-2"><strong>Pourquoi cette piste ?</strong> Les indices observés dans tes choix sont :</p>
                        <ul class="mb-2">
                            @foreach ($mainHypothesis['evidence'] as $evidence)
                                <li>{{ $evidence }}</li>
                            @endforeach
                        </ul>
                        <p class="small mb-0">Le pourcentage indique une ressemblance avec le modèle, pas une note et pas la certitude que toute la démarche est juste.</p>
                    </section>
                @else
                    <div class="alert alert-info" role="status">
                        Tes réponses ne donnent pas encore assez d’indices pour proposer une piste. Les étapes ci-dessous peuvent t’aider à comparer tes choix avec une solution possible.
                    </div>
                @endif

                @if (! empty($submittedAnswers))
                    <section class="resultat-demarche mb-4" aria-labelledby="titre-demarche-retenue">
                        <h3 id="titre-demarche-retenue" class="h5 mb-3">Les éléments de ta démarche</h3>
                        <div class="row g-3">
                            @if (! empty($submittedAnswers['required_data']['text']))
                                <div class="col-12 col-md-6">
                                    <article class="resultat-element h-100">
                                        <h4 class="h6">Données de départ</h4>
                                        <p class="mb-0">{{ $submittedAnswers['required_data']['text'] }}</p>
                                    </article>
                                </div>
                            @endif
                            @if (! empty($submittedAnswers['expected_result']['text']))
                                <div class="col-12 col-md-6">
                                    <article class="resultat-element h-100">
                                        <h4 class="h6">Résultat recherché</h4>
                                        <p class="mb-0">{{ $submittedAnswers['expected_result']['text'] }}</p>
                                    </article>
                                </div>
                            @endif
                            @if (! empty($analysis['ordered_operations']))
                                <div class="col-12">
                                    <article class="resultat-element">
                                        <h4 class="h6">Étapes choisies, dans l’ordre</h4>
                                        <ol class="mb-0">
                                            @foreach ($analysis['ordered_operations'] as $operation)
                                                <li>{{ $operation }}</li>
                                            @endforeach
                                        </ol>
                                    </article>
                                </div>
                            @endif
                            @if (! empty($submittedAnswers['verification']['example_data']) || ! empty($submittedAnswers['verification']['example_result']))
                                <div class="col-12">
                                    <article class="resultat-element">
                                        <h4 class="h6">Vérification choisie</h4>
                                        <p class="mb-1">Avec les données « {{ $submittedAnswers['verification']['example_data'] ?? 'non précisées' }} », tu as choisi le résultat « {{ $submittedAnswers['verification']['example_result'] ?? 'non précisé' }} ».</p>
                                        @if ($analysis['example_check']['status'] !== 'not_applicable')
                                            <p class="mb-0">{{ $analysis['example_check']['message'] }}</p>
                                        @else
                                            <p class="small text-secondary mb-0">Ce résultat choisi est affiché comme un exemple de vérification ; il ne suffit pas à prouver que la méthode fonctionne pour tous les cas.</p>
                                        @endif
                                    </article>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                @if (! empty($stepComparison['rows']))
                    <section class="card card-body mb-4" aria-labelledby="titre-comparaison-etapes">
                        <h3 id="titre-comparaison-etapes" class="h5">Comparer tes étapes avec une démarche de référence</h3>
                        <p>Cette comparaison sert à comprendre l’ordre proposé, pas à te donner une note. Une étape peut être correcte mais placée trop tôt ou trop tard.</p>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Position</th>
                                        <th scope="col">Étape de référence</th>
                                        <th scope="col">Ton choix</th>
                                        <th scope="col">Retour</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($stepComparison['rows'] as $row)
                                        <tr>
                                            <th scope="row">{{ $row['position'] }}</th>
                                            <td>{{ $row['expected'] }}</td>
                                            <td>{{ $row['selected'] }}</td>
                                            <td>
                                                <span class="badge {{ $row['status'] === 'À la bonne place' ? 'text-bg-success' : 'text-bg-warning' }}">
                                                    {{ $row['status'] }}
                                                </span>
                                                <div class="small mt-1">{{ $row['explanation'] }}</div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif

                @if (! empty($answerExplanations))
                    <details class="mb-4">
                        <summary class="btn btn-outline-primary">Comprendre pourquoi chaque réponse est cohérente ou à revoir</summary>
                        <p class="small text-secondary mt-3 mb-2">Les réponses de référence sont des repères pour ce problème, pas un jugement sur ta façon de raisonner.</p>
                        <div class="row g-3">
                            @foreach ($answerExplanations as $item)
                                <div class="col-12 col-md-6">
                                    <article class="card card-body h-100">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <h3 class="h6 mb-2">{{ $item['question'] }}</h3>
                                            <span class="badge {{ $item['matches'] ? 'text-bg-success' : 'text-bg-warning' }}">
                                                {{ $item['matches'] ? 'Piste cohérente' : 'À revoir' }}
                                            </span>
                                        </div>
                                        <p class="mb-2"><strong>Ton choix :</strong> {{ $item['answer'] }}</p>
                                        @if (! $item['matches'])
                                            <p class="mb-2"><strong>Réponse de référence :</strong> {{ $item['reference'] }}</p>
                                        @endif
                                        <p class="small text-secondary mb-0">{{ $item['explanation'] }}</p>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif

                @if (is_array($analysis['category_comparison'] ?? null) && ! $analysis['category_comparison']['matches'])
                    <div class="alert alert-warning mt-3" role="alert">
                        La piste proposée ne correspond pas au type de problème : celui-ci relève de « {{ $analysis['category_comparison']['problem_category'] }} », tandis que tes réponses ressemblent plutôt à « {{ $analysis['category_comparison']['inferred_category'] }} ». Vérifie les opérations choisies.
                    </div>
                @endif

                @if (count($analysis['hypotheses']) > 1)
                    <details class="mt-3">
                        <summary class="btn btn-outline-secondary btn-sm">Voir les autres pistes comparées</summary>
                        <div class="row g-3 mt-1">
                            @foreach (array_slice($analysis['hypotheses'], 1) as $hypothesis)
                                <div class="col-12 col-lg-6">
                                    <article class="hypothese-carte h-100">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <h3 class="h5">{{ $hypothesis['label'] }}</h3>
                                            <span class="badge text-bg-secondary">{{ $hypothesis['score'] }} %</span>
                                        </div>
                                        <ul class="mb-0">
                                            @foreach ($hypothesis['evidence'] as $evidence)
                                                <li>{{ $evidence }}</li>
                                            @endforeach
                                        </ul>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif

                @if (! empty($analysis['identified_elements']))
                    <div class="alert alert-success mt-4 mb-0">
                        <h3 class="h5">Ce que tu as bien compris</h3>
                        <ul class="mb-0">
                            @foreach ($analysis['identified_elements'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($analysis['missing_elements']))
                    <div class="alert alert-warning mt-4 mb-0">
                        <h3 class="h5">Ce qu'il te manque encore</h3>
                        <ul class="mb-0">
                            @foreach ($analysis['missing_elements'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($analysis['hints']))
                    <div class="alert alert-info mt-3 mb-0">
                        <h3 class="h5">Un petit conseil pour avancer</h3>
                        <ul class="mb-0">
                            @foreach ($analysis['hints'] as $hint)
                                <li>{{ $hint }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($analysis['possible_errors']))
                    <div class="alert alert-warning mt-4 mb-0">
                        <h3 class="h5">Erreurs possibles à vérifier</h3>
                        <p>Ce sont des pistes à vérifier dans tes réponses, pas des erreurs certaines.</p>
                        <ul class="mb-0">
                            @foreach ($analysis['possible_errors'] as $possibleError)
                                <li class="mb-2">
                                    <strong>{{ $possibleError['title'] }}</strong>
                                    <span>{{ $possibleError['explanation'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (is_array($analysis['solution'] ?? null))
                    <section class="card card-body mt-4" aria-labelledby="titre-solution-possible">
                        <h3 id="titre-solution-possible" class="h5">{{ $analysis['solution']['title'] }}</h3>
                        <p>Voici une façon possible de résoudre le problème. Compare les étapes avec celles que tu as choisies.</p>
                        <ol class="mb-0">
                            @foreach ($analysis['solution']['steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </section>
                @else
                    <div class="alert alert-info mt-4" role="status">La solution expliquée n’est pas encore disponible pour ce problème.</div>
                @endif

                @php
                    $resultGraphNodes = [
                        [
                            'label' => $problem->statement,
                            'detail' => 'Problème',
                            'color' => '#183b66',
                        ],
                    ];
                    $submittedData = $submittedAnswers['required_data']['text'] ?? null;
                    $submittedObjective = $submittedAnswers['expected_result']['text'] ?? null;
                    $submittedVerification = $submittedAnswers['verification'] ?? [];

                    if (is_string($submittedData) && $submittedData !== '') {
                        $resultGraphNodes[] = [
                            'label' => $submittedData,
                            'detail' => 'Données choisies',
                            'color' => '#2563a6',
                        ];
                    }

                    if (is_string($submittedObjective) && $submittedObjective !== '') {
                        $resultGraphNodes[] = [
                            'label' => $submittedObjective,
                            'detail' => 'Résultat recherché',
                            'color' => '#d97706',
                        ];
                    }

                    foreach ($analysis['ordered_operations'] as $operation) {
                        $resultGraphNodes[] = [
                            'label' => $operation,
                            'detail' => 'Étape choisie',
                            'color' => '#16806b',
                        ];
                    }

                    if (! empty($submittedVerification['example_result'])) {
                        $resultGraphNodes[] = [
                            'label' => ($submittedVerification['example_data'] ?? 'Données non précisées').' → '.$submittedVerification['example_result'],
                            'detail' => 'Exemple choisi',
                            'color' => '#7c3aed',
                        ];
                    }
                @endphp

                <section class="resultat-graphe mt-5" aria-labelledby="titre-graphe-resultat">
                    <h3 id="titre-graphe-resultat" class="h4">Ta démarche en un coup d’œil</h3>
                    <p>Les flèches relient les éléments dans l’ordre présenté. Elles aident à suivre la démarche, mais ne prouvent pas à elles seules que chaque étape est correcte.</p>
                    <div class="graphe-zone-defilement" tabindex="0" aria-label="Zone de dessin défilable">
                        <canvas
                            id="canvas-graphe-resultat"
                            class="graphe-canvas"
                            width="1000"
                            height="440"
                            role="img"
                            aria-label="Représentation de ta démarche, de l’énoncé à la vérification"
                            aria-describedby="description-graphe-resultat"
                            data-graph-nodes="{{ json_encode($resultGraphNodes, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                        >
                            Le navigateur ne permet pas de dessiner le graphe. La liste des étapes reste disponible ci-dessous.
                        </canvas>
                    </div>
                    <div id="description-graphe-resultat" class="graphe-description">
                        <h4 class="h6">Lecture du graphe</h4>
                        <ol>
                            @foreach ($resultGraphNodes as $node)
                                <li><strong>{{ $node['detail'] }} :</strong> {{ $node['label'] }}</li>
                            @endforeach
                        </ol>
                    </div>
                </section>

                @if (is_array($analysis['topological_analysis'] ?? null))
                    <details class="resultat-experimental mt-4">
                        <summary>Afficher l’analyse mathématique expérimentale (facultative)</summary>
                        <section class="card card-body mt-3" aria-labelledby="titre-signature-topologique">
                            <h3 id="titre-signature-topologique" class="h5">Analyse topologique expérimentale</h3>
                            <p>
                                Ce calcul de recherche représente l’ordre de tes étapes sous forme de points. Il n’est pas nécessaire pour résoudre le problème et ne change pas le retour pédagogique.
                            </p>

                            @if ($analysis['topological_analysis']['status'] === 'computed')
                                <p>
                                    Le modèle relie progressivement les points qui se ressemblent. Il en forme
                                    {{ $analysis['topological_analysis']['betti_numbers']['h0'] === 1 ? 'un seul groupe' : $analysis['topological_analysis']['betti_numbers']['h0'].' groupes' }}.
                                </p>

                                @if ($analysis['topological_analysis']['betti_numbers']['h1'] > 0)
                                    <p>Le modèle a repéré {{ $analysis['topological_analysis']['betti_numbers']['h1'] }} boucle(s) temporaire(s). Ce n’est pas une boucle que tu as faite dans ton raisonnement.</p>
                                @else
                                    <p>Le modèle n’a pas repéré de boucle dans les points.</p>
                                @endif

                                @php
                                    $cohortComparison = $analysis['topological_analysis']['cohort_comparison'];
                                @endphp
                                @if ($cohortComparison['sample_size'] > 0)
                                    <p>
                                        Comparaison anonyme avec {{ $cohortComparison['sample_size'] }} autre(s) réponse(s) au même problème :
                                        distance calculée {{ number_format($cohortComparison['median_distance'], 3, ',', ' ') }}.
                                        Zéro signifie que les représentations sont identiques dans ce modèle ; une valeur plus élevée signifie qu’elles diffèrent davantage.
                                        Ce n’est ni une note ni une mesure de compétence.
                                    </p>
                                @else
                                    <p>Aucune autre réponse n’a encore de signature comparable pour ce problème.</p>
                                @endif

                                <details class="mt-3">
                                    <summary class="btn btn-outline-secondary btn-sm">Voir les détails mathématiques</summary>
                                    <div class="mt-3">
                                        <p>
                                            Méthode : complexe de Vietoris–Rips et homologie persistante H0/H1 sur F2.
                                            Les coordonnées représentent les familles d’opérations et leur position normalisée dans l’ordre choisi.
                                        </p>
                                        @foreach (['h0' => 'Groupes de points (H0)', 'h1' => 'Boucles (H1)'] as $dimension => $label)
                                            <h4 class="h6">{{ $label }}</h4>
                                            @if ($analysis['topological_analysis']['diagrams'][$dimension] === [])
                                                <p>Aucun intervalle mesuré dans cette catégorie.</p>
                                            @else
                                                <ul>
                                                    @foreach ($analysis['topological_analysis']['diagrams'][$dimension] as $interval)
                                                        <li>Début : {{ number_format($interval['birth'], 3, ',', ' ') }} · Fin : {{ number_format($interval['death'], 3, ',', ' ') }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        @endforeach
                                        <p class="mb-0">Ces nombres dépendent du modèle choisi et ne s’interprètent pas seuls.</p>
                                    </div>
                                </details>
                            @else
                                <p>{{ $analysis['topological_analysis']['message'] }}</p>
                            @endif

                            <p class="small text-secondary mb-0">
                                Prototype de recherche : son encodage et son interprétation doivent être validés avec l’encadreur.
                                Ce résultat ne mesure ni la personnalité ni l’aptitude d’une personne et ne doit pas servir à classer ou sélectionner des candidats.
                            </p>
                        </section>
                    </details>
                @endif
            </section>
        @endif

        @if (! $analysis)
        <form id="questionnaire-form" method="POST" action="{{ route('analyse.store') }}" class="questionnaire-form">
            @csrf

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="h5 mb-1">Voir le schéma de tes réponses</h2>
                    <p id="progression-graphe" class="form-text mb-0" aria-live="polite">
                        Réponds aux questions pour voir tes réponses apparaître dans le schéma.
                    </p>
                    <p class="form-text mb-0">En informatique, un prédicat est une information que le système vérifie, par exemple : « le résultat est un nombre calculé ». Ici, chaque point représente une de tes réponses. Les flèches indiquent seulement l’ordre des questions : elles ne signifient pas qu’une réponse provoque l’autre.</p>
                    <p class="form-text mb-0">« Piste cohérente » signifie que ta réponse correspond à la démarche de référence. « À vérifier » t’invite à relire l’énoncé. Ce n’est ni une note ni un jugement.</p>
                </div>
                <button id="ouvrir-graphe" type="button" class="btn btn-outline-primary" aria-haspopup="dialog" aria-controls="modale-graphe">
                    Voir le schéma
                </button>
            </div>

            <fieldset class="question-bloc">
                <legend>Énoncé et participation à l’expérimentation</legend>
                <label for="education_level" class="form-label">Ton expérience en algorithmique</label>
                <select id="education_level" name="education_level" required class="form-select @error('education_level') is-invalid @enderror">
                    <option value="">Choisir le niveau qui te correspond</option>
                    @foreach ($educationLevelGuidance as $value => $guidance)
                        <option value="{{ $value }}"
                                data-guidance="{{ $guidance['guidance'] }}"
                                @selected($selectedEducationLevel === $value)>
                            {{ $guidance['label'] }}
                        </option>
                    @endforeach
                </select>
                @error('education_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div id="conseil-niveau" class="niveau-conseil mt-3" aria-live="polite" hidden>
                    <h3 id="titre-conseil-niveau" class="h6 mb-1"></h3>
                    <p id="texte-conseil-niveau" class="mb-0"></p>
                </div>
                <div id="probleme-recommande" class="niveau-recommandation mt-3" aria-live="polite" hidden>
                    <p class="mb-2">Pour commencer, voici un exercice de ce niveau : <strong id="titre-probleme-recommande"></strong>. Tu peux aussi choisir un autre problème.</p>
                    <button id="choisir-probleme-recommande" type="button" class="btn btn-sm btn-outline-primary">Choisir cet exercice</button>
                </div>
                <p class="form-text mt-2">Les niveaux décrivent la difficulté en algorithmique, pas ta classe. Tu peux choisir n’importe quel exercice.</p>

                <label for="problem_id" class="form-label">Problème à analyser</label>
                <select id="problem_id" name="problem_id" required class="form-select @error('problem_id') is-invalid @enderror">
                    @foreach ($problems as $availableProblem)
                        <option value="{{ $availableProblem->id }}"
                                data-title="{{ $availableProblem->title }}"
                                data-statement="{{ $availableProblem->statement }}"
                                data-slug="{{ $availableProblem->slug }}"
                                data-difficulty="{{ ucfirst($availableProblem->difficulty) }}"
                                data-learning-level="{{ ['facile' => 'debutant', 'moyen' => 'intermediaire', 'difficile' => 'avance'][$availableProblem->difficulty] ?? 'debutant' }}"
                                data-choice-catalog="{{ json_encode($problemChoices[$availableProblem->slug], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                @selected((string) old('problem_id', $problem->id) === (string) $availableProblem->id)>
                            {{ $availableProblem->title }} — {{ ucfirst($availableProblem->difficulty) }}
                        </option>
                    @endforeach
                </select>
                @error('problem_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                <p class="form-text mt-2 mb-0" aria-live="polite" aria-label="Niveau du problème sélectionné">
                    <strong id="difficulte-probleme-selectionne">{{ ucfirst($problem->difficulty) }}</strong>
                </p>
                <p id="enonce-probleme" class="form-text mt-2">{{ $problem->statement }}</p>

                <div class="form-check mt-3">
                    <input id="consent" name="consent" type="checkbox" value="1" required @checked(old('consent')) class="form-check-input @error('consent') is-invalid @enderror">
                    <label for="consent" class="form-check-label">J’ai compris les informations ci-dessus et j’accepte de participer à cette expérimentation.</label>
                    @error('consent') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </fieldset>

            <fieldset class="question-bloc" data-question-number="1">
                <legend><span class="numero-question">1</span> Quel est le but de l’exercice ?</legend>
                <label for="reformulation" class="form-label">Choisis la phrase qui dit le mieux ce qu’on te demande de faire.</label>
                <select id="reformulation" name="reformulation" required class="form-select @error('reformulation') is-invalid @enderror">
                    <option value="">Choisir une réponse</option>
                    @foreach ($choices['fields']['reformulation'] as $choice)
                        <option value="{{ $choice['value'] }}" data-coherent="{{ is_bool($choice['coherent']) ? ($choice['coherent'] ? 'true' : 'false') : '' }}" @selected($answers['reformulation'] === $choice['value'])>{{ $choice['label'] }}</option>
                    @endforeach
                </select>
                @error('reformulation') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </fieldset>

            <fieldset class="question-bloc" data-question-number="2">
                <legend><span class="numero-question">2</span> Quelles valeurs vas-tu utiliser ?</legend>
                <label for="data" class="form-label">Choisis un exemple de valeurs pour essayer de résoudre le problème.</label>
                <select id="data" name="data" required class="form-select @error('data') is-invalid @enderror">
                    <option value="">Choisir les données</option>
                    @foreach ($choices['fields']['data'] as $choice)
                        <option value="{{ $choice['value'] }}" data-coherent="{{ $choice['coherent'] ? 'true' : 'false' }}" data-expected-result="{{ $choice['expected_result'] ?? '' }}" @selected($answers['data'] === $choice['value'])>{{ $choice['label'] }}</option>
                    @endforeach
                </select>
                @error('data') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </fieldset>

            <fieldset class="question-bloc" data-question-number="3">
                <legend><span class="numero-question">3</span> Quelles informations faut-il regarder ?</legend>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="data_structure" class="form-label">a) Combien de valeurs faut-il examiner ?</label>
                        <select id="data_structure" name="data_structure" required class="form-select @error('data_structure') is-invalid @enderror">
                            <option value="">Choisir une réponse</option>
                            @foreach ($choices['fields']['data_structure'] as $choice)
                                <option value="{{ $choice['value'] }}" data-coherent="{{ is_bool($choice['coherent']) ? ($choice['coherent'] ? 'true' : 'false') : '' }}" @selected(old('data_structure', $answers['data_structure'] ?? '') === $choice['value'])>{{ $choice['label'] }}</option>
                            @endforeach
                        </select>
                        @error('data_structure') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="data_type" class="form-label">b) S’agit-il de nombres ou de mots ?</label>
                        <select id="data_type" name="data_type" required class="form-select @error('data_type') is-invalid @enderror">
                            <option value="">Choisir une réponse</option>
                            @foreach ($choices['fields']['data_type'] as $choice)
                                <option value="{{ $choice['value'] }}" data-coherent="{{ is_bool($choice['coherent']) ? ($choice['coherent'] ? 'true' : 'false') : '' }}" @selected(old('data_type', $answers['data_type'] ?? '') === $choice['value'])>{{ $choice['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>

            <fieldset class="question-bloc" data-question-number="4">
                <legend><span class="numero-question">4</span> Qu’est-ce qu’on doit trouver à la fin ?</legend>
                <label for="objective" class="form-label">Choisis la réponse finale demandée dans l’exercice.</label>
                <select id="objective" name="objective" required class="form-select @error('objective') is-invalid @enderror">
                    <option value="">Choisir un résultat</option>
                    @foreach ($choices['fields']['objective'] as $choice)
                        <option value="{{ $choice['value'] }}" data-coherent="{{ is_bool($choice['coherent']) ? ($choice['coherent'] ? 'true' : 'false') : '' }}" @selected($answers['objective'] === $choice['value'])>{{ $choice['label'] }}</option>
                    @endforeach
                </select>
                @error('objective') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </fieldset>

            <fieldset class="question-bloc" data-question-number="5">
                <legend><span class="numero-question">5</span> Quel type de réponse faut-il donner à la fin ?</legend>
                <label for="result_type" class="form-label">Par exemple : un nombre calculé, une valeur de départ, une réponse oui ou non, ou un nombre d’éléments.</label>
                <select id="result_type" name="result_type" required class="form-select @error('result_type') is-invalid @enderror">
                    <option value="">Choisir une réponse</option>
                    @foreach ($choices['fields']['result_type'] as $choice)
                        <option value="{{ $choice['value'] }}" data-coherent="{{ is_bool($choice['coherent']) ? ($choice['coherent'] ? 'true' : 'false') : '' }}" @selected(old('result_type', $answers['result_type'] ?? '') === $choice['value'])>{{ $choice['label'] }}</option>
                    @endforeach
                </select>
                @error('result_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </fieldset>

            <fieldset class="question-bloc" data-question-number="6">
                <legend><span class="numero-question">6</span> Quelles actions faut-il faire pour résoudre l’exercice ?</legend>
                <p class="form-text">Choisis une seule suite d’actions. Si tu hésites, tu peux choisir « Je ne sais pas encore ».</p>
                <div id="choix-demarche" class="row g-2">
                    @foreach ($choices['plans'] as $plan)
                        <div class="col-12">
                            <div class="form-check graphe-choix">
                                <input id="demarche-{{ $plan['value'] }}" name="operation_choice" type="radio" value="{{ $plan['value'] }}" data-coherent="{{ is_bool($plan['coherent']) ? ($plan['coherent'] ? 'true' : 'false') : '' }}" @checked($operationChoice === $plan['value']) required class="form-check-input @error('operation_choice') is-invalid @enderror">
                                <label for="demarche-{{ $plan['value'] }}" class="form-check-label">{{ $plan['label'] }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('operation_choice') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                @error('operations') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            </fieldset>

            <fieldset class="question-bloc" data-question-number="7">
                <legend><span class="numero-question">7</span> Dans quel ordre faut-il faire ces actions ?</legend>
                <p class="form-text">Choisis une suite d’étapes. Demande-toi ce qu’il faut faire en premier, puis ensuite.</p>
                <div id="choix-ordre-demarche" class="row g-2">
                    @foreach ($choices['order_choices'] as $orderChoice)
                        <div class="col-12">
                            <div class="form-check graphe-choix">
                                <input id="ordre-demarche-{{ $orderChoice['value'] }}" name="operation_order_choice" type="radio" value="{{ $orderChoice['value'] }}" data-coherent="{{ is_bool($orderChoice['coherent']) ? ($orderChoice['coherent'] ? 'true' : 'false') : '' }}" @checked($operationOrderChoice === $orderChoice['value']) required class="form-check-input @error('operation_order_choice') is-invalid @enderror">
                                <label for="ordre-demarche-{{ $orderChoice['value'] }}" class="form-check-label">{{ $orderChoice['sequence'] }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('operation_order_choice') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                @error('operation_order') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            </fieldset>

            <fieldset class="question-bloc" data-question-number="8">
                <legend><span class="numero-question">8</span> Avec l’exemple choisi à la question 2, quelle réponse obtiens-tu ?</legend>
                <div class="row g-3">
                    <div class="col-12">
                        <input id="example_data" name="example_data" type="hidden" value="{{ old('data', $answers['data']) }}">
                        <label for="example_result" class="form-label">Fais le calcul ou la vérification, puis choisis le résultat.</label>
                        <select id="example_result" name="example_result" required class="form-select @error('example_result') is-invalid @enderror">
                            <option value="">Choisir un résultat</option>
                            @foreach ($choices['fields']['example_result'] as $choice)
                                <option value="{{ $choice['value'] }}" data-coherent="{{ is_bool($choice['coherent']) ? ($choice['coherent'] ? 'true' : 'false') : '' }}" @selected($answers['example_result'] === $choice['value'])>{{ $choice['label'] }}</option>
                            @endforeach
                        </select>
                        @error('example_result') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label for="confidence" class="form-label">À quel point es-tu sûr ou sûre de ta réponse ?</label>
                        <select id="confidence" name="confidence" required class="form-select @error('confidence') is-invalid @enderror">
                            <option value="">Choisir de 1 à 5</option>
                            @foreach ([1 => '1 — Pas du tout sûr(e)', 2 => '2 — Peu sûr(e)', 3 => '3 — Moyennement sûr(e)', 4 => '4 — Sûr(e)', 5 => '5 — Très sûr(e)'] as $value => $label)
                                <option value="{{ $value }}" @selected($answers['confidence'] === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Ta réponse ne change pas les idées proposées.</div>
                        @error('confidence') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </fieldset>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn bouton-principal btn-lg">Voir le retour</button>
                <a href="{{ route('accueil') }}" class="btn btn-outline-secondary btn-lg">Annuler</a>
            </div>
        </form>

        <dialog id="modale-graphe" class="graphe-modale" aria-labelledby="titre-modale-graphe">
            <div class="graphe-modale-entete">
                <div>
                    <h2 id="titre-modale-graphe" class="h4 mb-1">Schéma de tes réponses</h2>
                    <p id="etat-graphe" class="text-secondary mb-0" aria-live="polite">
                        Le schéma se complète au fur et à mesure de tes réponses.
                    </p>
                </div>
                <button id="fermer-graphe" type="button" class="btn-close" aria-label="Fermer la fenêtre du graphe"></button>
            </div>

            <nav class="graphe-questions" aria-label="Afficher tes réponses par question">
                @foreach ([
                    1 => 'Reformulation',
                    2 => 'Données',
                    3 => 'Profil',
                    4 => 'Objectif',
                    5 => 'Résultat',
                    6 => 'Opérations',
                    7 => 'Ordre',
                    8 => 'Vérification',
                ] as $questionNumber => $questionLabel)
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary"
                        data-graphe-question="{{ $questionNumber }}"
                        disabled
                    >
                        Q{{ $questionNumber }} · {{ $questionLabel }}
                    </button>
                @endforeach
            </nav>

            <div class="graphe-zone-defilement" tabindex="0" aria-label="Zone de dessin défilable">
                <canvas
                    id="canvas-graphe"
                    class="graphe-canvas"
                    width="1000"
                    height="440"
                    role="img"
                    aria-label="Schéma de tes réponses dans l’ordre des questions"
                    aria-describedby="description-graphe"
                >
                    Le dessin du schéma n’est pas disponible dans ce navigateur. La liste de tes réponses reste disponible ci-dessous.
                </canvas>
            </div>
            <div id="description-graphe" class="graphe-description" aria-live="polite"></div>
        </dialog>
        @endif
    </main>

    @if ($analysis)
        <div class="action-mobile">
            <a href="{{ route('analyse.create') }}" class="btn bouton-principal">Nouvelle analyse</a>
        </div>
    @else
        <div class="action-mobile action-mobile-questionnaire">
            <a href="{{ route('accueil') }}" class="btn btn-outline-secondary">Accueil</a>
            <button type="submit" form="questionnaire-form" class="btn bouton-principal">Voir le retour</button>
        </div>
    @endif

    <footer class="pied-page py-4">
        <div class="container text-center">
            <small>Version d’essai : ces idées peuvent changer et seront améliorées.</small>
        </div>
    </footer>

    <script src="{{ asset('js/questionnaire.js') }}" defer></script>
</body>
</html>
