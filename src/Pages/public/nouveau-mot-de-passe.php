<?php
declare(strict_types=1);

// ============================================================
// Choisir un nouveau mot de passe, depuis le lien reçu par email
// (?jeton=… : le jeton secret, valable 1 heure et une seule fois).
// ============================================================

$jeton = (string) ($_POST['jeton'] ?? $_GET['jeton'] ?? '');
$lien = lien_mot_de_passe_valable($jeton);
$erreurs = [];

if ($lien !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau = champ_mot_de_passe('nouveau');
    if ($e = erreur_mot_de_passe($nouveau)) {
        $erreurs['nouveau'] = $e;
    } elseif ($nouveau !== champ_mot_de_passe('confirmation')) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }
    if (!$erreurs) {
        changer_mot_de_passe_oublie($lien, $nouveau);
        message_flash('Ton mot de passe a été changé. Tu peux te connecter avec le nouveau.');
        rediriger('/connexion');
    }
}

afficher_page_seule('Nouveau mot de passe', 'public/nouveau-mot-de-passe', [
    'lien'    => $lien,
    'jeton'   => $jeton,
    'erreurs' => $erreurs,
]);
