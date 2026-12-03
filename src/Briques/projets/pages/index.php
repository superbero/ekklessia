<?php
declare(strict_types=1);

// ============================================================
// Projets : les blocs du module, et toutes leurs actions (en POST).
// Après chaque action, on revient sur le bloc touché (#projet-12),
// pour ne pas avoir à redescendre dans la page.
//
// Le gardien a vérifié que la personne est membre du module. Ce qui
// dépend du rôle (archiver, ou dans Administration : qui crée et qui
// change le statut) est vérifié ici, action par action.
// ============================================================

$module_id = (int) $module['id'];
$moi = (int) $membre['id'];
$adresse = url_module($module['slug'], 'projets');
$action = champ('action');

/** Termine une action : message, puis retour sur le bloc concerné. */
$terminer = function (true|string $resultat, string $succes, string $ancre) use ($adresse): never {
    message_flash($resultat === true ? $succes : $resultat, $resultat === true ? 'succes' : 'erreur');
    rediriger($adresse . ($ancre !== '' ? '#' . $ancre : ''));
};

// ------------------------------------------------------------
// Dans Administration : la to-do des responsables, un bloc par service
// ------------------------------------------------------------
if ($module['type'] === 'administration') {
    $admin = est_admin($membre);

    if ($action !== '') {
        $tache = projets_tache($module_id, (int) champ('tache_id'));
        $service_id = $tache !== null ? (int) $tache['service_id'] : (int) champ('service_id');
        $ancre = 'service-' . $service_id;

        if ($action === 'etat') {
            // Le responsable du service change le statut ; un admin aussi
            if ($tache === null) {
                $terminer('Cette tâche n\'existe plus.', '', $ancre);
            }
            if (!$admin && !in_array($service_id, services_geres_par($membre), true)) {
                page_erreur(403);
            }
            $terminer(projets_changer_etat($module_id, (int) $tache['id'], champ('etat')), 'Statut enregistré.', $ancre);
        }

        // Tout le reste (créer, modifier, supprimer) : les admins seulement
        if (!$admin) {
            page_erreur(403);
        }
        if ($action === 'ajouter_tache') {
            $terminer(projets_ajouter_tache_service($module_id, $service_id, champ('texte'), champ('echeance'), $moi), 'Tâche ajoutée.', $ancre);
        }
        if ($tache === null) {
            $terminer('Cette tâche n\'existe plus.', '', $ancre);
        }
        if ($action === 'modifier_tache') {
            $terminer(projets_modifier_tache($module_id, (int) $tache['id'], champ('texte'), 0, champ('echeance')), 'Tâche modifiée.', $ancre);
        }
        if ($action === 'supprimer_tache') {
            projets_supprimer_tache($module_id, (int) $tache['id']);
            $terminer(true, 'Tâche supprimée.', $ancre);
        }
        $terminer('Action inconnue.', '', '');
    }

    $services = projets_services_suivis($membre);
    afficher_page_brique('Projets', 'administration', [
        'services' => $services,
        'taches'   => projets_taches_services($module_id, array_map('intval', array_column($services, 'id'))),
        'admin'    => $admin,
    ]);
    return;
}

// ------------------------------------------------------------
// Dans un module ordinaire : les projets
// ------------------------------------------------------------

// Responsables et admins : archiver, et voir les archives
$gestion = peut_gerer_membres($membre, $module);

if ($action === 'creer_projet') {
    $resultat = projets_creer($module_id, champ('titre'), $moi);
    if (is_int($resultat)) {
        $terminer(true, 'Projet créé. Ajoute ses notes et ses tâches.', 'projet-' . $resultat);
    }
    $terminer($resultat, '', '');
}

if ($action !== '') {
    // Le projet visé : directement, ou par la tâche
    $tache = null;
    if (champ('tache_id') !== '') {
        $tache = projets_tache($module_id, (int) champ('tache_id'));
        if ($tache === null || $tache['projet_id'] === null) {
            $terminer('Cette tâche n\'existe plus.', '', '');
        }
    }
    $projet = projets_projet($module_id, $tache !== null ? (int) $tache['projet_id'] : (int) champ('projet_id'));
    if ($projet === null) {
        $terminer('Ce projet n\'existe plus.', '', '');
    }
    // Un projet archivé n'est visible que des responsables et des admins :
    // les autres ne peuvent pas non plus le modifier
    if ($projet['archive'] && !$gestion) {
        page_erreur(403);
    }

    $projet_id = (int) $projet['id'];
    $ancre = 'projet-' . $projet_id;

    switch ($action) {
        case 'renommer_projet':
            $terminer(projets_modifier($module_id, $projet_id, champ('titre'), $projet['notes']), 'Projet renommé.', $ancre);
        case 'modifier_projet':
            $terminer(projets_modifier($module_id, $projet_id, champ('titre'), champ('notes')), 'Projet enregistré.', $ancre);
        case 'archiver':
        case 'desarchiver':
            if (!$gestion) {
                page_erreur(403);
            }
            projets_archiver($module_id, $projet_id, $action === 'archiver');
            $terminer(true, $action === 'archiver'
                ? 'Projet « ' . $projet['titre'] . ' » archivé.'
                : 'Projet « ' . $projet['titre'] . ' » remis avec les projets en cours.', $action === 'archiver' ? 'archives' : $ancre);
        case 'supprimer_projet':
            projets_supprimer($module_id, $projet_id);
            $terminer(true, 'Projet « ' . $projet['titre'] . ' » supprimé.', '');
        case 'ajouter_tache':
            $terminer(projets_ajouter_tache($module_id, $projet_id, champ('texte'), (int) champ('qui'), champ('echeance'), $moi), 'Tâche ajoutée.', $ancre);
        case 'modifier_tache':
            $terminer(projets_modifier_tache($module_id, (int) $tache['id'], champ('texte'), (int) champ('qui'), champ('echeance')), 'Tâche modifiée.', $ancre);
        case 'etat':
            $terminer(projets_changer_etat($module_id, (int) $tache['id'], champ('etat')), 'Statut enregistré.', $ancre);
        case 'supprimer_tache':
            projets_supprimer_tache($module_id, (int) $tache['id']);
            $terminer(true, 'Tâche supprimée.', $ancre);
    }
    $terminer('Action inconnue.', '', '');
}

// La petite ligne vers la to-do du responsable, dans Administration :
// pour le responsable de ce service et pour les admins (décision de Shirel)
$lien_responsable = null;
if ($module['type'] === 'service' && (est_admin($membre) || role_dans_module($membre, $module) === 'responsable')) {
    $administration = projets_module_administration();
    if ($administration !== null) {
        $lien_responsable = projets_adresse_service($administration, $module_id);
    }
}

afficher_page_brique('Projets', 'index', [
    'projets'          => projets_lister($module_id, false),
    'archives'         => $gestion ? projets_lister($module_id, true) : [],
    'membres'          => projets_membres($module_id),
    'gestion'          => $gestion,
    'lien_responsable' => $lien_responsable,
]);
