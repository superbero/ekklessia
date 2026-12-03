<?php
declare(strict_types=1);

// ============================================================
// Modules : la liste, et la création d'un nouveau module.
// Les responsables voient la liste ; seuls les admins créent.
// ============================================================

$erreurs = [];
$saisie = ['nom' => '', 'type' => 'service'];

if (champ('action') !== '' && !est_admin($membre)) {
    page_erreur(403);
}

// Flèches ▲▼ : la place du module dans le menu
if (champ('action') === 'deplacer') {
    modules_deplacer((int) champ('module_id'), champ('sens') === 'monter' ? 'monter' : 'descendre');
    rediriger(url_module($module['slug'], 'modules'));
}

if (champ('action') === 'creer') {
    $saisie = ['nom' => champ('nom'), 'type' => champ('type')];

    if ($e = modules_erreur_nom($saisie['nom'])) {
        $erreurs['nom'] = $e;
    }
    if (!isset(MODULES_TYPES[$saisie['type']])) {
        $erreurs['type'] = 'Choisis service ou groupe.';
    }

    if ($erreurs === []) {
        $id = modules_creer($saisie['nom'], $saisie['type']);
        message_flash('Module « ' . $saisie['nom'] . ' » créé. Choisis maintenant ses briques.');
        // On enchaîne sur la page du module : un module sans brique est vide
        rediriger(url_module($module['slug'], 'modules', 'modifier') . '?id=' . $id);
    }
}

afficher_page_brique('Modules', 'index', [
    'modules' => modules_lister(),
    'erreurs' => $erreurs,
    'saisie'  => $saisie,
    'admin'   => est_admin($membre),
]);
