<?php
// ============================================================
// Brique Enfants : les enfants inscrits, leurs groupes et l'appel.
//
// Données de mineurs (RGPD) : seulement ce que Shirel a décidé (identité,
// date de naissance, groupe, deux parents, allergies / à savoir, accord des
// parents). Pas d'enfant sans l'accord des parents.
//
//   ''        la liste de tous les enfants, par groupe (tous les membres voient tout)
//   'enfant'  ajouter un enfant (tout le monde) ; modifier ou supprimer
//             (?id=12 : responsables et admins, vérifié dans la page)
//   'appel'   l'appel d'un groupe : un moniteur ne voit que le groupe dont il
//             tient le poste ce jour-là dans le Planning ; le responsable et
//             les admins voient tous les groupes et corrigent les appels passés
//   'anniversaires' les anniversaires, de janvier à décembre (tous les membres)
//   'groupes' créer les groupes et les relier à un poste du Planning (responsables et admins)
//
// Tous les appels sont gardés et se retrouvent dans le dossier Fichiers du
// module : « Appel 2026-2027 » et « Présences 2026-2027 », fabriqués à
// l'ouverture (prises fichiers_generes / fichier_genere).
// ============================================================

return [
    'nom'   => 'Enfants',
    'pages' => [
        ''        => ['fichier' => 'index',   'niveau' => 'membre'],
        'enfant'  => ['fichier' => 'enfant',  'niveau' => 'membre'],
        'appel'   => ['fichier' => 'appel',   'niveau' => 'membre'],
        'anniversaires' => ['fichier' => 'anniversaires', 'niveau' => 'membre'],
        'groupes' => ['fichier' => 'groupes', 'niveau' => 'responsable'],
    ],
    'prises' => [
        // Les fichiers d'appel, dans le dossier Fichiers du module
        'fichiers_generes' => 'enfants_fichiers_generes',
        'fichier_genere'   => 'enfants_fichier_genere',
        // Les enfants et leurs informations, pour remplir les documents (brique Documents types)
        'personnes_documents' => 'enfants_personnes_documents',
        // Le robot efface les appels de plus de 3 ans (page confidentialité, RGPD)
        'robot' => 'enfants_robot',
    ],
];
