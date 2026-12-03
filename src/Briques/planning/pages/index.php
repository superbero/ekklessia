<?php
declare(strict_types=1);

// ============================================================
// Le planning de l'équipe, par culte, pour les prochains cultes.
// Tous les membres du module le voient ; ceux qui gèrent le module
// ont en plus les liens pour organiser.
// ============================================================

planning_assurer_cultes_du_dimanche();

// Dans Administration : le planning complet de chaque service, culte par
// culte (demande de Shirel : la même vue que les membres dans leur module).
// Un responsable n'y voit que ses services.
if ($module['type'] === 'administration') {
    $cultes = planning_cultes_a_venir(5);
    afficher_page_brique('Planning', 'administration', [
        'cultes'   => $cultes,
        'plannings' => planning_plannings_services(planning_services_suivis($membre), $cultes),
        'moi'      => (int) $membre['id'],
    ]);
    return;
}

$module_id = (int) $module['id'];

// Refuser un de ses services (depuis cette page ou depuis le Tableau de bord).
// On passe son propre id : personne ne peut refuser à la place d'un autre.
if (champ('action') === 'refuser') {
    $resultat = planning_refuser($module_id, (int) champ('culte_id'), (int) champ('poste_id'), (int) $membre['id']);
    message_flash(
        $resultat === true ? 'C\'est noté : tu ne serviras pas à ce poste.' : $resultat,
        $resultat === true ? 'succes' : 'erreur'
    );
    // Retour à la page d'où l'on vient (seulement une page de notre site)
    rediriger(adresse_interne(champ('retour') ?: null, url_module($module['slug'], 'planning')));
}

$gestion = peut_gerer_membres($membre, $module);

// Ajouter un culte spécial ou une soirée louange (responsables et admins ;
// les soirées louange : responsables de la Louange et admins seulement)
$erreurs_culte = [];
$saisie_culte = ['type' => 'special', 'date' => '', 'debut' => '', 'fin' => '', 'titre' => ''];
if (champ('action') === 'ajouter_culte') {
    if (!$gestion) {
        page_erreur(403);
    }
    $saisie_culte = ['type' => champ('type'), 'date' => champ('date'), 'debut' => champ('debut'), 'fin' => champ('fin'), 'titre' => champ('titre')];
    $resultat = planning_creer_culte($membre, $saisie_culte['type'], $saisie_culte['date'], $saisie_culte['debut'], $saisie_culte['fin'], $saisie_culte['titre']);
    if (is_int($resultat)) {
        // Tournure neutre : « Soirée louange » est féminin, « Culte » masculin
        message_flash('C\'est ajouté pour tous les services : ' . planning_nom_culte(planning_culte($resultat)) . '.');
        rediriger(url_module($module['slug'], 'planning', 'culte') . '?id=' . $resultat);
    }
    $erreurs_culte = $resultat;   // le formulaire se rouvre avec ce qui avait été tapé
}

$cultes = planning_cultes_a_venir(8);

afficher_page_brique('Planning', 'index', [
    'cultes'  => $cultes,
    'postes'  => planning_postes($module_id),
    'grille'  => planning_grille($module_id, array_column($cultes, 'id')),
    'gestion' => $gestion,
    // Les cultes passés restent modifiables par ceux qui gèrent le module
    'passes'  => $gestion ? planning_cultes_passes(6) : [],
    'types_ajoutables' => $gestion ? planning_types_ajoutables($membre) : [],
    'erreurs_culte'    => $erreurs_culte,
    'saisie_culte'     => $saisie_culte,
    'moi'     => (int) $membre['id'],
]);
