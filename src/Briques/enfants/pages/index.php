<?php
declare(strict_types=1);

// ============================================================
// La liste de tous les enfants, par groupe. Tous les membres du module
// voient tout, coordonnées des parents et allergies comprises (décision
// de Shirel) ; « Modifier » seulement pour le responsable et les admins.
// ============================================================

afficher_page_brique('Enfants', 'index', [
    'enfants' => enfants_lister((int) $module['id']),
    'gestion' => peut_gerer_membres($membre, $module),
]);
