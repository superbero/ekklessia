<?php
// MODÈLE : copier ce fichier en config/email.php et remplir les vraies valeurs.
// config/email.php est exclu de GitHub (.gitignore) : il contient un mot de passe.
//
// 'mode' :
//   'fichier' → les emails ne partent pas : ils sont enregistrés dans stockage/emails/
//               et la page /emails (admins) les montre. Pour le Mac (MAMP ne sait pas envoyer).
//   'smtp'    → les emails partent vraiment, par le serveur d'envoi d'Infomaniak.
//               Pour le site en ligne.

return [
    'mode' => 'smtp',

    // Serveur d'envoi d'Infomaniak (SMTP) : connexion chiffrée sur le port 465
    'hote'         => 'mail.infomaniak.com',
    'port'         => 465,
    'utilisateur'  => 'contact@eglisedereveil.fr',
    'mot_de_passe' => 'MOT_DE_PASSE_DE_LA_BOITE_ICI',

    // Ce que voit la personne qui reçoit l'email
    'expediteur'     => 'contact@eglisedereveil.fr',
    'nom_expediteur' => 'Ekklesia · Église de Réveil',
];
