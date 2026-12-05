<?php
declare(strict_types=1);

// ============================================================
// Webhook SetlyMusic → Ekklesia.
// Setly notifie Ekklesia quand un événement change (culte créé/modifié/supprimé,
// membre ajouté/retiré d'une équipe). Appel serveur-à-serveur : pas de session,
// pas de CSRF. Authentifiée par l'en-tête X-Sync-Token (même secret que l'API
// de sync des données d'équipe).
// ============================================================

function webhook_setly_erreur(int $code, string $message): never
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
    webhook_setly_erreur(500, 'Secret de synchronisation non configuré.');
}

// Authentification : même secret que l'API /api/setly, transmis en en-tête.
$recu = $_SERVER['HTTP_X_SYNC_TOKEN'] ?? '';
if (!is_string($recu) || !hash_equals($secret, $recu)) {
    webhook_setly_erreur(403, 'Jeton de synchronisation invalide.');
}

// Le corps de la requête est un JSON.
$entrée = file_get_contents('php://input');
if ($entrée === false || $entrée === '') {
    webhook_setly_erreur(400, 'Corps de requête vide.');
}
$événement = json_decode($entrée, true);
if (!is_array($événement)) {
    webhook_setly_erreur(400, 'JSON invalide.');
}

$type = $événement['type'] ?? '';
if ($type === '') {
    webhook_setly_erreur(400, 'Champ "type" manquant.');
}

// Traitement de l'événement (déclaré dans src/Noyau/sso_setlymusic.php).
$fonction = 'sso_setlymusic_traiter_evenement_setly';
if (!function_exists($fonction)) {
    webhook_setly_erreur(500, 'Gestionnaire d\'événements Setly non implémenté.');
}

$resultat = $fonction($événement);
if ($resultat === false) {
    webhook_setly_erreur(500, 'Échec du traitement de l\'événement "' . e($type) . '".');
}

// Succès silencieux : Setly n'a besoin que d'un 200 OK.
http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['succes' => true, 'type' => $type], JSON_UNESCAPED_UNICODE);
