<?php
// ============================================================
// Brique Calendrier : les événements de l'église et les cultes.
//
// Brique « commune » : elle n'est cochée dans aucun module, elle sert à
// tous les membres validés (décision du plan). Ses pages sont donc des
// pages communes :
//   /calendrier            le calendrier, en mois (grille) ou en liste
//   /calendrier/evenement  créer, modifier, supprimer un événement (admins)
//   /calendrier/agenda     le lien d'agenda personnel (?jeton=…), lu par le
//                          téléphone sans connexion : le jeton secret suffit
//
// Les cultes n'y sont pas saisis : le Planning les y met lui-même
// (prise « calendrier »). Le Calendrier ne connaît pas le Planning.
// ============================================================

return [
    'nom'     => 'Calendrier',
    'commune' => true,
    'pages'   => [],
    'pages_communes' => [
        'calendrier' => [
            'fichier' => 'index',
            'acces'   => 'membre',
            'menu'    => ['titre' => 'Calendrier', 'icone' => 'calendrier'],
        ],
        'calendrier/evenement' => ['fichier' => 'evenement', 'acces' => 'admin'],
        'calendrier/agenda'    => ['fichier' => 'agenda',    'acces' => 'public'],
    ],
    'prises' => [
        // « Prochains événements » sur le Tableau de bord (décision du plan)
        'tableau_de_bord' => 'calendrier_bloc_tableau_de_bord',
        // Les événements cochés « Afficher sur le site », sur l'accueil du site public
        'evenements_publics' => 'calendrier_evenements_publics',
    ],
];
