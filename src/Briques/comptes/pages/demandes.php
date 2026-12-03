<?php
declare(strict_types=1);

// ============================================================
// Demandes : une carte par personne qui attend quelque chose.
//   1. son inscription à valider (admins seulement) ;
//   2. ses demandes pour rejoindre des services (admins, et chaque
//      responsable pour ses propres services).
// La carte disparaît quand tout est traité.
// Le gardien laisse entrer admins et responsables ; ce que chacun voit
// et peut faire est filtré ici et dans le noyau (demandes_a_traiter,
// decider_demande).
// ============================================================

$adresse = url_module($module['slug'], 'comptes', 'demandes');
$admin = est_admin($membre);
$action = champ('action');
$cible = (int) champ('membre_id');

if ($action !== '') {
    // Valider ou refuser une inscription : réservé aux admins
    if (in_array($action, ['valider', 'refuser'], true) && !$admin) {
        page_erreur(403);
    }

    $resultat = match ($action) {
        'valider'          => comptes_valider($cible, (int) $membre['id']),
        'refuser'          => comptes_refuser($cible),
        'accepter_demande' => decider_demande($membre, (int) champ('module_id'), $cible, true),
        'refuser_demande'  => decider_demande($membre, (int) champ('module_id'), $cible, false),
        default            => 'Action inconnue.',
    };

    $succes = [
        'valider'          => 'Compte validé. Un email de confirmation est parti.',
        'refuser'          => 'Inscription refusée : le compte a été supprimé.',
        'accepter_demande' => 'Demande acceptée.',
        'refuser_demande'  => 'Demande refusée. La personne pourra redemander plus tard.',
    ];
    // Compte validé : la personne est prévenue par email (décision du plan).
    // Si l'email ne part pas, la validation reste faite et on le dit.
    if ($action === 'valider' && $resultat === true) {
        $envoi = envoyer_email_compte_valide($cible);
        if ($envoi !== true) {
            message_flash('Compte validé, mais la personne n\'a pas été prévenue : ' . $envoi, 'erreur');
            rediriger($adresse);
        }
    }
    message_flash($resultat === true ? $succes[$action] : $resultat, $resultat === true ? 'succes' : 'erreur');
    rediriger($adresse);
}

$personnes = demandes_a_traiter($membre);

afficher_page_brique('Demandes', 'demandes', [
    'personnes'   => $personnes,
    'nb_demandes' => count($personnes),
    'admin'       => $admin,
    // Ce que la personne connectée peut décider, pour n'afficher que ses boutons
    'mes_services' => $admin ? null : services_geres_par($membre),
]);
