<?php
declare(strict_types=1);

// ============================================================
// DÉMARRAGE COMMUN
// Chargé par public/index.php (le gardien) et public/diagnostic.php.
// Tous les chemins du projet sont définis ICI et nulle part ailleurs :
// si un dossier change de place, on ne corrige qu'un fichier
// (leçon n°1 de Setly).
// ============================================================

// Dossier racine du projet (celui qui contient config/, src/, public/...)
define('RACINE', dirname(__DIR__));
define('DOSSIER_BRIQUES', RACINE . '/src/Briques');
define('DOSSIER_PAGES', RACINE . '/src/Pages');
define('DOSSIER_TEMPLATES', RACINE . '/templates');
// Fichiers déposés par les membres : hors de public/, donc impossibles
// à ouvrir par un lien direct ; PHP les sert après vérification des droits.
define('DOSSIER_STOCKAGE', RACINE . '/stockage');

// --- Configuration -------------------------------------------
$config = require RACINE . '/config/app.php';
define('APP_NOM', $config['nom']);
define('APP_URL', $config['url']);
define('APP_DEBUG', (bool) $config['debug']);
unset($config);

// --- Erreurs --------------------------------------------------
// En construction on veut voir l'erreur exacte (leçon n°9).
// En production on la cache aux visiteurs mais on la garde dans les logs.
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// --- Langue, fuseau, encodage --------------------------------
date_default_timezone_set('Europe/Paris');
// Toutes les fonctions mb_* comptent en caractères UTF-8,
// pour qu'un « é » compte pour 1 et pas pour 2 (leçon n°2).
mb_internal_encoding('UTF-8');

// --- Session ----------------------------------------------------
// La session, c'est la mémoire du serveur pour savoir qui est connecté
// pendant la visite. Le « rester connecté 30 jours » viendra à l'étape 3.
session_name('ekklesia');
session_set_cookie_params([
    'lifetime' => 0,          // le cookie de session meurt à la fermeture du navigateur
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']), // HTTPS seulement quand on est en HTTPS
    'httponly' => true,       // illisible en JavaScript (protège du vol par script)
    'samesite' => 'Lax',      // pas envoyé depuis un autre site (protège du CSRF)
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Chargement du noyau ---------------------------------------
require_once RACINE . '/src/Noyau/base.php';
require_once RACINE . '/src/Noyau/fonctions.php';
require_once RACINE . '/src/Noyau/csrf.php';
require_once RACINE . '/src/Noyau/formulaires.php';
require_once RACINE . '/src/Noyau/connexion.php';
require_once RACINE . '/src/Noyau/emails.php';
require_once RACINE . '/src/Noyau/membres.php';
require_once RACINE . '/src/Noyau/droits.php';
require_once RACINE . '/src/Noyau/briques.php';
require_once RACINE . '/src/Noyau/migrations.php';
require_once RACINE . '/src/Noyau/routeur.php';
require_once RACINE . '/src/Noyau/menu.php';
require_once RACINE . '/src/Noyau/icones.php';
require_once RACINE . '/src/Noyau/sso_setlymusic.php';   // ← AJOUTER
