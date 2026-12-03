<?php
declare(strict_types=1);

// ============================================================
// Mon compte → Mes modules : mes modules, mes demandes, en rejoindre d'autres.
// Rejoindre un groupe est libre (accepté tout de suite) ;
// rejoindre un service crée une demande pour le responsable.
// On peut aussi quitter un module, sauf si on en est responsable.
// ============================================================

$id = (int) $membre['id'];

$rejoignables = modules_rejoignables($id);

if (champ('action') === 'rejoindre') {
    $module_id = (int) champ('module_id');
    $module = null;
    foreach ($rejoignables as $m) {
        if ($m['id'] === $module_id) {
            $module = $m;
        }
    }

    if ($module === null) {
        // Module inexistant, déjà rejoint, ou Administration : on ignore
        message_flash('Ce module ne peut pas être rejoint.', 'erreur');
        rediriger('/mon-compte/modules');
    }

    rejoindre_module($id, $module);
    $groupe = $module['type'] === 'groupe';

    message_flash($groupe
        ? 'Tu as rejoint « ' . $module['nom'] . ' ».'
        : 'Ta demande pour « ' . $module['nom'] . ' » a été envoyée au responsable.');
    rediriger('/mon-compte/modules');
}

if (champ('action') === 'quitter') {
    $resultat = quitter_module($id, (int) champ('module_id'));
    message_flash($resultat === true ? 'Tu as quitté ce module.' : $resultat, $resultat === true ? 'succes' : 'erreur');
    rediriger('/mon-compte/modules');
}

$lignes = appartenances_membre($id);

afficher_page('Mon compte', 'membres/mes-modules', [
    'membres_de'   => array_filter($lignes, fn($l) => $l['statut'] === 'accepte'),
    'demandes'     => array_filter($lignes, fn($l) => $l['statut'] !== 'accepte'),
    'rejoignables' => $rejoignables,
]);
