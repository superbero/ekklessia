<?php
// ============================================================
// Pages communes (hors modules) : URL → fichier + qui peut y entrer.
// Le gardien n'ouvre QUE les pages listées ici.
//
// 'acces' :
//   'public'     → tout le monde, même sans compte
//   'connecte'   → connecté, même si le compte attend sa validation
//   'membre'     → membre connecté et validé
//   'admin'      → admin uniquement
//   'test_local' → uniquement sur le Mac de développement, en mode debug
// 'fichier' : chemin dans src/Pages/, sans .php
// Adresse finissant par « /* » (ex. 'blog/*') : le dernier morceau est libre
//             et arrive dans la page sous le nom $parametre.
// 'menu'    : (facultatif) la page apparaît dans le menu avec ce titre et cette icône.
//             Ajouter une page ici avec 'menu' suffit à la faire apparaître :
//             le menu n'est jamais écrit à la main.
// ============================================================

return [
    ''                   => ['fichier' => 'public/accueil',      'acces' => 'public'],
    // Les autres pages du site public (le blog vient de la brique Publications)
    'qui-sommes-nous'    => ['fichier' => 'public/qui-sommes-nous', 'acces' => 'public'],
    'vie-de-l-eglise'    => ['fichier' => 'public/vie-de-l-eglise', 'acces' => 'public'],
    'mentions-legales'   => ['fichier' => 'public/mentions-legales', 'acces' => 'public'],
    'confidentialite'    => ['fichier' => 'public/confidentialite',  'acces' => 'public'],
    'connexion'          => ['fichier' => 'public/connexion',    'acces' => 'public'],
    'inscription'        => ['fichier' => 'public/inscription',  'acces' => 'public'],
    'mot-de-passe-oublie'  => ['fichier' => 'public/mot-de-passe-oublie',  'acces' => 'public'],
    'nouveau-mot-de-passe' => ['fichier' => 'public/nouveau-mot-de-passe', 'acces' => 'public'],
    'deconnexion'        => ['fichier' => 'membres/deconnexion', 'acces' => 'connecte'],
    'sso/setly' => ['fichier' => 'membres/sso-setly', 'acces' => 'membre'],
    // 'sso/setly'          => ['fichier' => 'membres/sso-setly', 'acces' => 'membre'],

    // ... (au-dessous, les routes existantes)

    'tableau-de-bord'    => [
        'fichier' => 'membres/tableau-de-bord',
        'acces'   => 'membre',
        'menu'    => ['titre' => 'Tableau de bord', 'icone' => 'maison'],
    ],
    'mon-compte'         => [
        'fichier' => 'membres/mon-compte',
        'acces'   => 'membre',
        'menu'    => ['titre' => 'Mon compte', 'icone' => 'compte'],
    ],
    'mon-compte/modules' => ['fichier' => 'membres/mes-modules', 'acces' => 'membre'],

    // Passer les migrations de la base (noyau et briques). Pas dans le menu :
    // c'est un outil ponctuel, qu'on ouvre en tapant l'adresse.
    'migrations'         => ['fichier' => 'admin/migrations', 'acces' => 'admin'],
    // Les emails enregistrés au lieu d'être envoyés (mode « fichier », sur le Mac)
    'emails'             => ['fichier' => 'admin/emails', 'acces' => 'admin'],
    // Lancer le robot à la main (en ligne, la tâche planifiée d'Infomaniak le fait)
    'robot'              => ['fichier' => 'admin/robot', 'acces' => 'admin'],

    // Webhook SetlyMusic → Ekklesia : appels serveur-à-serveur (pas de CSRF,
    // authentification par l'en-tête X-Sync-Token dans la page elle-même).
    'webhook/setly'      => ['fichier' => 'admin/webhook-setly', 'acces' => 'public', 'csrf' => false],

    // Import chants Setly → Ekklesia (admins uniquement).
    // Nécessite de déposer le dump SQL dans /tmp/setly_chants_dump.sql
    // depuis le conteneur Setly.
    'import/setly-chants'  => ['fichier' => 'admin/import-setly-chants', 'acces' => 'admin'],

    // Notifications WhatsApp pour le planning (responsables du module).
    'planning/whatsapp'    => ['fichier' => 'planning/whatsapp', 'acces' => 'membre', 'brique' => 'planning'],
];
