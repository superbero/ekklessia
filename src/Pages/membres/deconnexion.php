<?php
declare(strict_types=1);

// ============================================================
// Déconnexion. Seulement par formulaire (POST + jeton CSRF vérifié
// par le gardien) : avec un simple lien, un autre site pourrait
// déconnecter les membres à leur insu en cachant ce lien dans une page.
// ============================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('/tableau-de-bord');
}

fermer_session();
message_flash('Déconnexion effectuée.');
rediriger('/connexion');
