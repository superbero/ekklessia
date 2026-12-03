<?php
// ============================================================
// Brique Documents types : des modèles de documents à trous, qu'on
// remplit pour fabriquer des pages à imprimer (ex. autorisations de sortie).
// Différent de Fichiers : Fichiers range des documents, celle-ci les fabrique.
//
//   ''          la liste des modèles (+ Nouveau modèle)
//   'modele'    créer ou modifier un modèle (?id=12)
//   'remplir'   remplir un modèle : les champs à taper, les enfants à cocher (?id=12)
//   'imprimer'  les pages prêtes à imprimer (une par enfant), sans le menu du site
//
// Un modèle est un texte avec des trous entre accolades : {enfant}, {lieu}…
// Ce que sait une autre brique (ex. Enfants : {enfant}, {parent}…) se remplit
// tout seul, par la prise « personnes_documents » ; le reste est demandé.
// Tous les membres du module font tout (décision de Shirel). Rien n'est gardé
// des documents fabriqués : on fabrique, on imprime (RGPD).
// ============================================================

return [
    // Nom de l'onglet choisi par Shirel (le code de la brique reste documents-types)
    'nom'   => 'Autorisations',
    'pages' => [
        ''         => ['fichier' => 'index',    'niveau' => 'membre'],
        'modele'   => ['fichier' => 'modele',   'niveau' => 'membre'],
        'remplir'  => ['fichier' => 'remplir',  'niveau' => 'membre'],
        'imprimer' => ['fichier' => 'imprimer', 'niveau' => 'membre'],
    ],
];
