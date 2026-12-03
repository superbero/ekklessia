<?php
declare(strict_types=1);

// ============================================================
// S'inscrire à la newsletter (formulaire de l'accueil et de la page Blog).
// Toujours le même message, que l'adresse soit déjà inscrite ou non.
// Le champ « site_web » est un piège à robots : invisible pour les humains,
// un robot qui remplit tout le remplit aussi, et on l'ignore.
// ============================================================

$retour = adresse_interne(champ('retour') ?: null, '/blog');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger($retour);
}

$email = normaliser_email(champ('email'));
if ($email === '') {
    message_flash('Cette adresse email n\'est pas valable.', 'erreur');
    rediriger($retour);
}
if (champ('site_web') === '') {
    publications_inscrire_newsletter($email);
}
message_flash('Merci ! Regarde ta boîte mail : un email t\'attend pour confirmer ton inscription.');
rediriger($retour);
