<?php
declare(strict_types=1);

// ============================================================
// Les anniversaires des enfants, de janvier à décembre, avec le prochain
// mis en avant. Tous les membres du module (les moniteurs) les voient.
// ============================================================

$anniversaires = enfants_anniversaires((int) $module['id']);

// Le ou les prochains (deux enfants peuvent être nés le même jour)
$prochains = [];
if ($anniversaires) {
    $plus_tot = min(array_column($anniversaires, 'dans'));
    $prochains = array_values(array_filter($anniversaires, fn($a) => $a['dans'] === $plus_tot));
}

afficher_page_brique('Anniversaires', 'anniversaires', [
    'anniversaires' => $anniversaires,
    'prochains'     => $prochains,
    'gestion'       => peut_gerer_membres($membre, $module),
]);
