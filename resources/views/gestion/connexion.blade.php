<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion administration - Analyse des démarches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/accueil.css') }}" rel="stylesheet">
</head>
<body class="questionnaire-page">
    <nav class="navbar navbar-expand-lg navbar-dark barre-nav">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('accueil') }}">Analyse des démarches</a>
            <a class="btn btn-outline-light btn-sm" href="{{ route('accueil') }}">Retour à l’accueil</a>
        </div>
    </nav>

    <main class="container py-5" style="max-width: 620px;">
        <h1 class="h2 mb-3">Administration de la base de connaissances</h1>
        <p class="text-secondary">Connecte-toi avec un compte administrateur déjà créé. L’inscription publique est désactivée.</p>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <p class="mb-0">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('gestion.connexion.store') }}" class="questionnaire-form">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="username" required autofocus value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="form-control @error('password') is-invalid @enderror">
            </div>
            <div class="form-check mb-3">
                <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
                <label for="remember" class="form-check-label">Garder ma session ouverte</label>
            </div>
            <button type="submit" class="btn bouton-principal">Se connecter</button>
        </form>
    </main>
</body>
</html>
