<?php
declare(strict_types=1);

// ============================================================
// Gérer un module : son nom et ses responsables (un seul cadre), puis ses
// briques, rangées avec des flèches. Le champ caché « action » dit quel
// formulaire a été envoyé.
// Les responsables voient tout ; seuls les admins modifient.
// ============================================================

$liste = url_module($module['slug'], 'modules');
$gere = modules_trouver((int) ($_GET['id'] ?? 0));   // le module qu'on gère (pas Administration)
if ($gere === null) {
    message_flash('Ce module n\'existe pas.', 'erreur');
    rediriger($liste);
}

$ici = url_module($module['slug'], 'modules', 'modifier') . '?id=' . $gere['id'];
$id = (int) $gere['id'];
$action = champ('action');
$erreurs = [];

if ($action !== '' && !est_admin($membre)) {
    page_erreur(403);
}

// --- Nom ------------------------------------------------------------
if ($action === 'renommer') {
    $nom = champ('nom');
    if ($e = modules_erreur_nom($nom, $id)) {
        $erreurs['nom'] = $e;
    } else {
        modules_renommer($id, $nom);
        message_flash('Module renommé.');
        rediriger($ici);
    }
}

// --- Briques ---------------------------------------------------------
// L'ordre est celui des lignes, rangées avec les flèches : le formulaire
// envoie les codes dans cet ordre (ordre[]), et les cochées (briques[]).
if ($action === 'briques') {
    $cochees = is_array($_POST['briques'] ?? null) ? $_POST['briques'] : [];
    $ordre = is_array($_POST['ordre'] ?? null) ? $_POST['ordre'] : [];
    $choix = [];
    foreach (array_values($ordre) as $position => $code) {
        if (is_string($code) && in_array($code, $cochees, true)) {
            $choix[$code] = $position + 1;
        }
    }
    modules_enregistrer_briques($id, $choix);
    message_flash('Briques enregistrées.');
    rediriger($ici);
}

// --- Responsables ----------------------------------------------------
if ($action === 'nommer' || $action === 'retirer') {
    $cible = (int) champ('membre_id');
    $resultat = $action === 'nommer'
        ? modules_nommer_responsable($id, $cible, (int) $membre['id'])
        : modules_retirer_responsable($id, $cible);
    message_flash(
        $resultat === true ? ($action === 'nommer' ? 'Responsable nommé.' : 'Cette personne n\'est plus responsable (elle reste membre du module).') : $resultat,
        $resultat === true ? 'succes' : 'erreur'
    );
    rediriger($ici);
}

afficher_page_brique($gere['nom'], 'modifier', [
    'gere'                => $gere,
    'liste'               => $liste,
    'erreurs'             => $erreurs,
    'nom_saisi'           => $action === 'renommer' ? champ('nom') : $gere['nom'],
    'briques'             => modules_briques_cochables($gere),
    'cochees'             => modules_briques_cochees($id),
    'responsables'        => modules_responsables($id),
    'possibles'           => $gere['type'] === 'service' ? modules_responsables_possibles($id) : [],
    'admin'               => est_admin($membre),
]);
