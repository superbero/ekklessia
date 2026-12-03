<?php
// ============================================================
// Brique Fichiers : les documents de l'église, rangés en dossiers.
//
// Le dossier « Église de Réveil » (page commune /fichiers) est visible par
// tous les membres ; dedans, un dossier par module, visible seulement par
// ses membres (décision du plan). La brique est « toujours » cochée : chaque
// module a son dossier dès sa création, sans que l'admin ait à y penser. Dans un module,
// l'onglet Fichiers ouvre directement son dossier.
//
//   /m/{module}/fichiers          le dossier du module (?dossier=12 : un sous-dossier)
//                                 dans Administration : fichiers à vérifier, réglages, son dossier
//   /fichiers                     le dossier « Église de Réveil »
//   /fichiers/ouvrir?id=…         ouvrir ou télécharger un fichier, après vérification des droits
//   /fichiers/deposer             recevoir un fichier (en morceaux de 5 Mo, pour les gros)
//   /fichiers/genere?module=…&brique=…&cle=…
//                                 un fichier fabriqué par une autre brique (ex. l'appel des
//                                 enfants), montré dans le dossier du module (prise fichiers_generes)
//
// Les fichiers sont rangés hors du site (stockage/fichiers) : un lien copié
// ne sert à rien sans compte ni droits.
// ============================================================

return [
    'nom'      => 'Fichiers',
    'toujours' => true,
    'pages' => [
        '' => ['fichier' => 'index', 'niveau' => 'membre'],
    ],
    'pages_communes' => [
        'fichiers' => [
            'fichier' => 'racine',
            'acces'   => 'membre',
            'menu'    => ['titre' => 'Fichiers', 'icone' => 'dossier'],
        ],
        'fichiers/ouvrir'  => ['fichier' => 'ouvrir',  'acces' => 'membre'],
        'fichiers/deposer' => ['fichier' => 'deposer', 'acces' => 'membre'],
        'fichiers/genere'  => ['fichier' => 'genere',  'acces' => 'membre'],
    ],
];
