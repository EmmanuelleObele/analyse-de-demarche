<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Base de connaissances - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/accueil.css') }}" rel="stylesheet">
</head>
<body class="questionnaire-page">
    <nav class="navbar navbar-expand-lg navbar-dark barre-nav">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('accueil') }}">Administration du système expert</a>
            <form method="POST" action="{{ route('connaissances.deconnexion') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">Déconnexion</button>
            </form>
        </div>
    </nav>

    <main class="container py-5">
        <h1 class="display-6 fw-bold">Base de connaissances et expérimentation</h1>
        <p class="lead">Les scores, règles et seuils sont provisoires ; cette interface sert à les examiner et à tracer les décisions.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <p class="mb-0">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="question-bloc">
            <h2 class="h3">Faits actifs ({{ $facts->count() }})</h2>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Catégorie</th><th>Code</th><th>Valeur</th><th>Origine</th><th>Justification</th></tr></thead>
                    <tbody>
                    @forelse ($facts as $fact)
                        <tr>
                            <td>{{ $fact->category?->name ?? 'Général' }}</td>
                            <td>{{ $fact->code }}</td>
                            <td>{{ $fact->value }}</td>
                            <td>{{ $fact->origin }}</td>
                            <td>{{ $fact->justification }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Aucun fait actif.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="question-bloc">
            <h2 class="h3">Règles d’inférence ({{ $rules->count() }})</h2>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Code</th><th>Règle</th><th>Domaine</th><th>Conditions et conclusions</th><th>État</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse ($rules as $rule)
                        <tr>
                            <td>{{ $rule->code }}</td>
                            <td>{{ $rule->name }}<br><small>{{ $rule->pedagogical_justification }}</small></td>
                            <td>{{ $rule->domain }}</td>
                            <td><code>{{ json_encode(['si' => $rule->conditions, 'alors' => $rule->conclusions], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</code></td>
                            <td>{{ $rule->is_active ? 'Active' : 'Désactivée' }}</td>
                            <td>
                                <form method="POST" action="{{ route('connaissances.regles.activer', $rule) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-primary">{{ $rule->is_active ? 'Désactiver' : 'Activer' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Aucune règle enregistrée.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="question-bloc">
            <h2 class="h3">Observations candidates</h2>
            <p>Une réponse compte une seule fois par personne. Un fait sans contradiction est ajouté après avoir été observé chez trois personnes différentes. Les réponses qui se contredisent restent en attente d’examen.</p>
            <p>Ces observations servent au recueil et à la validation des connaissances ; elles ne participent pas actuellement au calcul des catégories ni des scores.</p>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>État</th><th>Catégorie</th><th>Fait proposé</th><th>Participants distincts</th><th>Motif</th><th>Décision</th></tr></thead>
                    <tbody>
                    @forelse ($candidates as $candidate)
                        <tr>
                            <td>{{ $candidate->status }}</td>
                            <td>{{ $candidate->category?->name ?? 'Général' }}</td>
                            <td>{{ $candidate->code }} = {{ $candidate->value }}</td>
                            <td>{{ $candidate->observations_count }}</td>
                            <td>{{ $candidate->rejection_reason ?? '—' }}</td>
                            <td>
                                @if ($candidate->status === 'pending')
                                    <form method="POST" action="{{ route('connaissances.observations.valider', $candidate) }}" class="mb-2">
                                        @csrf
                                        <label for="justification-{{ $candidate->id }}" class="form-label">Justification de validation</label>
                                        <input id="justification-{{ $candidate->id }}" name="justification" maxlength="500" required class="form-control form-control-sm mb-2">
                                        <button type="submit" class="btn btn-sm btn-success">Valider le fait</button>
                                    </form>
                                    <form method="POST" action="{{ route('connaissances.observations.rejeter', $candidate) }}">
                                        @csrf
                                        <label for="motif-{{ $candidate->id }}" class="form-label">Motif de rejet</label>
                                        <input id="motif-{{ $candidate->id }}" name="rejection_reason" maxlength="255" required class="form-control form-control-sm mb-2">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Rejeter</button>
                                    </form>
                                @else
                                    Décision définitive enregistrée
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Aucune observation candidate.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="question-bloc">
            <h2 class="h3">Réponses pseudonymisées ({{ $sessions->total() }} analyses)</h2>
            <p>Consultation réservée aux comptes autorisés. Les réponses libres ne contiennent volontairement aucun nom d’étudiant.</p>
            @forelse ($sessions as $analysisSession)
                <details class="border rounded p-3 mb-3">
                    <summary>
                        {{ $analysisSession->participant?->code ?? 'Sans code' }}
                        · {{ $analysisSession->participant?->level ?? 'niveau inconnu' }}
                        · {{ $analysisSession->problem->title }}
                        · {{ $analysisSession->created_at->format('d/m/Y H:i') }}
                    </summary>
                    <div class="mt-3">
                        @foreach ($analysisSession->answers as $answer)
                            <h3 class="h6">{{ $answer->guidedQuestion->prompt }}</h3>
                            <pre class="text-wrap">{{ json_encode($answer->payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                        @endforeach
                        <h3 class="h6">Hypothèses proposées</h3>
                        <ul>
                            @foreach ($analysisSession->inferenceResults as $result)
                                <li>{{ $result->problemCategory?->name ?? 'Sans catégorie' }} — {{ $result->match_score }} %{{ $result->is_selected ? ' (retenue)' : '' }}</li>
                            @endforeach
                        </ul>
                    </div>
                </details>
            @empty
                <p>Aucune participation enregistrée.</p>
            @endforelse
            {{ $sessions->links() }}
        </section>
    </main>
</body>
</html>
