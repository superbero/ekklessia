<?php
declare(strict_types=1);

// ============================================================
// Mon compte › Mes indisponibilités.
// Des jours entiers, déclarés une fois pour tous ses services.
// Page commune apportée par la brique Planning : le gardien l'ouvre
// seulement aux membres qui font partie d'un service avec Planning.
// ============================================================

$id = (int) $membre['id'];
$adresse = '/mon-compte/indisponibilites';
$action = champ('action');
$saisie = ['du' => '', 'au' => ''];
$erreur = null;

if ($action === 'ajouter') {
    $saisie = ['du' => champ('du'), 'au' => champ('au')];
    $resultat = planning_ajouter_indisponibilites($id, $saisie['du'], $saisie['au']);
    if ($resultat === true) {
        message_flash('C\'est noté. Les responsables seront prévenus s\'ils te programment ce jour-là.');
        rediriger($adresse);
    }
    $erreur = $resultat;   // on réaffiche le formulaire avec ce qui avait été choisi
}

if ($action === 'supprimer') {
    planning_supprimer_indisponibilite($id, champ('date'));
    message_flash('Tu es de nouveau disponible ce jour-là.');
    rediriger($adresse);
}

afficher_page_brique('Mon compte', 'indisponibilites', [
    'membre'    => $membre,
    'jours'     => planning_mes_indisponibilites($id),
    'conflits'  => planning_services_pendant_indisponibilites($id),
    'saisie'    => $saisie,
    'erreur'    => $erreur,
]);
