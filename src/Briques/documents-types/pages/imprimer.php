<?php
declare(strict_types=1);

// ============================================================
// Les pages prêtes à imprimer : une par enfant coché, ou une seule
// (à compléter au stylo) si personne n'est coché. Rien n'est enregistré.
// Reçoit le formulaire de « remplir » (POST, jeton CSRF vérifié par le gardien).
// ============================================================

$module_id = (int) $module['id'];
$modele = documents_types_modele($module_id, (int) champ('modele_id'));
if ($modele === null || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Une page d'impression ouverte directement (ou rechargée) : retour aux modèles
    rediriger(url_module($module['slug'], 'documents-types'));
}

// Les trous tapés, mis au propre (une date en toutes lettres…)
$tapes = [];
foreach (documents_types_trous($modele['texte']) as $trou) {
    $tapes[$trou] = documents_types_valeur($trou, (string) ($_POST['champs'][$trou] ?? ''));
}

// Les enfants cochés : seulement ceux que la brique Enfants connaît dans ce module
$source = documents_types_source($module);
$connus = [];
foreach ($source['groupes'] ?? [] as $personnes) {
    $connus += $personnes;
}
$valeurs_par_page = [];
foreach ((array) ($_POST['personnes'] ?? []) as $id) {
    if (isset($connus[(int) $id])) {
        // Ce qui est tapé ne remplace pas ce que l'on sait de l'enfant
        $valeurs_par_page[] = $connus[(int) $id]['valeurs'] + $tapes;
    }
}
if ($valeurs_par_page === []) {
    $valeurs_par_page[] = $tapes;   // une page à compléter au stylo
}

session_write_close();
inclure_template(DOSSIER_BRIQUES . '/documents-types/templates/impression.php', [
    'modele' => $modele,
    'pages'  => array_map(fn($v) => documents_types_en_html($modele['texte'], $v), $valeurs_par_page),
    'eglise' => reglage('eglise', []),
    'retour' => url_module($module['slug'], 'documents-types', 'remplir') . '?id=' . (int) $modele['id'],
]);
