<?php
declare(strict_types=1);

// ============================================================
// Gestion d'équipe : les membres du module, les chefs d'équipe,
// et les compétences (qui sait tenir quoi).
//
//   - un responsable (ou un admin) nomme/retire un chef d'équipe ;
//   - on coche les compétences de chacun, en une fois ;
//   - on crée une nouvelle compétence et on l'attribue tout de suite.
//
// Les compétences vivent ici : Setly les reçoit par le sync SSO.
// Le gardien a déjà vérifié le niveau 'responsable' (admins compris).
// ============================================================

// Dans Administration, le Planning n'est qu'une vue d'ensemble
if ($module['type'] === 'administration') {
    rediriger(url_module($module['slug'], 'planning'));
}

$module_id = (int) $module['id'];
$adresse = url_module($module['slug'], 'planning', 'equipe');
$action = champ('action');

if ($action === 'enregistrer') {
    planning_enregistrer_equipe($module_id, is_array($_POST['competences'] ?? null) ? $_POST['competences'] : []);
    message_flash('Compétences enregistrées.');
    rediriger($adresse);
}

if ($action === 'creer_competence') {
    $membres = is_array($_POST['membres'] ?? null) ? $_POST['membres'] : [];
    $resultat = planning_creer_competence($module_id, champ('nom_competence'), $membres);
    message_flash(
        $resultat === true ? 'Compétence créée et attribuée.' : $resultat,
        $resultat === true ? 'succes' : 'erreur'
    );
    rediriger($adresse);
}

if ($action === 'nommer' || $action === 'retirer') {
    $cible = (int) champ('membre_id');
    $resultat = $action === 'nommer'
        ? nommer_responsable_module($membre, $module, $cible)
        : retirer_responsable_module($membre, $module, $cible);

    message_flash(
        $resultat === true
            ? ($action === 'nommer' ? 'Cette personne est maintenant chef d\'équipe.' : 'Cette personne n\'est plus chef d\'équipe (elle reste membre).')
            : $resultat,
        $resultat === true ? 'succes' : 'erreur'
    );
    rediriger($adresse);
}

afficher_page_brique('Gestion d\'équipe', 'equipe', [
    'membres'     => planning_membres_du_module($module_id),
    'postes'      => planning_postes($module_id),
    'competences' => planning_competences($module_id),
    'peut_nommer' => peut_nommer_responsable($membre, $module),
]);
