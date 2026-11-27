<?php
declare(strict_types=1);

// ============================================================
// POINT D'ENTRÉE UNIQUE
// Grâce au .htaccess, toutes les URL du site arrivent ici
// (sauf les vrais fichiers comme les CSS et les images).
// Toute la logique du gardien est dans src/Noyau/routeur.php :
// ce fichier reste volontairement minuscule, car il est le seul
// fichier PHP exposé sur internet.
// ============================================================

require_once __DIR__ . '/../src/bootstrap.php';

demarrer_gardien();
