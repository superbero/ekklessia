<?php
declare(strict_types=1);

// ============================================================
// Ajouter un enfant (tous les membres du module, décision de Shirel),
// ou le modifier et le supprimer (?id=12 : responsable et admins).
// ============================================================

$module_id = (int) $module['id'];
$gestion = peut_gerer_membres($membre, $module);
$liste = url_module($module['slug'], 'enfants');

$enfant = null;
if (isset($_GET['id'])) {
    if (!$gestion) {
        page_erreur(403);
    }
    $enfant = enfants_enfant($module_id, (int) $_GET['id']);
    if ($enfant === null) {
        message_flash('Cet enfant n\'est plus inscrit.', 'erreur');
        rediriger($liste);
    }
}

if (champ('action') === 'supprimer' && $enfant !== null) {
    enfants_supprimer($module_id, (int) $enfant['id']);
    message_flash($enfant['prenom'] . ' ' . $enfant['nom'] . ' a été retiré de la liste. Ses appels passés restent dans l\'historique.');
    rediriger($liste);
}

$erreurs = [];
if (champ('action') === 'enregistrer') {
    $saisie = [
        'prenom' => champ('prenom'), 'nom' => champ('nom'), 'date_naissance' => champ('date_naissance'),
        'groupe_id' => champ('groupe_id'),
        'parent1_nom' => champ('parent1_nom'), 'parent1_telephone' => champ('parent1_telephone'),
        'parent2_nom' => champ('parent2_nom'), 'parent2_telephone' => champ('parent2_telephone'),
        'a_savoir' => champ('a_savoir'), 'accord' => isset($_POST['accord']), 'accord_le' => champ('accord_le'),
    ];
    $resultat = enfants_preparer($module_id, $saisie);
    if (isset($resultat['valeurs'])) {
        if ($enfant === null) {
            enfants_ajouter($module_id, $resultat['valeurs'], (int) $membre['id']);
            message_flash($saisie['prenom'] . ' a été ajouté à la liste.');
        } else {
            enfants_modifier($module_id, (int) $enfant['id'], $resultat['valeurs']);
            message_flash('Les informations de ' . $saisie['prenom'] . ' ont été enregistrées.');
        }
        rediriger($liste);
    }
    $erreurs = $resultat['erreurs'];
} else {
    // Formulaire vide (ajout) ou rempli avec l'enfant (modification)
    $saisie = $enfant !== null ? [
        'prenom' => $enfant['prenom'], 'nom' => $enfant['nom'], 'date_naissance' => $enfant['date_naissance'],
        'groupe_id' => (string) ($enfant['groupe_id'] ?? ''),
        'parent1_nom' => $enfant['parent1_nom'], 'parent1_telephone' => afficher_telephone($enfant['parent1_telephone']),
        'parent2_nom' => $enfant['parent2_nom'] ?? '', 'parent2_telephone' => afficher_telephone($enfant['parent2_telephone'] ?? ''),
        'a_savoir' => $enfant['a_savoir'], 'accord' => true, 'accord_le' => $enfant['accord_le'],
    ] : [
        'prenom' => '', 'nom' => '', 'date_naissance' => '', 'groupe_id' => '',
        'parent1_nom' => '', 'parent1_telephone' => '', 'parent2_nom' => '', 'parent2_telephone' => '',
        'a_savoir' => '', 'accord' => false, 'accord_le' => date('Y-m-d'),
    ];
}

afficher_page_brique($enfant === null ? 'Ajouter un enfant' : 'Modifier', 'enfant', [
    'enfant'  => $enfant,
    'saisie'  => $saisie,
    'erreurs' => $erreurs,
    'groupes' => enfants_groupes($module_id),
    'liste'   => $liste,
]);
