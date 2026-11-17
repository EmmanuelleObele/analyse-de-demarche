// Second bloc, indépendant du premier : attend aussi que la page soit chargée
document.addEventListener('DOMContentLoaded', function () {

    // ----- 1. Barre de progression et bouton « retour en haut » -----
    const barreProgression = document.getElementById('barreProgression'); // Récupère la barre colorée du haut
    const boutonHaut = document.getElementById('boutonHaut'); // Récupère le bouton rond du bas

    window.addEventListener('scroll', function () { // À chaque défilement de la page...
        const hauteurTotale = document.documentElement.scrollHeight - window.innerHeight; // ...calcule la distance totale défilable
        const part = hauteurTotale > 0 ? (window.scrollY / hauteurTotale) * 100 : 0; // ...calcule le pourcentage déjà lu
        if (barreProgression) { // Si la barre existe dans la page...
            barreProgression.style.width = part + '%'; // ...règle sa largeur sur ce pourcentage
        }
        if (boutonHaut) { // Si le bouton existe dans la page...
            boutonHaut.classList.toggle('visible', window.scrollY > 400); // ...l'affiche après 400 pixels de défilement
        }
    });

    if (boutonHaut) { // Si le bouton existe...
        boutonHaut.addEventListener('click', function () { // ...au clic...
            window.scrollTo({ top: 0, behavior: 'smooth' }); // ...remonte en haut en douceur
        });
    }

    // ----- 2. Apparition des sections au défilement -----
    const elementsApparition = document.querySelectorAll('.apparition');

    if ('IntersectionObserver' in window) {
        const guetteurApparitions = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
                if (entree.isIntersecting) {
                    entree.target.classList.add('visible');
                    guetteurApparitions.unobserve(entree.target);
                }
            });
        }, { threshold: 0.1 });

        document.documentElement.classList.add('animations-apparition');
        elementsApparition.forEach(function (element) {
            guetteurApparitions.observe(element);
        });
    } else {
        elementsApparition.forEach(function (element) {
            element.classList.add('visible');
        });
    }

    // ----- 3. Compteurs animés -----
    function animerCompteur(element) { // Fonction qui fait « monter » un chiffre de 0 à sa valeur finale
        const cible = parseInt(element.dataset.cible, 10); // Lit la valeur finale dans l'attribut data-cible
        const duree = 1200; // Durée de l'animation : 1,2 seconde
        const debut = performance.now(); // Note l'instant de départ

        function pas(maintenant) { // Fonction appelée à chaque image de l'animation
            const progres = Math.min((maintenant - debut) / duree, 1); // Avancement entre 0 et 1
            element.textContent = Math.round(progres * cible); // Affiche le chiffre intermédiaire
            if (progres < 1) { // Tant que l'animation n'est pas terminée...
                requestAnimationFrame(pas); // ...demande l'image suivante
            }
        }
        requestAnimationFrame(pas); // Lance la première image
    }

    if ('IntersectionObserver' in window) {
        const guetteurCompteurs = new IntersectionObserver(function (entrees) { // Guetteur qui surveille l'arrivée des chiffres à l'écran
            entrees.forEach(function (entree) { // Pour chaque élément surveillé...
                if (entree.isIntersecting) { // ...s'il devient visible
                    animerCompteur(entree.target); // ...on lance son animation
                    guetteurCompteurs.unobserve(entree.target); // ...et on arrête de le surveiller
                }
            });
        }, { threshold: 0.6 }); // Il doit être visible à 60 % pour démarrer

        document.querySelectorAll('.compteur').forEach(function (compteur) { // Pour chaque chiffre de la page...
            guetteurCompteurs.observe(compteur); // ...on demande au guetteur de le surveiller
        });
    } else {
        document.querySelectorAll('.compteur').forEach(animerCompteur);
    }

    // ----- 4. Schéma interactif du système expert -----
    const boutonsEtapes = document.querySelectorAll('.etape-moteur'); // Récupère les boutons des étapes
    const titreEtape = document.getElementById('titreEtape'); // Récupère le titre du panneau d'explication
    const texteEtape = document.getElementById('texteEtape'); // Récupère le texte du panneau d'explication

    boutonsEtapes.forEach(function (bouton) { // Pour chaque bouton d'étape...
        bouton.addEventListener('click', function () { // ...au clic...
            boutonsEtapes.forEach(function (autre) { // ...on retire la sélection de tous les boutons
                autre.classList.remove('active'); // Retire la classe de sélection
            });
            bouton.classList.add('active'); // ...puis on sélectionne le bouton cliqué
            titreEtape.textContent = bouton.dataset.titre; // ...on affiche son titre dans le panneau
            texteEtape.textContent = bouton.dataset.texte; // ...et son explication
        });
    });
});