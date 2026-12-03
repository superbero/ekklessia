<?php
declare(strict_types=1);

// ============================================================
// Les groupes d'enfants : créer, renommer, relier à un poste du Planning,
// ranger, supprimer. Le gardien a vérifié le niveau 'responsable' (admins compris).
// ============================================================

$module_id = (int) $module['id'];
$adresse = url_module($module['slug'], 'enfants', 'groupes');
$action = champ('action');

if ($action !== '') {
    $groupe_id = (int) champ('groupe_id');
    $resultat = match ($action) {
        'creer'     => enfants_creer_groupe($module, champ('nom'), (int) champ('poste_id')),
        'modifier'  => enfants_modifier_groupe($module, $groupe_id, champ('nom'), (int) champ('poste_id')),
        'supprimer' => (function () use ($module_id, $groupe_id) { enfants_supprimer_groupe($module_id, $groupe_id); return true; })(),
        'deplacer'  => (function () use ($module_id, $groupe_id) { enfants_deplacer_groupe($module_id, $groupe_id, champ('sens') === 'monter' ? 'monter' : 'descendre'); return true; })(),
        default     => 'Action inconnue.',
    };
    $succes = ['creer' => 'Groupe créé.', 'modifier' => 'Groupe enregistré.', 'supprimer' => 'Groupe supprimé : ses enfants sont maintenant « sans groupe ».', 'deplacer' => ''];
    if ($resultat !== true) {
        message_flash($resultat, 'erreur');
    } elseif ($succes[$action] !== '') {
        message_flash($succes[$action]);
    }
    rediriger($adresse);
}

afficher_page_brique('Groupes', 'groupes', [
    'groupes' => enfants_groupes($module_id),
    'postes'  => enfants_postes($module),
]);
