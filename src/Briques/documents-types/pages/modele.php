<?php
declare(strict_types=1);

// ============================================================
// Créer un modèle, ou le modifier (?id=12).
// ============================================================

$module_id = (int) $module['id'];
$liste = url_module($module['slug'], 'documents-types');

$modele = null;
if (isset($_GET['id'])) {
    $modele = documents_types_modele($module_id, (int) $_GET['id']);
    if ($modele === null) {
        message_flash('Ce modèle n\'existe plus.', 'erreur');
        rediriger($liste);
    }
}

$saisie = [
    'titre'     => $modele['titre'] ?? '',
    'texte'     => $modele['texte'] ?? '',
    'signature' => $modele === null || (bool) $modele['signature'],
];
$erreurs = [];

if (champ('action') === 'enregistrer') {
    // Le texte garde ses retours à la ligne : on ne retire que les espaces autour
    $saisie = ['titre' => champ('titre'), 'texte' => trim((string) ($_POST['texte'] ?? '')), 'signature' => isset($_POST['signature'])];
    $erreurs = documents_types_erreurs($saisie['titre'], $saisie['texte']);
    if (!$erreurs) {
        $id = documents_types_enregistrer($module_id, $modele !== null ? (int) $modele['id'] : null,
            $saisie['titre'], $saisie['texte'], $saisie['signature'], (int) $membre['id']);
        message_flash('Modèle « ' . $saisie['titre'] . ' » enregistré.');
        rediriger(url_module($module['slug'], 'documents-types', 'remplir') . '?id=' . $id);
    }
}

$source = documents_types_source($module);

afficher_page_brique($modele === null ? 'Nouveau modèle' : 'Modifier le modèle', 'modele', [
    'modele'  => $modele,
    'saisie'  => $saisie,
    'erreurs' => $erreurs,
    'champs'  => $source['champs'] ?? [],
    'liste'   => $liste,
]);
