<?php
declare(strict_types=1);

function import_setly_versions_erreur(int $code, string $message): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erreur' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($membre) || !est_admin($membre)) {
    import_setly_versions_erreur(403, 'Accès réservé aux administrateurs.');
}

$config = sso_setlymusic_config();
$sso_secret = (string) ($config['sso_secret'] ?? '');
if ($sso_secret === '' || str_starts_with($sso_secret, 'CHANGER')) {
    import_setly_versions_erreur(500, 'Configuration Setly manquante.');
}

$dumpFile = '/tmp/setly_versions_dump.sql';
$dumpReady = is_file($dumpFile);