<?php
// MODÈLE : copier ce fichier en config/setlymusic.php et remplir les vraies valeurs.
// config/setlymusic.php est exclu de GitHub (.gitignore) : il contient un secret partagé.
// Ce fichier configure le pont SSO entre Ekklesia et SetlyMusic.

return [
    // Adresse de base de SetlyMusic (http en dev, https en prod)
    'url_base'         => 'http://localhost:9000',           // dev
    // 'url_base'      => 'https://setlymusic.fr',           // prod

    // Secret partagé pour signer les jetons SSO (Ekklesia → SetlyMusic).
    // Doit être identique des deux côtés. Générer une chaîne aléatoire de 64 caractères.
    'sso_secret'       => 'CHANGER_CE_SECRET_64_CARACTERES_ALEATOIRES',

    // Secret partagé pour protéger l'API de synchronisation des données d'équipe
    // (SetlyMusic appelle /api/setly avec ce jeton dans l'en-tête X-Sync-Token).
    'sync_secret'      => 'CHANGER_CE_SECRET_64_CARACTERES_ALEATOIRES',

    // Durée de validité d'un jeton SSO, en secondes (60 = 1 minute).
    'duree_jeton'      => 60,

    // Créer automatiquement le compte Setly si l'email n'existe pas encore.
    'creer_si_absent'  => true,

    // Page ouverte par défaut après la connexion SSO côté SetlyMusic.
    'page_par_defaut'  => '/evenements.php',

    // Code de la communauté SetlyMusic (utilisé lors de la création de compte).
    'communaute_code'  => 'CHANGER_LE_CODE_COMMUNAUTE',
];
