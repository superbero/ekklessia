<?php
declare(strict_types=1);

// ============================================================
// Le catalogue de postes du module : créer, renommer, supprimer.
// Le gardien a déjà vérifié le niveau 'responsable' (admins compris).
// ============================================================

// Dans Administration, le Planning n'est qu'une vue d'ensemble
if ($module['type'] === 'administration') {
    rediriger(url_module($module['slug'], 'planning'));
}

$module_id = (int) $module['id'];
$adresse = url_module($module['slug'], 'planning', 'postes');
$action = champ('action');
$erreur_creation = null;
$nom_saisi = '';

if ($action === 'deplacer') {
    planning_deplacer_poste($module_id, (int) champ('poste_id'), champ('sens') === 'monter' ? 'monter' : 'descendre');
    rediriger($adresse);
}

if ($action === 'creer') {
    $nom_saisi = champ('nom');
    $resultat = planning_creer_poste($module_id, $nom_saisi);
    if ($resultat === true) {
        message_flash('Poste « ' . $nom_saisi . ' » créé. Coche dans Équipe qui sait le tenir.');
        rediriger($adresse);
    }
    $erreur_creation = $resultat;   // on réaffiche le formulaire avec le nom tapé
} elseif ($action !== '') {
    $poste_id = (int) champ('poste_id');
    $resultat = match ($action) {
        'renommer'  => planning_renommer_poste($module_id, $poste_id, champ('nom')),
        'supprimer' => planning_supprimer_poste($module_id, $poste_id),
        default     => 'Action inconnue.',
    };
    $succes = ['renommer' => 'Poste renommé.', 'supprimer' => 'Poste supprimé.'];
    message_flash($resultat === true ? $succes[$action] : $resultat, $resultat === true ? 'succes' : 'erreur');
    rediriger($adresse);
}

afficher_page_brique('Postes', 'postes', [
    'postes'          => planning_postes($module_id),
    'erreur_creation' => $erreur_creation,
    'nom_saisi'       => $nom_saisi,
]);
