<?php
declare(strict_types=1);

// ============================================================
// Publications du module : ce qui attend le responsable, mes articles,
// ceux en ligne. « + Nouvel article » crée un brouillon et l'ouvre.
// Le gardien a vérifié que la personne est membre du module.
// ============================================================

$module_id = (int) $module['id'];
$responsable = publications_peut_publier($membre, $module);

if (champ('action') === 'nouveau') {
    $id = publications_creer_brouillon($module_id, (int) $membre['id']);
    rediriger(url_module($module['slug'], 'publications', 'ecrire') . '?id=' . $id);
}

afficher_page_brique('Publications', 'index', publications_lister($module_id, $membre, $responsable) + [
    'responsable' => $responsable,
]);
