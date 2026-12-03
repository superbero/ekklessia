<?php
// ============================================================
// Brique Projets : des projets en blocs, chacun avec ses notes et sa to-do.
//
// Dans un module (Coordination, Éducation chrétienne…) :
//   un bloc par projet, les uns sous les autres : titre, notes, tâches.
//   Une tâche a un texte, qui doit la faire (un membre du module),
//   une date limite tapée à la main et un statut (Pas commencé, En cours,
//   Fait). Tous les membres voient et modifient tout ; seuls les
//   responsables et les admins archivent et voient les projets archivés.
//
// Dans Administration (to-do des responsables, décision de Shirel) :
//   un bloc par service, « Responsable Média »… Les admins créent les
//   tâches ; le responsable du service ne voit que ses blocs et change
//   le statut. Ses tâches pas faites sont aussi sur son Tableau de bord.
//
//   /m/{module}/projets      les blocs (et toutes les actions, en POST)
//
// Les fichiers d'un projet restent dans la brique Fichiers (un dossier
// au nom du projet) : pas de lien entre les deux, c'est voulu.
// ============================================================

return [
    'nom'   => 'Projets',
    'pages' => [
        '' => ['fichier' => 'index', 'niveau' => 'membre'],
    ],
    'prises' => [
        // « Mes tâches de responsable », venues d'Administration, sur le Tableau de bord
        'tableau_de_bord' => 'projets_bloc_tableau_de_bord',
    ],
    'evenements' => [
        // Quelqu'un quitte le module : ses tâches restent, mais sans personne désignée
        'membre_quitte_module' => 'projets_quand_quitte_module',
    ],
];
