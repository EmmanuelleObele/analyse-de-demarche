<?php

// Début d'un fichier PHP

use App\Http\Controllers\AccueilController; // Contrôleur de la page d'accueil
use App\Http\Controllers\KnowledgeAdminAuthController; // Contrôleur de la connexion administrateur
use App\Http\Controllers\KnowledgeBaseController; // Contrôleur de la base de connaissances
use App\Http\Controllers\ProfileController; // Contrôleur du profil (fourni par Breeze)
use App\Http\Controllers\QuestionnaireController; // Contrôleur du questionnaire
use Illuminate\Support\Facades\Route; // Outil qui sert à déclarer les adresses du site

// ----- Pages publiques -----
Route::get('/', [AccueilController::class, 'index'])->name('accueil'); // Adresse « / » : affiche l'accueil

Route::get('/analyse', [QuestionnaireController::class, 'create'])->name('analyse.create'); // Affiche le questionnaire
Route::post('/analyse', [QuestionnaireController::class, 'store'])->name('analyse.store'); // Reçoit les réponses envoyées
Route::get('/analyse/{analysisSession}', [QuestionnaireController::class, 'show'])->name('analyse.show'); // Affiche le résultat privé de l'analyse désignée par son UUID

// ----- Connexion de l'administrateur -----
Route::get('/gestion/connexion', [KnowledgeAdminAuthController::class, 'create'])->name('gestion.connexion'); // Affiche le formulaire de connexion
Route::post('/gestion/connexion', [KnowledgeAdminAuthController::class, 'store'])->middleware('throttle:admin-login')->name('gestion.connexion.store'); // Reçoit les identifiants avec limitation des tentatives

// ----- Administration de la base de connaissances (réservée aux comptes autorisés) -----
Route::middleware(['auth', 'can:manage-knowledge-base']) // Deux vérifications : être connecté, et avoir le droit de gérer la base
    ->prefix('connaissances') // Toutes les adresses de ce groupe commencent par /connaissances
    ->name('connaissances.') // Tous les noms de ce groupe commencent par « connaissances. »
    ->group(function () { // Début du groupe de routes
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index'); // Tableau de bord de la base
        Route::post('/observations/{candidateFact}/valider', [KnowledgeBaseController::class, 'approve'])->name('observations.valider'); // Valide un fait candidat
        Route::post('/observations/{candidateFact}/rejeter', [KnowledgeBaseController::class, 'reject'])->name('observations.rejeter'); // Rejette un fait candidat
        Route::post('/regles/{inferenceRule}/activer', [KnowledgeBaseController::class, 'toggleRule'])->name('regles.activer'); // Active ou désactive une règle
        Route::post('/deconnexion', [KnowledgeAdminAuthController::class, 'destroy'])->name('deconnexion'); // Déconnecte l'administrateur
    }); // Fin du groupe

// ----- Pages fournies par Breeze (conservées) -----
Route::get('/dashboard', function () { // Adresse /dashboard
    return view('dashboard'); // Affiche la vue « dashboard »
})->middleware(['auth', 'verified'])->name('dashboard'); // Réservée aux comptes connectés et vérifiés

Route::middleware('auth')->group(function () { // Groupe réservé aux comptes connectés
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit'); // Affiche le profil
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update'); // Modifie le profil
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy'); // Supprime le compte
}); // Fin du groupe

require __DIR__.'/auth.php'; // Charge les routes de connexion, d'inscription et de mot de passe
