<?php
declare(strict_types=1);

// ============================================================
// Lancer le robot à la main (admins). En ligne, la tâche planifiée
// d'Infomaniak le fait toutes les 10 minutes ; sur le Mac, il n'y a
// pas de tâche planifiée : ce bouton la remplace pour tester.
// ============================================================

$comptes_rendus = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comptes_rendus = lancer_robot();
}

afficher_page('Robot', 'admin/robot', ['comptes_rendus' => $comptes_rendus]);
