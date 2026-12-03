<?php
// ============================================================
// Brique Modules : créer les modules, choisir leurs briques,
// nommer leurs responsables. Réservée au module Administration.
// Les responsables voient tout ; seuls les admins modifient (chaque
// page refuse les formulaires d'un non-admin).
// La page 'modifier' reçoit le module à modifier dans l'adresse :
//   /m/administration/modules/modifier?id=3
// ============================================================

return [
    'nom'      => 'Modules',
    'reservee' => 'administration',
    'pages'    => [
        ''         => ['fichier' => 'index',    'niveau' => 'membre'],
        'modifier' => ['fichier' => 'modifier', 'niveau' => 'membre'],
    ],
];
