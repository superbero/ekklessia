<?php
// Configuration du pont SSO vers SetlyMusic.
// Hors de public/, jamais versionné (secret partagé).

return [
    'url_base'         => 'http://host.docker.internal:9000',  // dev (Docker)
    // 'url_base'      => 'http://localhost:9000',           // dev (MAMP)
    // 'url_base'      => 'https://setlymusic.fr',           // prod
    'sso_secret'       => 'caa6ac95d1dd9554be522260496d08f63feca81f5b3ca90d70efc01557e2179f',
    'sync_secret'      => '71543cf73e87ea8326baafbc27c4fe990c70d7f90f9b0460ba851095722e56a8',
    'duree_jeton'      => 60,       // secondes
    'creer_si_absent'  => true,     // créer le compte Setly si l'email n'existe pas
    'page_par_defaut'  => '/evenements.php',
    'communaute_code'  => '22YWJ3',
];
