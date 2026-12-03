<?php
declare(strict_types=1);

// ============================================================
// Les modèles du module. Tous les membres font tout (décision de Shirel) :
// le gardien a vérifié que la personne est membre du module.
// ============================================================

$module_id = (int) $module['id'];
documents_types_assurer_modeles_de_depart($module_id);
documents_types_assurer_modele_donnees($module_id);

if (champ('action') === 'supprimer') {
    $modele = documents_types_modele($module_id, (int) champ('modele_id'));
    if ($modele !== null) {
        documents_types_supprimer($module_id, (int) $modele['id']);
        message_flash('Modèle « ' . $modele['titre'] . ' » supprimé.');
    }
    rediriger(url_module($module['slug'], 'documents-types'));
}

afficher_page_brique('Autorisations', 'index', [
    'modeles' => documents_types_modeles($module_id),
]);
