<?php

namespace App\ExpertSystem;

class OperationsCatalog
{
    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return [
            'read' => 'Lire les informations de départ',
            'add' => 'Additionner',
            'subtract' => 'Soustraire',
            'multiply' => 'Multiplier',
            'divide' => 'Diviser',
            'remainder' => 'Trouver ce qui reste après une division (ex. 7 divisé par 2 : il reste 1)',
            'compare' => 'Comparer des nombres (lequel est le plus grand ?)',
            'store' => 'Garder un chiffre de côté pour le réutiliser plus tard',
            'count' => 'Compter combien il y en a',
            'condition' => 'Vérifier si quelque chose est vrai (ex. une note supérieure à 10)',
            'repeat' => 'Refaire la même chose pour chaque nombre ou chaque élément',
            'search' => 'Chercher un nombre dans une liste',
            'display' => 'Afficher le résultat',
            'other' => 'Autre opération',
            'unknown' => 'Je ne sais pas',
        ];
    }

    public function label(string $key): string
    {
        return $this->all()[$key] ?? $key;
    }
}
