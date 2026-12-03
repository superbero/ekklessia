<?php
declare(strict_types=1);

// ============================================================
// Tous les comptes validés : nommer ou retirer les admins.
// Les responsables voient la liste ; seuls les admins modifient.
// ============================================================

$adresse = url_module($module['slug'], 'comptes');
$action = champ('action');
$cible = (int) champ('membre_id');

if ($action !== '') {
    if (!est_admin($membre)) {
        page_erreur(403);
    }
    $resultat = match ($action) {
        'nommer_admin'  => comptes_changer_admin($cible, true),
        'retirer_admin' => comptes_changer_admin($cible, false),
        default         => 'Action inconnue.',
    };

    $succes = [
        'nommer_admin'  => 'Cette personne est maintenant admin.',
        'retirer_admin' => 'Cette personne n\'est plus admin.',
    ];
    message_flash($resultat === true ? $succes[$action] : $resultat, $resultat === true ? 'succes' : 'erreur');

    // Retirer ses propres droits d'admin ferme cette page : on retourne au Tableau de bord
    if ($resultat === true && $action === 'retirer_admin' && $cible === (int) $membre['id']) {
        rediriger('/tableau-de-bord');
    }
    rediriger($adresse);
}

afficher_page_brique('Tous les comptes', 'membres', [
    'actifs' => comptes_actifs(),
    'moi'    => (int) $membre['id'],
    'admin'  => est_admin($membre),
    'nb_demandes' => count(demandes_a_traiter($membre)),
]);
