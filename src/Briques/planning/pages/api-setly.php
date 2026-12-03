<?php
declare(strict_types=1);

// ============================================================
// Données d'équipe pour Setly.
// Appelée par le script de sync de Setly, sans utilisateur connecté.
// Protégée par un secret partagé (config/setlymusic.php › sync_secret).
// Ne renvoie que le module de la Louange.
// ============================================================

function api_setly_erreur(int $code, string $message): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['erreur' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = sso_setlymusic_config();
$secret = (string) ($config['sync_secret'] ?? '');
if ($secret === '' || str_starts_with($secret, 'CHANGER')) {
    api_setly_erreur(500, 'Secret de synchronisation non configuré.');
}

$recu = $_SERVER['HTTP_X_SYNC_TOKEN'] ?? ($_GET['jeton'] ?? '');
if (!is_string($recu) || !hash_equals($secret, $recu)) {
    api_setly_erreur(403, 'Jeton de synchronisation invalide.');
}

$module = module_par_slug((string) reglage('service_louange', ''));
if ($module === null) {
    api_setly_erreur(404, 'Module Louange introuvable.');
}

$donnees = planning_donnees_setly((int) $module['id']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'communaute_code' => (string) ($config['communaute_code'] ?? ''),
    'module'          => (string) $module['slug'],
    'nom'             => (string) $module['nom'],
    'membres'         => $donnees['membres'],
    'competences'     => $donnees['competences'],
    'genere_le'       => date('c'),
], JSON_UNESCAPED_UNICODE);
