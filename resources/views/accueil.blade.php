{{-- Déclare que le document est du HTML5 --}}
<!DOCTYPE html>
{{-- Ouvre la page ; lang="fr" indique que le contenu est en français --}}
<html lang="fr">
{{-- Ouvre l'en-tête (informations techniques non affichées) --}}
<head>
    {{-- Encodage UTF-8 pour afficher correctement les accents --}}
    <meta charset="UTF-8">
    {{-- Adapte la page à la largeur des téléphones --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Titre affiché dans l'onglet du navigateur --}}
    <title>Analyse des démarches algorithmiques</title>
    {{-- Charge Bootstrap 5 (styles prêts à l'emploi) depuis internet --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Charge notre feuille de style ; asset() calcule l'adresse du fichier dans le dossier public --}}
    <link href="{{ asset('css/accueil.css') }}" rel="stylesheet">
{{-- Ferme l'en-tête --}}
</head>
{{-- Ouvre le corps de la page (tout ce qui s'affiche) --}}
<body class="accueil-page">

    {{-- Barre de navigation collée en haut ; navbar-expand-lg = se replie en menu sur petit écran --}}
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top barre-nav">
        {{-- Centre le contenu de la barre avec des marges --}}
        <div class="container">
            {{-- Nom de la plateforme à gauche ; href="#haut" ramène en haut de la page --}}
            <a class="navbar-brand fw-semibold" href="#haut">Analyse des démarches</a>
            {{-- Bouton « hamburger » visible seulement sur téléphone pour ouvrir le menu --}}
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Ouvrir le menu">
                {{-- Les trois petits traits dessinés par Bootstrap --}}
                <span class="navbar-toggler-icon"></span>
            {{-- Ferme le bouton hamburger --}}
            </button>
            {{-- Zone repliable contenant les liens du menu --}}
            <div class="collapse navbar-collapse" id="menu">
                {{-- Liste de liens poussée à droite (ms-auto) --}}
                <ul class="navbar-nav ms-auto">
                    {{-- Lien vers la section « Fonctionnement » --}}
                    <li class="nav-item"><a class="nav-link" href="#fonctionnement">Fonctionnement</a></li>
                    {{-- Lien vers la démonstration --}}
                    <li class="nav-item"><a class="nav-link" href="#demo">Démonstration</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('analyse.create') }}">Questionnaire</a></li>
                    {{-- Lien vers la FAQ --}}
                    <li class="nav-item"><a class="nav-link" href="#faq">Questions</a></li>
                {{-- Ferme la liste de liens --}}
                </ul>
            {{-- Ferme la zone repliable --}}
            </div>
        {{-- Ferme le conteneur de la barre --}}
        </div>
    {{-- Ferme la barre de navigation --}}
    </nav>

    {{-- Bannière d'accueil ; id="haut" sert de cible au lien du logo --}}
    <header class="bannière" id="haut">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-12 col-lg-7">
                    <span class="etiquette">Projet de fin d'études · Système expert</span>
                    <h1 class="display-4 fw-bold">Améliorez votre façon d'aborder un problème</h1>
                    <p class="lead sous-titre mt-3">
                        Avant d'écrire un algorithme, il faut savoir analyser le problème. Cette plateforme étudie votre démarche et vous propose des pistes pour progresser.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="{{ route('analyse.create') }}" class="btn bouton-principal btn-lg">Démarrer une analyse <span aria-hidden="true">→</span></a>
                        <a href="#fonctionnement" class="btn bouton-secondaire btn-lg">Découvrir le fonctionnement</a>
                    </div>
                    <ul class="hero-points" aria-label="Points clés">
                        <li>8 questions guidées</li>
                        <li>Des choix adaptés au problème</li>
                        <li>Un retour expliqué</li>
                    </ul>
                </div>
                <div class="col-12 col-lg-5">
                    <aside class="hero-apercu" aria-label="Exemple visuel d'une démarche">
                        <div class="hero-apercu-entete">
                            <div>
                                <span class="hero-mini-label">APERÇU D'UNE DÉMARCHE</span>
                                <h2 class="h5 mb-0">Analyser avant de coder</h2>
                            </div>
                            <span class="hero-apercu-badge">Exemple</span>
                        </div>
                        <ol class="hero-flow">
                            <li>
                                <span class="hero-flow-numero">01</span>
                                <span class="hero-flow-contenu"><span>Données</span><strong>10 · 12 · 14</strong></span>
                            </li>
                            <li>
                                <span class="hero-flow-numero">02</span>
                                <span class="hero-flow-contenu"><span>Traitement</span><strong>Calculer la moyenne</strong></span>
                            </li>
                            <li>
                                <span class="hero-flow-numero">03</span>
                                <span class="hero-flow-contenu"><span>Résultat</span><strong>12</strong></span>
                            </li>
                        </ol>
                        <div class="hero-apercu-pied">
                            <span aria-hidden="true">✓</span>
                            <p class="mb-0">Chaque étape est expliquée, sans note ni jugement.</p>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </header>

    {{-- Bandeau de chiffres qui chevauche la bannière --}}
    <section class="bandeau-stats">
        {{-- Centre le contenu --}}
        <div class="container">
            {{-- Ligne de 4 cartes ; g-3 = espace entre les cartes --}}
            <div class="row g-3 justify-content-center">
                {{-- Carte 1 : 2 par ligne sur mobile, 4 sur grand écran --}}
                <div class="col-6 col-lg-3 apparition">
                    {{-- Cadre blanc de la carte --}}
                    <div class="stat-carte">
                        {{-- Chiffre animé : data-cible = valeur finale atteinte par le compteur --}}
                        <div class="stat-nombre"><span class="compteur" data-cible="8">0</span></div>
                        {{-- Légende du chiffre --}}
                        <div class="stat-texte">questions guidées</div>
                    {{-- Ferme le cadre --}}
                    </div>
                {{-- Ferme la carte 1 --}}
                </div>
                {{-- Carte 2 --}}
                <div class="col-6 col-lg-3 apparition">
                    {{-- Cadre blanc --}}
                    <div class="stat-carte">
                        {{-- Chiffre animé --}}
                        <div class="stat-nombre"><span class="compteur" data-cible="4">0</span></div>
                        {{-- Légende --}}
                        <div class="stat-texte">catégories de problèmes au départ</div>
                    {{-- Ferme le cadre --}}
                    </div>
                {{-- Ferme la carte 2 --}}
                </div>
                {{-- Carte 3 --}}
                <div class="col-6 col-lg-3 apparition">
                    {{-- Cadre blanc --}}
                    <div class="stat-carte">
                        {{-- Chiffre animé --}}
                        <div class="stat-nombre"><span class="compteur" data-cible="0">0</span></div>
                        {{-- Légende --}}
                        <div class="stat-texte">IA externe utilisée</div>
                    {{-- Ferme le cadre --}}
                    </div>
                {{-- Ferme la carte 3 --}}
                </div>
                {{-- Carte 4 --}}
                <div class="col-6 col-lg-3 apparition">
                    {{-- Cadre blanc --}}
                    <div class="stat-carte">
                        {{-- Chiffre animé --}}
                        <div class="stat-nombre"><span class="compteur" data-cible="20">0</span></div>
                        {{-- Légende : « prévus » car l'étude n'a pas encore eu lieu --}}
                        <div class="stat-texte">participants prévus pour l'étude</div>
                    {{-- Ferme le cadre --}}
                    </div>
                {{-- Ferme la carte 4 --}}
                </div>
            {{-- Ferme la ligne --}}
            </div>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme le bandeau --}}
    </section>

    {{-- Section « Comment ça marche » ; py-5 = grands espaces haut et bas --}}
    <section class="py-5" id="fonctionnement">
        {{-- Centre le contenu --}}
        <div class="container py-4">
            {{-- Titre de la section, qui apparaît en glissant au défilement --}}
            <h2 class="text-center titre-section apparition">Comment ça marche ?</h2>
            {{-- Phrase sous le titre --}}
            <p class="text-center sous-titre-section mb-5 apparition">Quatre étapes, sans qu'on vous donne la solution toute faite.</p>
            {{-- Ligne de colonnes ; g-4 = espace entre les cartes --}}
            <div class="row g-4">

                {{-- Colonne 1 : 1 colonne sur mobile, 2 sur tablette, 4 sur grand écran --}}
                <div class="col-12 col-md-6 col-lg-3 apparition">
                    {{-- Carte de l'étape 1 --}}
                    <div class="card carte-etape">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Cercle numéroté --}}
                            <div class="numero-etape">1</div>
                            {{-- Titre de l'étape --}}
                            <h3 class="h5">Vous répondez</h3>
                            {{-- Description de l'étape --}}
                            <p class="mb-0 text-secondary">Huit questions guidées, identiques pour tous les problèmes, sur les données, le résultat et les opérations.</p>
                        {{-- Ferme l'intérieur de la carte --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 1 --}}
                </div>

                {{-- Colonne 2 --}}
                <div class="col-12 col-md-6 col-lg-3 apparition">
                    {{-- Carte de l'étape 2 --}}
                    <div class="card carte-etape">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Cercle numéroté --}}
                            <div class="numero-etape">2</div>
                            {{-- Titre de l'étape --}}
                            <h3 class="h5">Le système analyse</h3>
                            {{-- Description de l'étape --}}
                            <p class="mb-0 text-secondary">Vos réponses sont transformées en caractéristiques, puis comparées à une base de faits à l'aide de règles explicites.</p>
                        {{-- Ferme l'intérieur de la carte --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 2 --}}
                </div>

                {{-- Colonne 3 --}}
                <div class="col-12 col-md-6 col-lg-3 apparition">
                    {{-- Carte de l'étape 3 --}}
                    <div class="card carte-etape">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Cercle numéroté --}}
                            <div class="numero-etape">3</div>
                            {{-- Titre de l'étape --}}
                            <h3 class="h5">Vous comprenez</h3>
                            {{-- Description de l'étape --}}
                            <p class="mb-0 text-secondary">Vous voyez le type de problème le plus compatible, ce que vous avez bien identifié et ce qui manque.</p>
                        {{-- Ferme l'intérieur de la carte --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 3 --}}
                </div>

                {{-- Colonne 4 --}}
                <div class="col-12 col-md-6 col-lg-3 apparition">
                    {{-- Carte de l'étape 4 --}}
                    <div class="card carte-etape">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Cercle numéroté --}}
                            <div class="numero-etape">4</div>
                            {{-- Titre de l'étape --}}
                            <h3 class="h5">Vous progressez</h3>
                            {{-- Description de l'étape --}}
                            <p class="mb-0 text-secondary">Des indices vous aident à améliorer votre méthode, sans vous donner la solution complète.</p>
                        {{-- Ferme l'intérieur de la carte --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 4 --}}
                </div>

            {{-- Ferme la ligne de colonnes --}}
            </div>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme la section --}}
    </section>

    {{-- Section du schéma interactif du système expert --}}
    <section class="py-5" id="architecture">
        {{-- Centre le contenu --}}
        <div class="container py-4">
            {{-- Titre de la section --}}
            <h2 class="text-center titre-section apparition">Au cœur du système expert</h2>
            {{-- Phrase d'invitation à cliquer --}}
            <p class="text-center sous-titre-section mb-5 apparition">Cliquez sur une étape pour comprendre son rôle.</p>
            {{-- Rangée de boutons reliés par des flèches --}}
            <div class="pipeline apparition">
                {{-- Étape 1 : sélectionnée au départ (active) ; data-titre et data-texte sont lus par le JavaScript --}}
                <button type="button" class="etape-moteur active" data-titre="Vos réponses" data-texte="Vos réponses au questionnaire sont transformées en caractéristiques : données identifiées, résultat attendu, opérations choisies.">Vos réponses</button>
                {{-- Flèche entre deux étapes --}}
                <span class="fleche-moteur">→</span>
                {{-- Étape 2 --}}
                <button type="button" class="etape-moteur" data-titre="Base de faits" data-texte="Les connaissances du système : catégories de problèmes et caractéristiques typiques, avec l'origine de chaque connaissance.">Base de faits</button>
                {{-- Flèche --}}
                <span class="fleche-moteur">→</span>
                {{-- Étape 3 --}}
                <button type="button" class="etape-moteur" data-titre="Base de règles" data-texte="Des règles du type SI… ALORS… écrites explicitement. Chacune est justifiée et peut être testée.">Base de règles</button>
                {{-- Flèche --}}
                <span class="fleche-moteur">→</span>
                {{-- Étape 4 --}}
                <button type="button" class="etape-moteur" data-titre="Moteur d'inférence" data-texte="Il applique les règles aux faits observés et mesure le degré de correspondance avec chaque catégorie de problème.">Moteur d'inférence</button>
                {{-- Flèche --}}
                <span class="fleche-moteur">→</span>
                {{-- Étape 5 --}}
                <button type="button" class="etape-moteur" data-titre="Conseils" data-texte="Le résultat est expliqué : ce que vous avez bien identifié, ce qui manque, et un indice pour progresser.">Conseils</button>
            {{-- Ferme la rangée --}}
            </div>
            {{-- Panneau d'explication, centré et de largeur limitée --}}
            <div class="panneau-etape mx-auto mt-4 apparition" style="max-width: 720px;" aria-live="polite">
                {{-- Titre de l'étape sélectionnée, modifié par le JavaScript --}}
                <h3 class="h5 text-primary" id="titreEtape">Vos réponses</h3>
                {{-- Explication de l'étape sélectionnée, modifiée par le JavaScript --}}
                <p class="mb-0" id="texteEtape">Vos réponses au questionnaire sont transformées en caractéristiques : données identifiées, résultat attendu, opérations choisies.</p>
            {{-- Ferme le panneau --}}
            </div>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme la section --}}
    </section>

    {{-- Section de démonstration, sur fond clair --}}
    <section class="py-5 section-claire" id="demo">
        {{-- Centre le contenu --}}
        <div class="container py-4">
            {{-- Titre de la section --}}
            <h2 class="text-center titre-section apparition">Essayez une mini-démonstration</h2>
            {{-- Avertissement honnête : ce n'est pas l'analyse réelle --}}
            <p class="text-center sous-titre-section mb-5 apparition">Démonstration simplifiée à titre d'illustration : l'analyse réelle utilisera les huit questions et les règles du système.</p>
            {{-- Zone blanche centrée de largeur limitée --}}
            <div class="zone-demo mx-auto apparition" style="max-width: 720px;">
                {{-- Étiquette de la liste déroulante (le « for » la relie à la liste) --}}
                <label for="choixResultat" class="form-label fw-semibold">Question 5 : le résultat à obtenir est…</label>
                {{-- Liste déroulante ; chaque option a une valeur lue par le JavaScript --}}
                <select id="choixResultat" class="form-select mb-4">
                    {{-- Option de départ : le système n'a pas assez d'informations --}}
                    <option value="inconnu" selected>Je ne sais pas</option>
                    {{-- Option : résultat obtenu par un calcul --}}
                    <option value="calcul">un nombre obtenu par un calcul</option>
                    {{-- Option : résultat qui est une des valeurs de départ --}}
                    <option value="valeur">une des valeurs de départ</option>
                    {{-- Option : résultat qui dépend d'une condition --}}
                    <option value="condition">une réponse selon une condition</option>
                    {{-- Option : résultat qui est un nombre d'éléments --}}
                    <option value="combien">un nombre qui dit combien il y en a</option>
                {{-- Ferme la liste déroulante --}}
                </select>
                {{-- Zone où le JavaScript affiche la réponse du « système » ; aria-live annonce les changements aux lecteurs d'écran --}}
                <div id="sortieDemo" class="resultat-demo" aria-live="polite">
                    {{-- Texte initial, remplacé dès que l'utilisateur change son choix --}}
                    <p class="mb-2">Résultat : non renseigné.</p>
                    {{-- Hypothèse initiale --}}
                    <p class="mb-2">Le système ne dispose pas d'assez d'informations pour conclure.</p>
                    {{-- Indice initial, mis en gras --}}
                    <p class="mb-0 fw-semibold">Indice : relis l'énoncé et demande-toi ce que tu dois afficher à la fin.</p>
                {{-- Ferme la zone de réponse --}}
                </div>
            {{-- Ferme la zone de démonstration --}}
            </div>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme la section --}}
    </section>

    {{-- Section « Pour qui ? », sur fond clair --}}
    <section class="py-5 section-claire" id="public">
        {{-- Centre le contenu --}}
        <div class="container py-4">
            {{-- Titre de la section --}}
            <h2 class="text-center titre-section mb-5 apparition">Pour qui ?</h2>
            {{-- Ligne de 3 cartes --}}
            <div class="row g-4">
                {{-- Colonne 1 --}}
                <div class="col-12 col-md-4 apparition">
                    {{-- Carte --}}
                    <div class="card carte-public">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Titre --}}
                            <h3 class="h5">Élèves et étudiants</h3>
                            {{-- Description --}}
                            <p class="mb-0 text-secondary">Prendre conscience de la façon dont on aborde un problème et apprendre à mieux l'analyser avant d'écrire un algorithme.</p>
                        {{-- Ferme l'intérieur --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 1 --}}
                </div>
                {{-- Colonne 2 --}}
                <div class="col-12 col-md-4 apparition">
                    {{-- Carte --}}
                    <div class="card carte-public">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Titre --}}
                            <h3 class="h5">Enseignants</h3>
                            {{-- Description --}}
                            <p class="mb-0 text-secondary">Repérer les difficultés d'analyse les plus fréquentes dans un groupe pour adapter son accompagnement.</p>
                        {{-- Ferme l'intérieur --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 2 --}}
                </div>
                {{-- Colonne 3 --}}
                <div class="col-12 col-md-4 apparition">
                    {{-- Carte --}}
                    <div class="card carte-public">
                        {{-- Intérieur de la carte --}}
                        <div class="card-body p-4">
                            {{-- Titre --}}
                            <h3 class="h5">Administrateur</h3>
                            {{-- Description --}}
                            <p class="mb-0 text-secondary">Gérer les catégories, les questions et les règles, et suivre l'évolution de la base de connaissances.</p>
                            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm mt-3">Accès administrateur</a>
                        {{-- Ferme l'intérieur --}}
                        </div>
                    {{-- Ferme la carte --}}
                    </div>
                {{-- Ferme la colonne 3 --}}
                </div>
            {{-- Ferme la ligne --}}
            </div>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme la section --}}
    </section>

    {{-- Section des questions fréquentes --}}
    <section class="py-5" id="faq">
        {{-- Conteneur centré de largeur limitée --}}
        <div class="container py-4" style="max-width: 800px;">
            {{-- Titre de la section --}}
            <h2 class="text-center titre-section mb-5 apparition">Questions fréquentes</h2>
            {{-- Accordéon Bootstrap : les réponses se déplient au clic --}}
            <div class="accordion apparition" id="accordeonFaq">

                {{-- Premier élément de l'accordéon --}}
                <div class="accordion-item">
                    {{-- Titre cliquable du premier élément --}}
                    <h3 class="accordion-header">
                        {{-- Bouton qui déplie le contenu ; data-bs-target désigne la zone à déplier --}}
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">Est-ce une IA comme ChatGPT ?</button>
                    {{-- Ferme le titre --}}
                    </h3>
                    {{-- Zone dépliable ; « show » = ouverte au départ --}}
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#accordeonFaq">
                        {{-- Texte de la réponse --}}
                        <div class="accordion-body">Non. Le système n'utilise aucune IA externe : il repose sur une base de faits, des règles écrites explicitement et un moteur d'inférence. Chaque conclusion peut être expliquée.</div>
                    {{-- Ferme la zone dépliable --}}
                    </div>
                {{-- Ferme le premier élément --}}
                </div>

                {{-- Deuxième élément de l'accordéon --}}
                <div class="accordion-item">
                    {{-- Titre cliquable --}}
                    <h3 class="accordion-header">
                        {{-- Bouton ; « collapsed » = fermé au départ --}}
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">Le système lit-il mes pensées ?</button>
                    {{-- Ferme le titre --}}
                    </h3>
                    {{-- Zone dépliable, fermée au départ --}}
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#accordeonFaq">
                        {{-- Texte de la réponse --}}
                        <div class="accordion-body">Non. Il analyse seulement ce que vous déclarez : vos réponses, vos choix et les étapes que vous indiquez. Une réponse imprécise est signalée comme telle, elle n'est pas considérée comme une erreur.</div>
                    {{-- Ferme la zone dépliable --}}
                    </div>
                {{-- Ferme le deuxième élément --}}
                </div>

                {{-- Troisième élément de l'accordéon --}}
                <div class="accordion-item">
                    {{-- Titre cliquable --}}
                    <h3 class="accordion-header">
                        {{-- Bouton, fermé au départ --}}
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">Le résultat est-il toujours certain ?</button>
                    {{-- Ferme le titre --}}
                    </h3>
                    {{-- Zone dépliable, fermée au départ --}}
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#accordeonFaq">
                        {{-- Texte de la réponse --}}
                        <div class="accordion-body">Non. Le système propose un type de problème compatible avec vos réponses, avec un degré de correspondance. Quand les informations sont insuffisantes, il le dit plutôt que de deviner.</div>
                    {{-- Ferme la zone dépliable --}}
                    </div>
                {{-- Ferme le troisième élément --}}
                </div>

            {{-- Ferme l'accordéon --}}
            </div>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme la section --}}
    </section>

    {{-- Appel à l'action de fin de page ; text-center centre le texte --}}
    <section class="section-cta py-5 text-center">
        {{-- Centre le contenu --}}
        <div class="container py-3">
            {{-- Titre d'invitation --}}
            <h2 class="fw-bold">Prêt à analyser votre démarche ?</h2>
            {{-- Phrase d'encouragement --}}
            <p class="lead mb-4">Quelques questions suffisent pour commencer.</p>
            <a href="{{ route('analyse.create') }}" class="btn bouton-principal btn-lg">Démarrer une analyse</a>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme la section --}}
    </section>

    <div class="action-mobile">
        <a href="{{ route('analyse.create') }}" class="btn bouton-principal">Démarrer une analyse <span aria-hidden="true">→</span></a>
    </div>

    {{-- Barre de progression de lecture : le JavaScript règle sa largeur --}}
    <div id="barreProgression" class="barre-progression"></div>
    {{-- Bouton rond pour remonter en haut de la page --}}
    <button id="boutonHaut" class="bouton-haut" type="button" aria-label="Revenir en haut de la page">↑</button>

    {{-- Pied de page --}}
    <footer class="pied-page py-4">
        {{-- Centre le texte --}}
        <div class="container text-center">
            {{-- Mention du projet --}}
            <small>Projet de fin d'études de licence en informatique · Système expert d'analyse des démarches algorithmiques</small>
        {{-- Ferme le conteneur --}}
        </div>
    {{-- Ferme le pied de page --}}
    </footer>

    {{-- Charge le JavaScript de Bootstrap (menu hamburger et accordéon) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    {{-- Charge notre JavaScript (animations et démonstration) --}}
    <script src="{{ asset('js/accueil.js') }}"></script>
{{-- Ferme le corps --}}
</body>
{{-- Ferme la page HTML --}}
</html>