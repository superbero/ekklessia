<?php
declare(strict_types=1);

// /m/louange/setly tapé à la main : direction Setly Music, mais en passant
// par le SSO (même comportement que l'onglet du menu).
// Ainsi, un membre qui tape l'adresse directement est authentifié auprès de
// Setly avant d'y arriver, au lieu d'atterrir sur une page de connexion Setly.

$redirect = reglage('setly_adresse') . '/evenements.php';
if (!function_exists('sso_setlymusic_url_membre')) {
    // Fonction du noyau chargée par le gardien ; si ce fichier est appelé
    // hors contexte, on fait un lien direct comme fallback de sécurité.
    header('Location: ' . $redirect, true, 302);
    exit;
}
$membre = membre_connecte() ?? null;
if ($membre === null) {
    // Ne devrait pas arriver : le gardien vérifie déjà le niveau 'membre'.
    header('Location: ' . $redirect, true, 302);
    exit;
}
header('Location: ' . sso_setlymusic_url_membre($membre, $redirect), true, 302);
exit;
