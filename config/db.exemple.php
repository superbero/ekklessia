<?php
// MODÈLE : copier ce fichier en config/db.php et remplir les vraies valeurs.
// config/db.php est exclu de GitHub (.gitignore), ce modèle-ci ne l'est pas.
// Identifiants de la base de données.
// Ce fichier est hors de public/ : personne ne peut l'ouvrir depuis internet.
//
// Chaque endroit a son propre config/db.php :
//   - sur le Mac (MAMP) : hote 127.0.0.1, port 8889, utilisateur root, mot de passe root ;
//   - chez Infomaniak : les infos données à la création de la base, port 3306.

return [
    'hote'         => 'XXXXX.myd.infomaniak.com', // « Serveur » dans le Manager
    'port'         => 3306,
    'base'         => 'XXXXX_ekklesia',           // nom de la base
    'utilisateur'  => 'XXXXX_ekklesia',           // utilisateur MySQL
    'mot_de_passe' => 'MOT_DE_PASSE_ICI',
];
