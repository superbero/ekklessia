<?php
// ============================================================
// Brique Comptes : tous les comptes (et les droits d'admin), puis les
// inscriptions et demandes pour rejoindre un service.
//   ''          Tous les comptes : la page principale de l'onglet
//   'demandes'  Demandes : sous-onglet, avec leur nombre
// Réservée au module Administration (elle n'a pas de sens ailleurs).
//
// Toutes les pages sont ouvertes aux admins ET aux responsables (les seuls
// à entrer dans Administration). Les responsables voient, mais seuls les
// admins modifient : chaque page refuse les formulaires d'un non-admin,
// sauf les décisions sur les demandes de ses propres services.
// ============================================================

return [
    'nom'      => 'Tous les comptes',
    'reservee' => 'administration',
    'pages'    => [
        ''         => ['fichier' => 'membres',  'niveau' => 'membre'],
        'demandes' => ['fichier' => 'demandes', 'niveau' => 'membre'],
    ],
];
