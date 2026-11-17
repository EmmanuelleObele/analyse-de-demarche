<?php // Début d'un fichier PHP : tout ce qui suit est du code PHP

namespace App\Http\Controllers; // Range ce fichier dans le « dossier logique » des contrôleurs de Laravel

use Illuminate\Contracts\View\View; // Importe le type « View » (une page) pour pouvoir l'indiquer plus bas

class AccueilController extends Controller // Crée notre contrôleur, qui hérite des fonctions de base de Laravel
{
    public function index(): View // Une méthode (action) nommée « index » ; elle renverra une page (View)
    {
        return view('accueil'); // Demande à Laravel d'afficher la vue « resources/views/accueil.blade.php »
    } // Fin de la méthode index
} // Fin de la classe AccueilController