<?php
declare(strict_types=1);

// ============================================================
// LE ROBOT, lancé par la tâche planifiée d'Infomaniak toutes les 10 minutes :
//   php /chemin/vers/le/site/taches/robot.php
// Hors de public/ : personne ne peut le lancer depuis internet.
// Sur le Mac, la page /robot (admins) fait la même chose avec un bouton.
// ============================================================

if (PHP_SAPI !== 'cli') {
    http_response_code(404);   // jamais par le navigateur
    exit;
}

require __DIR__ . '/../src/bootstrap.php';

$comptes_rendus = lancer_robot();
foreach ($comptes_rendus as $brique => $compte_rendu) {
    echo date('Y-m-d H:i') . " [$brique] $compte_rendu\n";
}
