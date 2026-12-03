<?php
// ============================================================
// Brique Setly Music : un simple onglet « Setly Music » dans la Louange, qui
// ouvre l'ancien site de la Louange (ses chants, ses événements) dans un
// nouvel onglet. Provisoire : en attendant la bascule de Setly dans Ekklesia
// (étape 15, reportée, maquette dans docs/maquette-setly.html). Le jour de la
// bascule, on décoche puis on supprime ce dossier.
// Les membres s'y connectent avec leur compte Setly (décision de Shirel).
// ============================================================

return [
    'nom'                => 'Ekklesia Louange',
    'reservee_au_module' => reglage('service_louange'),
    // L'onglet mène directement à Setly (voir src/Noyau/menu.php)
    // AVANT
     // 'lien_externe'       => reglage('setly_adresse'),
    // APRÈS
    'lien_externe' => '/sso/setly?redirect=/evenements.php',
    'pages' => [
        // Si quelqu'un tape l'adresse /m/louange/setly : on l'envoie sur Setly
        '' => ['fichier' => 'index', 'niveau' => 'membre'],
    ],
];
