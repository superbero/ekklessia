<?php
declare(strict_types=1);

// ============================================================
// Membres du module.
// Tous les membres voient la liste (prénom, nom, postes).
// Ceux qui gèrent le module (ses responsables et les admins ; pour un
// groupe, les admins seulement) voient en plus les demandes en attente,
// et peuvent retirer quelqu'un.
// ============================================================

// Administration : personne n'y est inscrit, on montre les admins et les responsables
if ($module['type'] === 'administration') {
    afficher_page_brique('Membres', 'administration', [
        'personnes' => membres_liste_administration(),
    ]);
    return;
}

$module_id = (int) $module['id'];
$adresse = url_module($module['slug'], 'membres');
$gestion = peut_gerer_membres($membre, $module);
$action = champ('action');
$cible = (int) champ('membre_id');

if ($action !== '') {
    if (!$gestion) {
        page_erreur(403);
    }

    $resultat = match ($action) {
        'accepter_demande' => decider_demande($membre, $module_id, $cible, true),
        'refuser_demande'  => decider_demande($membre, $module_id, $cible, false),
        'retirer'          => retirer_du_module($membre, $module, $cible),
        default            => 'Action inconnue.',
    };

    $succes = [
        'accepter_demande' => 'Demande acceptée : la personne fait maintenant partie du module.',
        'refuser_demande'  => 'Demande refusée. La personne pourra redemander plus tard.',
        'retirer'          => 'La personne a été retirée du module. Elle pourra redemander à le rejoindre.',
    ];
    message_flash($resultat === true ? $succes[$action] : $resultat, $resultat === true ? 'succes' : 'erreur');
    rediriger($adresse);
}

afficher_page_brique('Membres', 'index', [
    'membres'  => membres_liste($module),
    'gestion'  => $gestion,
    'admin'    => est_admin($membre),
    // Seulement ce qu'il faut à ceux qui gèrent
    'demandes' => $gestion && $module['type'] === 'service' ? demandes_du_module($module_id) : [],
]);
