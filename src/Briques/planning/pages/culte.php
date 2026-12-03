<?php
declare(strict_types=1);

// ============================================================
// Organiser un culte pour ce module : un bloc par poste, on coche les
// personnes, et un seul « Enregistrer » pour tout le culte.
// Adresse : /m/{module}/planning/culte?id=12
// Le gardien a déjà vérifié le niveau 'responsable' (admins compris).
//
// Si une personne cochée est indisponible ou déjà programmée ce jour-là,
// tout le reste est enregistré quand même ; seules ces personnes sont
// présentées en haut de la page, avec « Valider quand même » ou
// « Choisir quelqu'un d'autre » (retour au planning, sans rien perdre).
// ============================================================

// Dans Administration, le Planning n'est qu'une vue d'ensemble
if ($module['type'] === 'administration') {
    rediriger(url_module($module['slug'], 'planning'));
}

$module_id = (int) $module['id'];
$liste = url_module($module['slug'], 'planning');
$culte = planning_culte((int) ($_GET['id'] ?? 0));
if ($culte === null) {
    message_flash('Ce culte n\'existe plus.', 'erreur');
    rediriger($liste);
}

$culte_id = (int) $culte['id'];
$ici = url_module($module['slug'], 'planning', 'culte') . '?id=' . $culte_id;
$action = champ('action');
$en_attente = [];

if ($action === 'supprimer_culte') {
    // Un culte concerne tous les services : seul un admin peut le supprimer
    if (!est_admin($membre)) {
        page_erreur(403);
    }
    planning_supprimer_culte($culte_id);
    message_flash(planning_nom_culte($culte) . ' a été supprimé, pour tous les services.');
    rediriger($liste);
}

// --- Tout le planning du culte, en une fois ------------------------
if ($action === 'enregistrer') {
    $choix = is_array($_POST['poste'] ?? null) ? $_POST['poste'] : [];
    $inutiles = is_array($_POST['inutile'] ?? null) ? array_keys($_POST['inutile']) : [];
    $bilan = planning_enregistrer_culte($module_id, $culte_id, $choix, $inutiles, (int) $membre['id']);

    foreach ($bilan['erreurs'] as $erreur) {
        message_flash($erreur, 'erreur');
    }
    if ($bilan['en_attente'] === []) {
        message_flash('Planning enregistré.');
        rediriger($ici);
    }
    // Des personnes attendent une confirmation : on reste sur la page, sans
    // rediriger, pour les montrer. Tout le reste est déjà enregistré.
    message_flash('Planning enregistré, sauf ' . count($bilan['en_attente']) . ' personne(s) à confirmer ci-dessous.', 'erreur');
    $en_attente = $bilan['en_attente'];
}

// --- « Valider quand même » pour les personnes en attente ------------
if ($action === 'confirmer') {
    $confirmees = is_array($_POST['confirmer'] ?? null) ? $_POST['confirmer'] : [];
    $nombre = 0;
    foreach ($confirmees as $paire) {
        if (is_string($paire) && preg_match('/^(\d+):(\d+)$/', $paire, $m)) {
            $resultat = planning_affecter($module_id, $culte_id, (int) $m[1], (int) $m[2], (int) $membre['id']);
            if ($resultat === true) {
                $nombre++;
            } else {
                message_flash($resultat, 'erreur');
            }
        }
    }
    message_flash($nombre === 0 ? 'Aucune personne ajoutée.' : $nombre . ' personne(s) ajoutée(s) malgré l\'avertissement.');
    rediriger($ici);
}

$postes = planning_postes($module_id);

afficher_page_brique(planning_nom_culte($culte), 'culte', [
    'culte'      => $culte,
    'passe'      => planning_culte_passe($culte),
    'postes'     => $postes,
    'grille'     => planning_grille($module_id, [$culte_id])[$culte_id] ?? [],
    'candidats'  => planning_candidats($module_id, $culte, $postes),
    'en_attente' => $en_attente,
    'liste'      => $liste,
    'ici'        => $ici,
    'admin'      => est_admin($membre),
    // Prévenir l'équipe par WhatsApp
    'a_prevenir'     => planning_a_prevenir($module_id, $culte, $module['nom']),
    'message_groupe' => planning_message_groupe($module_id, $culte, $module['nom']),
]);
