<?php
// ============================================================
// Brique Planning : qui sert à quel poste, à quel culte.
//
//   ''        le planning de l'équipe, par culte (tous les membres le voient)
//   'culte'   organiser un culte : affecter les membres aux postes
//             (?id=12 ; responsables du service et admins)
//   'equipe'  qui sait tenir quel poste, comme dans Setly (responsables et admins)
//   'postes'  le catalogue de postes du module (responsables et admins)
//   et, hors des modules : Mon compte › Mes indisponibilités
//
// Les cultes du dimanche se créent tout seuls : pas de page pour en créer
// (décision de Shirel). Rôle et poste, c'est la même chose : les postes
// que chacun sait tenir s'affichent à côté de son nom dans Membres.
//
// Le niveau 'responsable' laisse passer les admins ; dans un groupe,
// qui n'a pas de responsable, seulement eux.

// ============================================================

return [
    'nom'        => 'Planning',
    'pages'      => [
        ''        => ['fichier' => 'index',   'niveau' => 'membre'],
        'culte'   => ['fichier' => 'culte',   'niveau' => 'responsable'],
        'equipe'  => ['fichier' => 'equipe',  'niveau' => 'responsable'],
        'postes'  => ['fichier' => 'postes',  'niveau' => 'responsable'],
    ],
    // Une page hors des modules : les indisponibilités se déclarent une seule
    // fois pour tous ses services, dans Mon compte (décision du plan).
    // Visible seulement pour qui fait partie d'un service qui utilise le Planning.
    'pages_communes' => [
        'mon-compte/indisponibilites' => [
            'fichier'       => 'indisponibilites',
            'acces'         => 'membre',
            'onglet_compte' => 'Mes indisponibilités',
            'visible'       => 'planning_indisponibilites_visible',
        ],
        // Données d'équipe pour Setly (membres, chefs, compétences). Protégé
        // par un secret partagé : Setly les récupère pour tenir son cache à jour.
        'api/setly' => [
            'fichier' => 'api-setly',
            'acces'   => 'public',
        ],
    ],
    'prises'     => [
        // « Mes prochains services », tous services confondus, sur le Tableau de bord
        'tableau_de_bord'    => 'planning_bloc_tableau_de_bord',
        // Les postes que chacun sait tenir, à côté de son nom dans la liste des Membres
        'etiquettes_membres' => 'planning_etiquettes_membres',
        // Les cultes, dans le Calendrier (et ceux où l'on sert, dans son agenda personnel)
        'calendrier'         => 'planning_elements_calendrier',
        // Les postes du module, et ceux qu'une personne tient un jour donné
        // (ex. la brique Enfants : quel groupe un moniteur peut appeler)
        'postes_du_module'   => 'planning_postes_du_module',
        'postes_tenus'       => 'planning_postes_tenus',
    ],
    'evenements' => [
        // Quelqu'un quitte le module : ses services à venir dans ce module sont libérés
        'membre_quitte_module' => 'planning_quand_quitte_module',
    ],
];
