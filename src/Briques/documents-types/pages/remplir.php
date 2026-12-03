<?php
declare(strict_types=1);

// ============================================================
// Remplir un modèle (?id=12) : les trous à taper une fois pour tous, et
// les enfants à cocher. Le formulaire s'envoie à « imprimer », dans un
// nouvel onglet, pour garder cette page ouverte (on peut recommencer).
// ============================================================

$module_id = (int) $module['id'];
$modele = documents_types_modele($module_id, (int) ($_GET['id'] ?? 0));
if ($modele === null) {
    message_flash('Ce modèle n\'existe plus.', 'erreur');
    rediriger(url_module($module['slug'], 'documents-types'));
}

$source = documents_types_source($module);
$automatiques = array_keys($source['champs'] ?? []);

afficher_page_brique($modele['titre'], 'remplir', [
    'modele'  => $modele,
    'source'  => $source,
    // Les trous que personne ne sait remplir tout seul : on les demande
    'a_taper' => array_values(array_diff(documents_types_trous($modele['texte']), $automatiques)),
    // Les trous remplis tout seuls, pour le rappeler à la personne
    'auto'    => array_values(array_intersect(documents_types_trous($modele['texte']), $automatiques)),
]);
