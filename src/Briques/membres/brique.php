<?php
// ============================================================
// Brique Membres : qui fait partie du module.
//
//   ''  la liste des membres (tous les membres du module la voient) ;
//       pour ceux qui gèrent le module : demandes en attente et retrait
//       d'un membre.
//
// À côté de chaque nom, d'autres briques peuvent ajouter des étiquettes
// (prise 'etiquettes_membres') : le Planning y met les postes que chacun
// sait tenir. Membres ne connaît pas le Planning.
//
// Dans le module Administration, personne n'est inscrit : la liste
// montre les admins et les responsables, calculés.
// ============================================================

return [
    'nom'   => 'Membres',
    'pages' => [
        '' => ['fichier' => 'index', 'niveau' => 'membre'],
    ],
];
