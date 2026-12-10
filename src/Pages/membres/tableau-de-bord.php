<?php
declare(strict_types=1);

// Tableau de bord : la page d'accueil d'Ekklesia après connexion.
// $membre est fourni par le gardien, qui a déjà vérifié les droits.
//
// Deux blocs distincts pour le portail :
//   - « Mes services » : la porte d'entrée (Setly pour Louange, le module pour les autres).
//   - « Mes fichiers » : l'accès direct au dossier Fichiers de chaque service.

$mes_modules = array_filter(mes_modules($membre), fn($m) => $m['type'] !== 'administration');

$mes_services = [];
$mes_fichiers = [];

foreach ($mes_modules as $module) {
    // 1. Destination principale du service (Setly si lien externe, sinon /m/slug)
    $mes_services[] = [
        'nom'         => $module['nom'],
        'type'        => $module['type'],
        'slug'        => $module['slug'],
        'role'        => $module['role'],
        'destination' => destination_module($module),
    ];

    // 2. Accès direct aux fichiers du service
    // On vérifie que la brique 'fichiers' est bien active pour ce module.
    if (brique_active($module, 'fichiers')) {
        $mes_fichiers[] = [
            'nom'  => $module['nom'],
            'type' => $module['type'],
            'url'  => url_module($module['slug'], 'fichiers'),
        ];
    }
}

// Demandes en attente pour ce membre (admins et responsables de services)
$demandes_en_attente = [];
if (est_admin($membre) || services_geres_par($membre) !== []) {
    $demandes_en_attente = demandes_a_traiter($membre);
}

afficher_page('Tableau de bord', 'membres/tableau-de-bord', [
    'membre'                => $membre,
    'mes_services'          => $mes_services,
    'mes_fichiers'          => $mes_fichiers,
    'blocs'                 => contributions('tableau_de_bord', $membre),
    'demandes_en_attente'   => $demandes_en_attente,
]);
