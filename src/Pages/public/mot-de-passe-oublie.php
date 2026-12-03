<?php
declare(strict_types=1);

// ============================================================
// Mot de passe oublié : on tape son email, on reçoit un lien.
// La page répond toujours la même chose, que l'adresse ait un compte ou non.
// ============================================================

if (membre_connecte() !== null) {
    rediriger('/mon-compte');
}

$envoye = false;
$email = '';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = normaliser_email(champ('email'));
    if ($email === '') {
        $erreur = 'Cet email n\'est pas valable.';
        $email = champ('email');
    } else {
        demander_nouveau_mot_de_passe($email);
        $envoye = true;
    }
}

afficher_page_seule('Mot de passe oublié', 'public/mot-de-passe-oublie', [
    'envoye' => $envoye,
    'email'  => $email,
    'erreur' => $erreur,
    'duree'  => DUREE_LIEN_MOT_DE_PASSE,
]);
