<?php
// Réglages généraux de la plateforme.

return [
    'nom'   => 'Ekklesia',
    'url'   => 'https://eglisedereveil.fr',

    // true pendant qu'on construit : les erreurs s'affichent à l'écran.
    // À passer à false quand les membres commencent à utiliser le site,
    // sinon un visiteur pourrait voir des détails techniques en cas de bug.
    'debug' => false,

    // Les cultes du dimanche sont créés tout seuls par le Planning : le
    // dimanche qui arrive et les suivants ('a_l_avance'), pour que les
    // responsables puissent préparer leur planning un mois à l'avance.
    // 'debut' et 'fin' : les horaires du culte, affichés.
    // 'historique' : l'heure à partir de laquelle un culte du jour passe dans
    // les cultes passés (un culte qui finit plus tard bascule à sa vraie fin).
    'culte_dimanche' => [
        'titre'      => 'Culte',
        'debut'      => '08:00',
        'fin'        => '12:30',
        'historique' => '20:00',
        'a_l_avance' => 4,
    ],

    // Les soirées louange ne peuvent être créées que par les responsables
    // de ce service (son adresse : /m/louange) et par les admins.
    'service_louange' => 'louange',

    // Setly Music, l'ancien site de la Louange, garde ses chants jusqu'à la
    // bascule (étape 15, reportée) : l'onglet « Setly Music » de la Louange y mène.
    // 'setly_adresse' => 'https://setlymusic.fr/evenements.php',
    'setly_adresse' => 'http://localhost:9000/evenements.php',

    // L'église, telle qu'elle apparaît en haut des documents imprimés
    // (brique Documents types). Changer ici, jamais dans le code.
    'eglise' => [
        'nom'     => 'Église de Réveil',
        // Dans une phrase : « organisée par l'Église de Réveil »
        'nom_dans_une_phrase' => 'l\'Église de Réveil',
        'ville'   => 'Beauvais',
        'adresse' => '30-32 rue Bossuet',
        'code_postal_ville' => '60000 Beauvais',
        'email'   => 'eglisereveilbeauvais@gmail.com',

        // Pour les mentions légales et la page confidentialité (RGPD).
        // Ce qui commence par « À compléter » s'affiche en couleur sur le site :
        // à remplir avant la mise en ligne.
        'nom_officiel'          => 'Église évangélique de Réveil de Beauvais',
        // Le régime inscrit au registre officiel des associations (data.gouv.fr)
        'forme_juridique'       => 'Association régie par la loi du 1er juillet 1901',
        'numero'                => 'RNA W601001819 · SIREN 349 766 717',
        'directeur_publication' => 'David Renaud, président de l\'association',
        // L'adresse où demander à voir, corriger ou effacer ses données
        'email_donnees'         => 'contact@eglisedereveil.fr',
    ],

    // Le site public (accueil, blog).
    // 'visible_sur_google' : false tant que le site n'est pas lancé officiellement
    // (les moteurs de recherche ne l'affichent pas). À passer à true le jour J.
    'site_public' => [
        'visible_sur_google' => false,
    ],

    // Le module qui écrit le blog de l'église (son adresse : /m/media).
    // La brique Publications ne peut être cochée que là.
    'service_publications' => 'media',
];
