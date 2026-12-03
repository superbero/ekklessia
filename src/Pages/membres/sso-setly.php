<?php
// declare(strict_types=1);
// // /sso/setly : génère le JWT et redirige vers SetlyMusic.
// $redirect = $_GET['redirect'] ?? null;
// rediriger(sso_setlymusic_url_membre($membre, $redirect));

declare(strict_types=1);

// ============================================================
// /sso/setly — porte d'entrée depuis Ekklesia vers SetlyMusic.
// Le membre est déjà connecté (le gardien l'a vérifié).
// On génère le JWT et on redirige.
// ============================================================

$redirect = $_GET['redirect'] ?? null;

// Petit garde-fou : on n'accepte qu'un chemin interne (commence par /)
if (is_string($redirect) && ($redirect === '' || $redirect[0] !== '/')) {
    $redirect = null;
}

rediriger(sso_setlymusic_url_membre($membre, $redirect));
