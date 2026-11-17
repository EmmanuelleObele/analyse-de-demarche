# Analyse de démarche

Application web d'analyse des démarches algorithmiques.

## Présentation

Ce projet a pour objectif d'analyser les méthodes de raisonnement et de résolution de problèmes à travers un questionnaire guidé.

L'application utilise un système expert pour analyser les réponses et produire un bilan personnalisé.

## Technologies utilisées

- Laravel
- PHP
- SQLite
- HTML
- CSS
- JavaScript

## Installation

1. Cloner le dépôt GitHub.
2. Installer les dépendances :

   composer install

3. Copier le fichier d'environnement :

   cp .env.example .env

4. Générer la clé :

   php artisan key:generate

5. Exécuter les migrations :

   php artisan migrate --seed

6. Lancer le serveur :

   php artisan serve