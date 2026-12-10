<?php
// ============================================================
// Brique Chants : gestion du catalogue de chants pour la Louange.
// Remplace la brique Setly provisoire ; le jour de la bascule (étape 15),
// ce dossier deviendra la brique Chants à part entière.
// ============================================================

return [

    // La brique est cochée d'office dans le module Louange (règle 'toujours' => true)
    'toujours' => true,

    // === NIVEAUX d'accès ===
    // 'membre' : peut voir les chants publiés, ajouter des versions,
    //            visualiser ses propres indisponibilités.
    // 'responsable : peut modifier les chants de son module, gérer les versions,
    //               voir les versions en attente.
    // 'admin' : tout voir, tout modifier, gérer les imports Setly.

    // === PAGES ===
    // Chaque page est une clé => ['fichier' => nom_fichier_php, 'niveau' => niveau_minimal]
    'pages' => [

        // Catalogue de chants (vue principale, listing)
        '' => ['fichier' => 'catalogue', 'niveau' => 'membre'],

        // Fiche d'un chant (détails, paroles, accords)
        'chant' => ['fichier' => 'chant', 'niveau' => 'membre'],

        // Versions d'un chant (ajout, transposition, médley)
        'versions' => ['fichier' => 'versions', 'niveau' => 'responsable'],

        // Import Setly : import partiel des chants `statut = 'valide'` (admins)
        'import' => ['fichier' => 'import', 'niveau' => 'admin'],

    ],

    // === BRIQUES DEPENDANTES ===
    // Le chant s'appuie sur la brique Fichiers pour les pièces jointes,
    // et sur la brique Planning pour les indisponibilités des chanteurs.

    // === PRISES ===
    // Le chant déclare la prise 'agenda_volontaires' pour afficher
    // l'agenda des volontaires sur le Tableau de bord et le Calendrier.
    // La fonction est définie dans fonctions.php (préfixe 'setly_').
    'prises' => [
        // Agenda des volontaires : services du module + lien vers Setly
        'agenda_volontaires' => 'setly_agenda_volontaires',
    ],

    // === MODULE ===
    // Le module Louange désigne ce service dans config/app.php :
    // 'service_louange' => 'louange',
];