<?php
// ============================================================
// Brique Setly Music : un simple onglet « Setly Music » dans la Louange, qui
// ouvre l'ancien site de la Louange (ses chants, ses événements) dans un
// nouvel onglet.
// Provisoire : en attendant la bascule de Setly dans Ekklesia
// (étape 15, reportée, maquette dans docs/maquette-setly.html). Le jour de la
// bascule, on décoche puis on supprime ce dossier.
// Le lien passe par le SSO Ekklesia → SetlyMusic (src/Noyau/sso_setlymusic.php)
// : le membre est authentifié auprès de Setly sans retaper son mot de passe.
// ============================================================

return [
    'nom'                => 'Ekklesia Louange',
    'reservee_au_module' => reglage('service_louange'),
    // L'onglet mène à Setly via le SSO (voir src/Noyau/menu.php).
    // Pas de lien direct : l'authentification Ekklesia est toujours vérifiée.
    'lien_externe' => '/sso/setly?redirect=/evenements.php',
    'pages' => [
        // Si quelqu'un tape l'adresse /m/louange/setly : on l'envoie via le SSO
        '' => ['fichier' => 'index', 'niveau' => 'membre'],
    ],
];
